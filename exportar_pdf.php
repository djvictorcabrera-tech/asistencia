<?php
/**
 * GENERADOR DE PDF CORREGIDO Y OPTIMIZADO (VERSIÓN FINAL ASEGURADA)
 * 
 * Este script lee la sesión, limpia salidas residuales del servidor
 * y genera el PDF manejando correctamente la codificación de caracteres y textos largos.
 */

// 1. Evitar que cualquier micro-espacio o advertencia previa rompa el PDF
ob_start(); 

session_start();

// Verificar si existen datos en la sesión
if (!isset($_SESSION['datos_reporte']) || empty($_SESSION['datos_reporte'])) {
    die("Error: No hay datos disponibles para generar el PDF. Regresa al panel principal y carga el archivo CSV.");
}

// Incluir la librería FPDF
require('fpdf/fpdf.php');

/**
 * Función auxiliar para convertir textos a la codificación de FPDF (ISO-8859-1)
 * Además, previene errores si el valor no es un string.
 */
function limpiarTexto($texto) {
    if ($texto === null || is_array($texto)) {
        return '';
    }
    $texto = (string)$texto;
    if ($texto === '') {
        return '';
    }
    
    // Convertimos de UTF-8 a Windows-1252 ignorando caracteres inválidos
    return iconv('UTF-8', 'windows-1252//IGNORE', $texto);
}

/**
 * Extensión de FPDF para controlar Encabezados y Pies de página
 */
class MiPDF extends FPDF {
    
    function Header() {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(31, 41, 55);
        $this->Cell(0, 10, iconv('UTF-8', 'windows-1252//IGNORE', 'REPORTE INSTITUCIONAL DE ASISTENCIA'), 0, 1, 'C');
        
        $this->SetFont('Arial', 'I', 9);
        $this->SetTextColor(107, 114, 128);
        $this->Cell(0, 5, iconv('UTF-8', 'windows-1252//IGNORE', 'Campos Filtrados: ID de persona, Nombre, Departamento, Fecha, Entrada, Salida'), 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(156, 163, 175);
        $this->Cell(0, 10, iconv('UTF-8', 'windows-1252//IGNORE', 'Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// 2. Configurar el lienzo en Horizontal (Landscape), milímetros, tamaño A4
$pdf = new MiPDF('L', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(true, 20); // Margen de seguridad inferior
$pdf->AddPage();

// 3. Medidas estrictas para las 6 columnas (Total: 265mm) -> [CORREGIDO]
$anchos_columnas = [30, 70, 55, 40, 35, 35];

// 4. Dibujar Encabezado de la tabla
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(31, 41, 55);  // Fondo oscuro (#1F2937)
$pdf->SetTextColor(255, 255, 255); // Texto blanco

$columnas_titulos = ["ID persona", "Nombre", "Departamento", "Fecha", "Entrada", "Salida"];

for ($i = 0; $i < count($columnas_titulos); $i++) {
    $pdf->Cell($anchos_columnas[$i], 10, limpiarTexto($columnas_titulos[$i]), 1, 0, 'L', true);
}
$pdf->Ln();

// 5. Renderizar las filas de datos de la sesión
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(51, 51, 51);

$alternar_color = false;

foreach ($_SESSION['datos_reporte'] as $fila) {
    if ($alternar_color) {
        $pdf->SetFillColor(249, 250, 251);
    } else {
        $pdf->SetFillColor(255, 255, 255);
    }
    
    // Preparación de textos variables para evitar desbordamiento horizontal -> [CORREGIDO $_fila]
    $nombre = (string)($fila['Nombre'] ?? '');
    if (strlen($nombre) > 32) { 
        $nombre = substr($nombre, 0, 29) . '...';
    }

    $depto = (string)($fila['Departamento'] ?? '');
    if (strlen($depto) > 24) { 
        $depto = substr($depto, 0, 21) . '...';
    }

    // Imprimir celdas aplicando el truncado de seguridad -> [CORREGIDO los índices]
    $pdf->Cell($anchos_columnas[0], 8, limpiarTexto($fila['ID de persona'] ?? ''), 1, 0, 'L', true);
    $pdf->Cell($anchos_columnas[1], 8, limpiarTexto($nombre), 1, 0, 'L', true);
    $pdf->Cell($anchos_columnas[2], 8, limpiarTexto($depto), 1, 0, 'L', true);
    $pdf->Cell($anchos_columnas[3], 8, limpiarTexto($fila['Fecha'] ?? ''), 1, 0, 'L', true);
    $pdf->Cell($anchos_columnas[4], 8, limpiarTexto($fila['Entrada'] ?? ''), 1, 0, 'L', true);
    $pdf->Cell($anchos_columnas[5], 8, limpiarTexto($fila['Salida'] ?? ''), 1, 0, 'L', true);
    
    $pdf->Ln();
    $alternar_color = !$alternar_color;
}

// 6. Limpiar cualquier remanente del búfer antes de despachar las cabeceras del PDF
if (ob_get_length()) {
    ob_end_clean();
}

// Enviar el PDF al navegador con instrucción de renderizado inmediato
$pdf->Output('I', 'Reporte_Asistencia.pdf');
exit;
?>
