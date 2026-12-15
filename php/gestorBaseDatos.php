<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    private const ETAPA_ASIGNADA = 21;   // etapa.xml -> <numero>21</numero>

    // Nombres de los .sql: cámbialos por los que haya en tu carpeta php/
    private const SQL_CREAR        = "crearBD-Lavuelta2026.sql";
    private const SQL_BORRAR       = "borrarBD-Lavuelta2026.sql";
    private const SQL_INICIALIZAR  = "reinicializarBD-Lavuelta2026.sql";
    private const SQL_INS_ETAPA    = "insertarEtapa.sql";
    private const SQL_INS_EQUIPO   = "insertarEquipo.sql";
    private const SQL_INS_CORREDOR = "insertarCorredor.sql";
    private const SQL_INS_ABANDONO = "insertarAbandono.sql";
    private const SQL_INS_CLASIF   = "insertarClasificacionEtapa.sql";
    private const SQL_VACIAR_CLASIF = "vaciarClasificacionEtapa.sql";
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server   = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* TODO: Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $script   = $this->leerScriptSQL(self::SQL_CREAR);
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos creada correctamente.";
        } catch (Throwable $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO: Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script   = $this->leerScriptSQL(self::SQL_BORRAR);
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos borrada correctamente.";
        } catch (Throwable $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    /* TODO: Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script   = $this->leerScriptSQL(self::SQL_INICIALIZAR);
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos inicializada correctamente.";
        } catch (Throwable $e) {
            return "Error al inicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    /* TODO: Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $conexion = null;
        $consulta = null;
        $fichero  = null;
        try {
            $sql      = $this->leerScriptSQL(self::SQL_INS_ETAPA);
            $conexion = $this->conectarBaseDatos();
            $consulta = $conexion->prepare($sql);

            $fichero = fopen(__DIR__ . "/etapas.csv", "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir etapas.csv");
            }

            $insertadas = 0;
            while (($f = fgetcsv($fichero, 0, ";", "\"", "")) !== false) {
                $f[0] = ltrim((string)($f[0] ?? ""), "\xEF\xBB\xBF");
                if (count($f) < 5 || !ctype_digit(trim($f[0]))) {
                    continue;
                }
                $etapa      = (int) $f[0];
                $fecha      = $this->fechaAIso($f[1]);
                $salida     = trim($f[2]);
                $llegada    = trim($f[3]);
                $kilometros = (float) str_replace(",", ".", trim($f[4]));

                $consulta->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $consulta->execute();
                $insertadas++;
            }
            return "Etapas cargadas correctamente ($insertadas).";
        } catch (Throwable $e) {
            return "Error al cargar las etapas: " . $e->getMessage();
        } finally {
            if (is_resource($fichero)) { fclose($fichero); }
            if ($consulta instanceof mysqli_stmt) { $consulta->close(); }
            if ($conexion instanceof mysqli) { $conexion->close(); }
        }
    }

    /* TODO: Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion     = null;
        $stmtEquipo   = null;
        $stmtCorredor = null;
        try {
            $sqlEquipo   = $this->leerScriptSQL(self::SQL_INS_EQUIPO);
            $sqlCorredor = $this->leerScriptSQL(self::SQL_INS_CORREDOR);
            $conexion    = $this->conectarBaseDatos();

            $contenido = file_get_contents(__DIR__ . "/../js/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer lavuelta.json");
            }
            $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
            $listaEquipos = $datos["equipos"] ?? $datos;

            $stmtEquipo   = $conexion->prepare($sqlEquipo);     // (id_equipo, codigo_uci, nombre)
            $stmtCorredor = $conexion->prepare($sqlCorredor);   // (dorsal, nombre, nacionalidad, id_equipo)

            $totalEquipos = 0;
            $totalCorredores = 0;
            foreach ($listaEquipos as $equipo) {
                $totalEquipos++;
                $idEquipo = $totalEquipos;                      // id_equipo no es AUTO_INCREMENT: se asigna aquí
                $codigo   = (string) $equipo["codigo_uci"];
                $nombre   = (string) $equipo["nombre"];
                $stmtEquipo->bind_param("iss", $idEquipo, $codigo, $nombre);
                $stmtEquipo->execute();

                foreach ($equipo["corredores"] as $c) {
                    $dorsal       = (int) $c["dorsal"];
                    $nombreComp   = trim($c["nombre"] . " " . $c["apellidos"]);
                    $nacionalidad = (string) $c["nacionalidad_codigo"];
                    $stmtCorredor->bind_param("issi", $dorsal, $nombreComp, $nacionalidad, $idEquipo);
                    $stmtCorredor->execute();
                    $totalCorredores++;
                }
            }
            return "Equipos ($totalEquipos) y corredores ($totalCorredores) cargados correctamente.";
        } catch (Throwable $e) {
            return "Error al cargar equipos y corredores: " . $e->getMessage();
        } finally {
            if ($stmtEquipo instanceof mysqli_stmt)   { $stmtEquipo->close(); }
            if ($stmtCorredor instanceof mysqli_stmt) { $stmtCorredor->close(); }
            if ($conexion instanceof mysqli)          { $conexion->close(); }
        }
    }

    /* TODO: Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;
        $stmt     = null;
        try {
            $sql      = $this->leerScriptSQL(self::SQL_INS_ABANDONO);
            $conexion = $this->conectarBaseDatos();

            $contenido = file_get_contents(__DIR__ . "/abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer abandonos.xml");
            }
            $xml  = new SimpleXMLElement($contenido);
            $stmt = $conexion->prepare($sql);                    // (dorsal, etapa_abandono, motivo)

            $total = 0;
            foreach ($xml->etapa as $e) {                        // <etapa numero="N">
                $etapa = (int) $e["numero"];
                foreach ($e->abandono as $a) {                   // <abandono dorsal="D">Motivo</abandono>
                    $dorsal = (int) $a["dorsal"];
                    $motivo = trim((string) $a);
                    $stmt->bind_param("iis", $dorsal, $etapa, $motivo);
                    $stmt->execute();
                    $total++;
                }
            }
            return "Abandonos cargados correctamente ($total).";
        } catch (Throwable $e) {
            return "Error al cargar los abandonos: " . $e->getMessage();
        } finally {
            if ($stmt instanceof mysqli_stmt) { $stmt->close(); }
            if ($conexion instanceof mysqli)  { $conexion->close(); }
        }
    }

    /* TODO */
    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            $corredores = [];
            $fichero = fopen(__DIR__ . "/etapa21.csv", "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir etapa21.csv");
            }
            try {
                while (($f = fgetcsv($fichero, 0, ";", "\"", "")) !== false) {
                    $f[0] = ltrim((string)($f[0] ?? ""), "\xEF\xBB\xBF");
                    if (count($f) < 8 || !ctype_digit(trim($f[0]))) {
                        continue;
                    }
                    $corredores[] = new Corredor(
                        trim($f[0]), trim($f[1]), trim($f[2]), trim($f[3]),
                        trim($f[4]), trim($f[5]), trim($f[6]), trim($f[7])
                    );
                }
            } finally {
                fclose($fichero);
            }
            return $corredores;
        }

        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }

    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;
        $stmt     = null;
        set_time_limit(300);   // el scraping de hasta 20 etapas puede superar los 30 s por defecto
        try {
            $sql      = $this->leerScriptSQL(self::SQL_INS_CLASIF);
            $conexion = $this->conectarBaseDatos();
            $conexion->query($this->leerScriptSQL(self::SQL_VACIAR_CLASIF));   // permite repetir la carga
            $stmt     = $conexion->prepare($sql);   // (etapa, dorsal, posicion, tiempo, bonif, penal)

            $validos = [];
            $res = $conexion->query("SELECT dorsal FROM corredores");
            while ($fila = $res->fetch_row()) {
                $validos[(int)$fila[0]] = true;
            }
            $res->free();

            $total = 0;
            for ($n = 1; $n <= $etapa; $n++) {
                foreach ($this->descargarDatosEtapa($n) as $c) {
                    $dorsal = (int) $c->dorsal;
                    if (!ctype_digit(trim((string)$c->puesto)) || !isset($validos[$dorsal])) {
                        continue;
                    }
                    $posicion = (int) $c->puesto;
                    $tiempo   = $this->tiempoEnSegundos((string) $c->tiempo);
                    $bonif    = $this->segundosDeAjuste((string) $c->bonificacion);
                    $penal    = $this->segundosDeAjuste((string) $c->penalizacion);

                    $stmt->bind_param("iiiiii", $n, $dorsal, $posicion, $tiempo, $bonif, $penal);
                    $stmt->execute();
                    $total++;
                }
            }
            return "Clasificaciones cargadas correctamente hasta la etapa $etapa ($total registros).";
        } catch (Throwable $e) {
            return "Error al obtener las clasificaciones: " . $e->getMessage();
        } finally {
            if ($stmt instanceof mysqli_stmt) { $stmt->close(); }
            if ($conexion instanceof mysqli)  { $conexion->close(); }
        }
    }
    
    /* TODO: Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        $etapa = self::ETAPA_ASIGNADA;
        try {
            $conexion = $this->conectarBaseDatos();
            return [
                "etapaActual" => $etapa,
                "infoEtapa"   => $this->obtenerInfoEtapa($conexion, $etapa),
                "etapa"       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapa),
                "general"     => $this->obtenerClasificacionGeneral($conexion, $etapa),
                "equipos"     => $this->obtenerClasificacionEquipos($conexion, $etapa),
            ];
        } catch (Throwable $e) {
            return [
                "etapaActual" => $etapa,
                "infoEtapa"   => "No se pudo obtener la información de la etapa: " . $e->getMessage(),
                "etapa" => [], "general" => [], "equipos" => [],
            ];
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO: Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $stmt = null;
        try {
            $stmt = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
            $stmt->bind_param("i", $etapa);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_row();
            if ($fila === null) {
                return "Etapa $etapa sin información";
            }
            [$salida, $llegada, $fecha] = $fila;
            $f = DateTime::createFromFormat("Y-m-d", (string) $fecha);
            $fechaFmt = $f ? $f->format("d/m/Y") : (string) $fecha;
            return "$salida > $llegada – $fechaFmt";
        } finally {
            if ($stmt instanceof mysqli_stmt) { $stmt->close(); }
        }
    }

    /* TODO: Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $stmt = null;
        try {
            $stmt = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
            $stmt->bind_param("i", $etapa);
            $stmt->execute();
            $res = $stmt->get_result();

            $clasificacion = [];
            while ($f = $res->fetch_assoc()) {
                $clasificacion[] = [
                    "posicion"     => $f["posicion"],
                    "dorsal"       => $f["dorsal"],
                    "ciclista"     => $f["ciclista"],
                    "nacionalidad" => $f["nacionalidad"],
                    "equipo"       => $f["equipo"],
                    "tiempo"       => (string) $f["tiempo"],
                ];
            }
            return $clasificacion;
        } finally {
            if ($stmt instanceof mysqli_stmt) { $stmt->close(); }
        }
    }

    /* TODO: Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = null;
        try {
            $stmt = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
            $stmt->bind_param("ii", $hastaEtapa, $hastaEtapa);   // la consulta tiene dos parámetros (?)
            $stmt->execute();
            $res = $stmt->get_result();

            $clasificacion = [];
            $posicion = 1;
            while ($f = $res->fetch_assoc()) {
                $clasificacion[] = [
                    "posicion"     => $posicion++,
                    "dorsal"       => $f["dorsal"],
                    "ciclista"     => $f["ciclista"],
                    "nacionalidad" => $f["nacionalidad"],
                    "equipo"       => $f["equipo"],
                    "tiempo"       => $this->segundosATiempo((int) $f["total_segundos"]),
                ];
            }
            return $clasificacion;
        } finally {
            if ($stmt instanceof mysqli_stmt) { $stmt->close(); }
        }
    }

    /* TODO: Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = null;
        try {
            $stmt = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
            $stmt->bind_param("i", $hastaEtapa);
            $stmt->execute();
            $res = $stmt->get_result();

            // Agrupa los tiempos por equipo y etapa
            $equipos = [];
            while ($f = $res->fetch_assoc()) {
                $codigo = (string) $f["codigo_uci"];
                $equipos[$codigo]["nombre"] = (string) $f["equipo"];
                $equipos[$codigo]["etapas"][(int) $f["etapa"]][] = (int) $f["tiempo_segundos"];
            }

            // Suma de los 3 mejores tiempos de cada etapa
            $totales = [];
            foreach ($equipos as $codigo => $datos) {
                $total = 0;
                foreach ($datos["etapas"] as $tiempos) {
                    sort($tiempos);
                    $total += array_sum(array_slice($tiempos, 0, 3));
                }
                $totales[] = ["codigo" => (string) $codigo, "nombre" => $datos["nombre"], "total" => $total];
            }
            usort($totales, fn(array $a, array $b) => [$a["total"], $a["nombre"]] <=> [$b["total"], $b["nombre"]]);

            $clasificacion = [];
            foreach ($totales as $i => $e) {
                $clasificacion[] = [
                    "posicion"   => $i + 1,
                    "codigo_uci" => $e["codigo"],
                    "equipo"     => $e["nombre"],
                    "tiempo"     => $this->segundosATiempo($e["total"]),
                ];
            }
            return $clasificacion;
        } finally {
            if ($stmt instanceof mysqli_stmt) { $stmt->close(); }
        }
    }

    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }
    private function ejecutarScript(mysqli $conexion, string $script): void
    {
        $conexion->multi_query($script);
        do {
            if ($resultado = $conexion->store_result()) {
                $resultado->free();
            }
        } while ($conexion->more_results() && $conexion->next_result());
        if ($conexion->errno) {
            throw new mysqli_sql_exception($conexion->error, $conexion->errno);
        }
    }

    private function fechaAIso(string $fecha): string
    {
        $fecha = trim($fecha);
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $fecha, $m)) {
            return sprintf("%04d-%02d-%02d", (int)$m[3], (int)$m[2], (int)$m[1]);
        }
        return $fecha;
    }

    private function segundosDeAjuste(string $valor): int
    {
        $valor = trim($valor);
        if ($valor === "" || $valor === "-") {
            return 0;
        }
        if (str_contains($valor, ":")) {
            return $this->tiempoEnSegundos(ltrim($valor, "-+"));
        }
        return (int) preg_replace('/\D/', '', $valor);
    }

    private function segundosATiempo(int $segundos): string
    {
        return sprintf("%02d:%02d:%02d", intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60);
    }

} // Fin de la clase GestorBaseDatos