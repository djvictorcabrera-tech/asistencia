<?php
/**
 * SISTEMA DE REPORTES CSV A PDF - PANEL PRINCIPAL
 * 
 * Este archivo gestiona la carga del CSV, filtra los campos requeridos
 * y guarda los resultados en la sesión para permitir su exportación a PDF.
 */

// Iniciamos la sesión para poder transferir los datos procesados al script del PDF
session_start();

// Configuración de las 6 columnas estrictamente requeridas
$columnas_requeridas = ["ID de persona", "Nombre", "Departamento", "Fecha", "Entrada", "Salida"];
$errores = [];
$reporte_datos = [];

// Limpiar reportes previos en la sesión si se accede de cero
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['preview'])) {
    unset($_SESSION['datos_reporte']);
}

// Procesar el formulario cuando se envía el archivo CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_csv'])) {
    $archivo = $_FILES['archivo_csv'];

    // 1. Validaciones iniciales del archivo cargado
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $errores[] = "Error al subir el archivo al servidor.";
    } else {
        $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        if (strtolower($extension) !== 'csv') {
            $errores[] = "Formato no válido. Por favor, suba un archivo con extensión .csv";
        } else {
            // 2. Intentar abrir el archivo para lectura
            if (($gestor = fopen($archivo['tmp_name'], "r")) !== FALSE) {
                
                // Analizar la primera línea para detectar automáticamente el separador (, o ;)
                $primera_linea = fgets($gestor);
                $separador = (substr_count($primera_linea, ';') > substr_count($primera_linea, ',')) ? ';' : ',';
                rewind($gestor); // Regresar al inicio del archivo

                // Leer la fila de encabezados
                $encabezados = fgetcsv($gestor, 1000, $separador);
                
                // Limpiar caracteres extraños (como el BOM de Excel) y espacios en los encabezados
                $encabezados = array_map(function($col) {
                    return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $col));
                }, $encabezados);

                // 3. Mapear las posiciones de las columnas requeridas
                $indices_mapa = [];
                foreach ($columnas_requeridas as $columna) {
                    $posicion = array_search($columna, $encabezados);
                    if ($posicion === FALSE) {
                        $errores[] = "No se encontró la columna obligatoria: '<strong>$columna</strong>'.";
                    } else {
                        $indices_mapa[$columna] = $posicion;
                    }
                }

                // 4. Si el archivo es válido, procesar las filas de datos
                if (empty($errores)) {
                    while (($fila = fgetcsv($gestor, 1000, $separador)) !== FALSE) {
                        // Omitir líneas vacías
                        if (empty(array_filter($fila))) continue;

                        $registro = [];
                        foreach ($indices_mapa as $nombre_columna => $indice) {
                            // Sanitizar entradas para visualización segura en HTML
                            $registro[$nombre_columna] = isset($fila[$indice]) ? htmlspecialchars(trim($fila[$indice])) : '';
                        }
                        $reporte_datos[] = $registro;
                    }
                    
                    // Almacenar el resultado en la sesión global para que exportar_pdf.php lo herede
                    $_SESSION['datos_reporte'] = $reporte_datos;
                }
                fclose($gestor);
            } else {
                $errores[] = "No se pudo abrir el archivo CSV.";
            }
        }
    }
}

// Si ya había datos en la sesión, los recuperamos (por si se refresca la página)
if (isset($_SESSION['datos_reporte']) && empty($reporte_datos)) {
    $reporte_datos = $_SESSION['datos_reporte'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Reportes - CSV a PDF</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f3f4f6; color: #1f2937; margin: 0; padding: 30px; }
        .container { max-width: 1100px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        h2 { color: #111827; border-bottom: 2px solid #2563eb; padding-bottom: 12px; margin-top: 0; }
        .upload-zone { background-color: #f9fafb; border: 2px dashed #d1d5db; padding: 25px; border-radius: 6px; text-align: center; margin-bottom: 25px; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-blue { background-color: #2563eb; color: white; }
        .btn-blue:hover { background-color: #1d4ed8; }
        .btn-green { background-color: #10b981; color: white; margin-bottom: 15px; }
        .btn-green:hover { background-color: #059669; }
        .alert-error { background-color: #fee2e2; border-left: 4px solid #ef4444; color: #991b1b; padding: 15px; border-radius: 4px; margin-bottom: 20px; list-style-position: inside; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background-color: #1f2937; color: #ffffff; text-align: left; padding: 12px; font-size: 14px; }
        td { padding: 12px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        tr:nth-child(even) { background-color: #f9fafb; }
    </style>
</head>
<body>

<div class="container">
    <h2>📋 Generador de Reportes (CSV a PDF)</h2>
    
    <!-- Formulario de carga de archivos -->
    <div class="upload-zone">
        <form action="" method="POST" enctype="multipart/form-data">
            <label style="display:block; font-weight:600; margin-bottom:10px;">Seleccione el archivo CSV a procesar:</label>
            <input type="file" name="archivo_csv" accept=".csv" required>
            <br><br>
            <button type="submit" class="btn btn-blue">Cargar y Procesar</button>
        </form>
    </div>

    <!-- Mostrar errores de validación -->
    <?php if (!empty($errores)): ?>
        <div class="alert-error">
            <h4 style="margin: 0 0 10px 0;">Errores encontrados:</h4>
            <?php foreach ($errores as $error): ?>
                <p style="margin:4px 0;"><?php echo $error; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Vista previa de los datos y botón de descarga PDF -->
    <?php if (!empty($reporte_datos)): ?>
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3>📊 Vista Previa del Reporte</h3>
            <!-- Enlace que dispara el script creador del PDF -->
            <a href="exportar_pdf.php" target="_blank" class="btn btn-green">📄 Exportar a PDF</a>
        </div>
        
        <table>
            <thead>
                <tr>
                    <?php foreach ($columnas_requeridas as $columna): ?>
                        <th><?php echo $columna; ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reporte_datos as $fila): ?>
                    <tr>
                        <?php foreach ($columnas_requeridas as $columna): ?>
                            <td><?php echo $fila[$columna]; ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>