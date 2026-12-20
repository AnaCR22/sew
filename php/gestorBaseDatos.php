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
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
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
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript; /* __DIR__: funciona también desde clasificaciones.php (raíz) */

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $db = null;
        try {
            // Conexión al servidor
            $db = $this->conectarServidor();
            // Creación de la base de datos
            $sql = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $db->multi_query($sql);

            do {
                
            } while ($db->next_result());
            return "Base de datos creada con éxito";
        }
        catch (mysqli_sql_exception $e) {
            return "Error MySQL: ". $e->getMessage();
        }
        catch (Exception $e) {
            return "Error general: ". $e->getMessage();
        }
        finally {
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* TODO: Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $db = null;
        try {
            $db = $this->conectarServidor();
            $sql = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $db->multi_query($sql);

            do {
                if ($resultado = $db->store_result()) {
                    $resultado->free();
                }
            } while ($db->next_result());

            return "Base de datos borrada con éxito";
        }
        catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();
        }
        catch (Exception $e) {
            return "Error general: " . $e->getMessage();
        }
        finally {
            if ($db !== null) {
                $db->close();
            }
        }
    }
    
    /* TODO: Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $db = null;
        try {
            $db = $this->conectarServidor();
            $sql = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $db->multi_query($sql);

            do {
                if ($resultado = $db->store_result()) {
                    $resultado->free();
                }
            } while ($db->next_result());

            return "Base de datos reinicializada con éxito: todas las tablas están vacías";
        }
        catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();
        }
        catch (Exception $e) {
            return "Error general: " . $e->getMessage();
        }
        finally {
            if ($db !== null) {
                /* Reactiva las claves foráneas aunque el script se haya interrumpido a medias */
                try {
                    while ($db->more_results() && $db->next_result()) {
                    }
                    $db->query("SET FOREIGN_KEY_CHECKS = 1");
                } catch (mysqli_sql_exception $e) {
                    /* La conexión se cierra igualmente */
                }
                $db->close();
            }
        }
    }
    
    /* TODO: Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
       $db = null;
       $stmt = null;
       $fichero = null;
 
       try {
            // Conexión a la base de datos
            $db = $this->conectarBaseDatos();
            $sql = $this->leerScriptSQL("insertarEtapa.sql");
            $stmt = $db->prepare($sql);

            $fichero = fopen(__DIR__ . "/etapas.csv", "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir etapas.csv");
            }

            fgetcsv($fichero, 0, ";");

            $insertadas = 0;
            while (($fila = fgetcsv($fichero, 0, ";")) !== false) {
                $etapa     = (int) $fila[0];
                $fecha     = $fila[1];
                $salida    = $fila[2];
                $llegada   = $fila[3];
                $distancia = floatval($fila[4]);
                $insertadas++;

                $stmt->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $distancia);
                $stmt->execute();
            }

            return "Se han cargado $insertadas etapas.";
        }
        catch (mysqli_sql_exception $e) {
            return "Error MySQL: ". $e->getMessage();
        }
        catch (Exception $e) {
            return "Error general: ". $e->getMessage();
        }
        finally {
            if ($fichero !== null && $fichero !== false) {
                fclose($fichero);
            }
            if ($stmt !== null) {
                $stmt->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* TODO: Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $db = null;
        $stmtEquipo = null;
        $stmtCorredor = null;

        try {
            $contenido = file_get_contents(__DIR__ . "/../js/recursos/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer lavuelta.json");
            }

            $datos = json_decode($contenido, true);
            if (!is_array($datos) || !isset($datos["equipos"])) {
                throw new Exception("El archivo lavuelta.json no tiene el formato esperado");
            }

            $db = $this->conectarBaseDatos();
            $stmtEquipo = $db->prepare($this->leerScriptSQL("insertarEquipo.sql"));
            $stmtCorredor = $db->prepare($this->leerScriptSQL("insertarCorredor.sql"));

            $numEquipos = 0;
            $numCorredores = 0;

            foreach ($datos["equipos"] as $indice => $equipo) {
                $idEquipo = $indice + 1;
                $codigoUci = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];

                $stmtEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $stmtEquipo->execute();
                $numEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombreCorredor = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"];

                    $stmtCorredor->bind_param("issi", $dorsal, $nombreCorredor, $nacionalidad, $idEquipo);
                    $stmtCorredor->execute();
                    $numCorredores++;
                }
            }

            return "Se han cargado $numEquipos equipos y $numCorredores corredores.";
        }
        catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();
        }
        catch (Exception $e) {
            return "Error general: " . $e->getMessage();
        }
        finally {
            if ($stmtEquipo !== null) {
                $stmtEquipo->close();
            }
            if ($stmtCorredor !== null) {
                $stmtCorredor->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* TODO: Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $db = null;
        $stmt = null;

        try {
            $contenido = file_get_contents(__DIR__ . "/abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer abandonos.xml");
            }

            $xml = new SimpleXMLElement($contenido);

            $db = $this->conectarBaseDatos();
            $stmt = $db->prepare($this->leerScriptSQL("insertarAbandono.sql"));

            $insertados = 0;

            foreach ($xml->etapa as $etapa) {
                $numEtapa = (int) $etapa["numero"];

                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    $stmt->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $stmt->execute();
                    $insertados++;
                }
            }

            return "Se han cargado $insertados abandonos.";
        }
        catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();
        }
        catch (Exception $e) {
            return "Error general: " . $e->getMessage();
        }
        finally {
            if ($stmt !== null) {
                $stmt->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* TODO */
    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            $fichero = null;
            $corredores = [];
            try {
                $fichero = fopen(__DIR__ . "/etapa21.csv", "r");
                if ($fichero === false) {
                    throw new Exception("No se pudo abrir etapa21.csv");
                }

                fgetcsv($fichero, 0, ";"); /* Cabecera */

                while (($fila = fgetcsv($fichero, 0, ";")) !== false) {
                    if (count($fila) < 8) {
                        continue;
                    }
                    $corredores[] = new Corredor(
                        trim($fila[0]), trim($fila[1]), trim($fila[2]), trim($fila[3]),
                        trim($fila[4]), trim($fila[5]), trim($fila[6]), trim($fila[7])
                    );
                }
                return $corredores;
            } catch (Exception $e) {
                throw new Exception("Error al leer etapa21.csv: " . $e->getMessage());
            } finally {
                if ($fichero !== null && $fichero !== false) {
                    fclose($fichero);
                }
            }
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }
    
    /* TODO: Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        set_time_limit(600); /* Descargar varias etapas puede superar los 30 s por defecto de PHP */

        $db = null;
        $stmt = null;

        try {
            $db = $this->conectarBaseDatos();

            /* Vacía las clasificaciones de cargas anteriores */
            $db->query($this->leerScriptSQL("vaciarClasificacionEtapa.sql"));

            /* Dorsales existentes, para no romper la clave foránea con corredores */
            $dorsalesValidos = [];
            $resultado = $db->query("SELECT dorsal FROM corredores");
            while ($fila = $resultado->fetch_assoc()) {
                $dorsalesValidos[(int) $fila["dorsal"]] = true;
            }
            $resultado->free();

            if (empty($dorsalesValidos)) {
                throw new Exception("No hay corredores en la base de datos. Carga primero el JSON.");
            }

            $stmt = $db->prepare($this->leerScriptSQL("insertarClasificacionEtapa.sql"));

            $insertados = 0;
            $etapasSinDatos = [];

            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $corredores = $this->descargarDatosEtapa($numEtapa);
                $insertadosEtapa = 0;
                $vistos = [];

                foreach ($corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $posicion = (int) $corredor->puesto;

                    /* Descarta filas vacías, sin posición, de dorsales desconocidos o repetidos */
                    if ($dorsal <= 0 || $posicion <= 0 || !isset($dorsalesValidos[$dorsal]) || isset($vistos[$dorsal])) {
                        continue;
                    }
                    $vistos[$dorsal] = true;

                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $stmt->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $stmt->execute();
                    $insertados++;
                    $insertadosEtapa++;
                }

                if ($insertadosEtapa === 0) {
                    $etapasSinDatos[] = $numEtapa;
                }
            }

            $mensaje = "Clasificaciones cargadas de las etapas 1 a $etapa: $insertados registros.";
            if (!empty($etapasSinDatos)) {
                $mensaje .= " Etapas sin datos publicados: " . implode(", ", $etapasSinDatos) . ".";
            }
            return $mensaje;
        }
        catch (mysqli_sql_exception $e) {
            return "Error MySQL: " . $e->getMessage();
        }
        catch (Exception $e) {
            return "Error general: " . $e->getMessage();
        }
        finally {
            if ($stmt !== null) {
                $stmt->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }
    
    /* TODO: Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $vacio = [
            'etapaActual' => 0,
            'infoEtapa'   => '',
            'etapa'       => [],
            'general'     => [],
            'equipos'     => []
        ];

        $db = null;
        try {
            $db = $this->conectarBaseDatos();

            $resultado = $db->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));
            $fila = $resultado->fetch_assoc();
            $resultado->free();

            $etapa = (int) ($fila["ultima"] ?? 0);
            if ($etapa === 0) {
                return $vacio;
            }

            return [
                'etapaActual' => $etapa,
                'infoEtapa'   => $this->obtenerInfoEtapa($db, $etapa),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($db, $etapa),
                'general'     => $this->obtenerClasificacionGeneral($db, $etapa),
                'equipos'     => $this->obtenerClasificacionEquipos($db, $etapa)
            ];
        }
        catch (mysqli_sql_exception $e) {
            /* El controlador captura Exception y muestra el aviso en la vista */
            throw new Exception("Error MySQL: " . $e->getMessage());
        }
        finally {
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* TODO: Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $stmt = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
        $stmt->bind_param("i", $etapa);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($fila === null) {
            return "";
        }

        $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"]);
        return $fila["salida"] . " > " . $fila["llegada"] . " - " . $fecha->format("d/m/Y");
    }

    /* TODO: Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $stmt = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
        $stmt->bind_param("i", $etapa);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $clasificacion = [];
        while ($fila = $resultado->fetch_assoc()) {
            $clasificacion[] = [
                'posicion'     => (int) $fila["posicion"],
                'dorsal'       => (int) $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo"]
            ];
        }
        $stmt->close();

        return $clasificacion;
    }

    /* TODO: Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
        /* El script tiene dos "?": etapas sumadas y abandonos hasta esa misma etapa */
        $stmt->bind_param("ii", $hastaEtapa, $hastaEtapa);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $clasificacion = [];
        $posicion = 0;
        while ($fila = $resultado->fetch_assoc()) {
            $posicion++;
            $clasificacion[] = [
                'posicion'     => $posicion,
                'dorsal'       => (int) $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo_total"]
            ];
        }
        $stmt->close();

        return $clasificacion;
    }

    /* TODO: Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $stmt = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
        $stmt->bind_param("i", $hastaEtapa);
        $stmt->execute();
        $resultado = $stmt->get_result();

        /* 1. Agrupa los tiempos por etapa y equipo (vienen ordenados de menor a mayor) */
        $tiemposPorEtapa = [];
        $datosEquipo = [];
        while ($fila = $resultado->fetch_assoc()) {
            $idEquipo = (int) $fila["id_equipo"];
            $tiemposPorEtapa[(int) $fila["etapa"]][$idEquipo][] = (int) $fila["tiempo_segundos"];
            $datosEquipo[$idEquipo] = ['codigo_uci' => $fila["codigo_uci"], 'equipo' => $fila["equipo"]];
        }
        $stmt->close();

        /* 2. Suma los 3 mejores tiempos de cada equipo en cada etapa y acumula por equipo */
        $totales = [];
        foreach ($tiemposPorEtapa as $equiposEtapa) {
            foreach ($equiposEtapa as $idEquipo => $tiempos) {
                $totales[$idEquipo] = ($totales[$idEquipo] ?? 0) + array_sum(array_slice($tiempos, 0, 3));
            }
        }

        /* 3. Ordena de menor a mayor tiempo y compone el resultado */
        asort($totales);

        $clasificacion = [];
        $posicion = 0;
        foreach ($totales as $idEquipo => $segundos) {
            $posicion++;
            $clasificacion[] = [
                'posicion'   => $posicion,
                'codigo_uci' => $datosEquipo[$idEquipo]['codigo_uci'],
                'equipo'     => $datosEquipo[$idEquipo]['equipo'],
                'tiempo'     => sprintf("%d:%02d:%02d", intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60)
            ];
        }

        return $clasificacion;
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

} // Fin de la clase GestorBaseDatos
