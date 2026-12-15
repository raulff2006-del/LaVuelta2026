<?php
declare(strict_types=1);
require_once "php/controladorClasificaciones.php";
$controlador = new ControladorClasificaciones();
$contenidoMain = $controlador->obtenerContenidoMain();
?>
<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Clasificaciones</title>
    <meta name="author" content="Raúl Fernández" />
    <meta name="description" content="Documento clasificaciones del proyecto LaVuelta2026" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <link rel="icon" href="multimedia/favicon.ico"/>
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css" />
    <script src="js/menu.js" defer></script>
    <script src="js/buscador.js" defer></script>
</head>
<body>
    <header>
        <h1><a href="index.html" title="Página de inicio">LaVuelta2026</a></h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false"> ☰</button>

        <nav>
            <a href="index.html" title="Página de inicio">Inicio</a>
            <a href="ciclista.html" title="Información sobre los ciclistas">Ciclista</a>
            <a href="equipo.html" title="Información sobre los equipos">Equipo</a>
            <a href="etapa.html" title="Información sobre las etapas">Etapa</a>
            <a href="meteorologia.html" title="Información meteorológica">Meteorología</a>
            <a href="clasificaciones.php" title="Clasificaciones de la vuelta ciclista" aria-current="page">Clasificaciones</a>
            <a href="juegos.html" title="Juegos relacionados con la vuelta ciclista">Juegos</a>
            <a href="ayuda.html" title="Página de ayuda">Ayuda</a>
        </nav>
    </header>
    <!--Herramientas-->
    <div>
        <search aria-label="herramientas">
            <label for="busqueda"><img src="multimedia/buscador.png" alt="icono lupa"></label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar..."/>
        </search>
        <a href="php/admin.php" title="Acceder a la administración"><img src="multimedia/admin.png"alt="icono admin"/>Admin</a>
    </div>
    <nav aria-label="migas">
    <ol>
        <li><a href="index.html">Inicio</a></li>
        <li aria-hidden="true">&gt;&gt;</li>
        <li>Clasificaciones</li>
    </ol>
    </nav>
    <main>
        <?= $contenidoMain ?>
    </main>

    <footer>
        <p>Raúl Fernández Fernández</p>
        <address><a href="mailto:UO307145@uniovi.es">UO307145@uniovi.es</a></address>
    </footer>
</body>
</html>
