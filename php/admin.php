<?php
//Declarar el uso estricto de tipos
declare(strict_types=1);
//Cargar controladorClasificaciones.php
require_once 'controladorAdmin.php';
//Crear instancia de la clase ControladorClasificaciones
$controlador = new ControladorAdmin();
//Invocar al metodo para obtener el contenido completo que se incorpora a <main> de Clasificaciones
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>LaVuelta2026: Administración</title>

    <!-- AÑADIR 
          metadatos author y description del proyecto 
    <meta name="author" content="AÑADIR REALES">
    <meta name="description" content="AÑADIR METADATOS REALES"> -->
    <meta name="author" content="Raúl Fernández">
    <meta name="description" content="Zona de administración de LaVuelta2026">
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- COMPROBAR 
          ENLACES -->
    <link rel="icon" href="../multimedia/favicon.ico">
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css">
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css">

    <script src="../js/buscador.js" defer></script>
    <script src="../js/menu.js" defer></script>
</head>

<body>

<header>
    
     <!-- COPIAR EL HEADER DEL PROYECTO 

      ACTUALIZAR LOS ENLACES TENIENDO EN CUENTA LA UBICACIÓN DE admin.php
        href="../index.html" -- Inicio 
        href="../ciclista.html" -- Ciclista
        href="../equipo.html"  -- Equipo
        href="../etapa.html" -- Etapa
        href="../meteorologia.html" -- Meteorología
        href="../clasificaciones.php" -- Clasificaciones
        href="../juegos.html" -- Juegos
        href="../ayuda.html" -- Ayuda
      
      -->
    <h1><a href="../index.html" title="Página de inicio">LaVuelta2026</a></h1>

    <button type="button"aria-label="Abrir menú de navegación"aria-expanded="false">☰</button>

    <nav>
        <a href="../index.html" title="Página de inicio">Inicio</a>
        <a href="../ciclista.html" title="Información sobre los ciclistas">Ciclista</a>
        <a href="../equipo.html" title="Información sobre los equipos">Equipo</a>
        <a href="../etapa.html" title="Información sobre las etapas">Etapa</a>
        <a href="../meteorologia.html" title="Información meteorológica">Meteorología</a>
        <a href="../clasificaciones.php" title="Clasificaciones de la vuelta ciclista">Clasificaciones</a>
        <a href="../juegos.html" title="Juegos relacionados con la vuelta ciclista">Juegos</a>
        <a href="../ayuda.html" title="Página de ayuda">Ayuda</a>
    </nav>
    
    
</header>

<nav aria-label="migas">
    <!-- COPIAR LAS MIGAS DEL PROYECTO 
     
    ACTUALIZAR EL ENLACE A LA PÁGINA PRINCIPAL 
        href="../index.html" 
    AÑADIR "Admin"         
    -->
    <ol>
        <li><a href="../index.html">Inicio</a></li>
        <li aria-hidden="true">&gt;&gt;</li>
        <li>Admin</li>
    </ol>
    

</nav>
<!-- Herramientas -->

<div>
    <search aria-label="Buscador">
        <label for="busqueda"><img src="../multimedia/buscador.png"alt="icono lupa"></label>
        <input type="search"id="busqueda"aria-label="Buscar" placeholder="Buscar...">
    </search>

    <a href="admin.php"title="Zona de administración"aria-current="page"><img src="../multimedia/admin.png"alt="icono admin">Admin</a>

</div>

<main>
    <!--Muestra el resultado obtenido de la invocación del método obtenerContenidoMain() de la Clase ControladorClasificaciones-->
    <?= $contenidoMain ?>
</main>

<footer>
    <!-- COPIAR EL FOOTER DEL PROYECTO 
    
    -->   
    <p>Raúl Fernández Fernández</p>
    <address><a href="mailto:UO307145@uniovi.es">UO307145@uniovi.es</a>
</address>
</footer>

</body>
</html>










