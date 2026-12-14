<?php
declare(strict_types=1);
require_once 'php/controladorClasificaciones.php';
$controlador = new ControladorClasificaciones();
$contenidoMain = $controlador->obtenerContenidoMain();
?>
<!DOCTYPE HTML>

<html lang="es">
<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Clasificaciones</title>

    <meta name="author" content="Ana Calleja Ramón" />
    <meta name="description" content="Documento clasificaciones.php del proyecto LaVuelta2026" />
    
    <meta name ="viewport" content ="width=device-width, initial-scale=1.0" />

    <!--Enlace a las hojas de estilo-->
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css" />
    <link rel="icon" href="multimedia/favicon.ico"/>

    <script src="js/menu.js" defer></script>
    <script src="js/buscador.js" defer></script>
</head>

<body>
   <!-- contenido de clasificaciones.php  -->
    <header>
        <h1><a href="index.html">LaVuelta2026</a></h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="index.html" title="Volver a la página de inicio del proyecto">Inicio</a>
            <a href="ciclista.html" title="Datos personales y trayectoria del ciclista">Ciclista</a>
            <a href="equipo.html" title="Información sobre el equipo ciclista">Equipo</a>
            <a href="etapa.html" title="Recorrido y datos de la etapa">Etapa</a>
            <a href="meteorologia.html" title="Previsión meteorológica de la etapa">Meteorología</a>
            <a href="clasificaciones.php" title="Clasificaciones generales y por etapa" aria-current="page">Clasificaciones</a>
            <a href="juegos.html" title="Pon a prueba lo que sabes sobre la etapa">Juegos</a>
            <a href="ayuda.html" title="Guía de uso del sitio LaVuelta2026">Ayuda</a>
        </nav>
    </header>

    <!-- Herramientas -->
    <div>
        <search aria-label="Buscador">
            <label for="busqueda"><img src="multimedia/buscador.png" alt="icono lupa" width="16" height="16" /></label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…" />
        </search>

        <a href="php/admin.php" title="Acceso a la zona de administración">
            <img src="multimedia/admin.png" alt="icono admin" width="16" height="16" />
            Admin
        </a>
    </div>
    
    <nav aria-label="migas">
        <ol>
            <li><a href="index.html">Inicio</a></li>
            <li>>></li>
            <li>Clasificaciones</li>
        </ol>
    </nav>
    
    <main>
        <?= $contenidoMain ?>
    </main>
    
    <footer>
        <p>Ana Calleja Ramón</p>
        <address>
            <a href="mailto:UO300568@uniovi.es">UO300568@uniovi.es</a>
        </address>
    </footer>
</body>
</html>