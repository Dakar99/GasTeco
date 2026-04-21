<?php
require 'vendor/autoload.php';
require 'config.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Recibimos filtros
$tipo = $_GET['tipo'] ?? 'diario';
$tipo_servicio = $_GET['tipo_servicio'] ?? '';
$fecha = $_GET['fecha'] ?? '';
$mes = $_GET['mes'] ?? '';
$anio = $_GET['anio'] ?? '';

/* =============================
   CONSULTA BASE
   ============================= */
$sql = "
    SELECT 
        p.id,
        p.fecha_pedido,
        p.cantidad,
        p.unidad,
        p.capacidad_kg,
        p.tipo_servicio,
        p.forma_pago,
        p.estado,

        c.id AS cliente_id,
        c.nombre AS cliente_nombre,
        c.telefono AS cliente_telefono,

        u.numero_unidad AS unidad_asignada
    FROM pedidos p
    LEFT JOIN clientes c ON p.cliente_id = c.id
    LEFT JOIN unidades_vehiculares u ON p.unidad_id = u.id
    WHERE 1=1
";

$param_types = "";
$params = [];

/* FILTROS */
if ($tipo_servicio !== "") {
    $sql .= " AND p.tipo_servicio = ?";
    $param_types .= "s";
    $params[] = $tipo_servicio;
}

if ($tipo === 'diario') {
    $sql .= " AND DATE(p.fecha_pedido) = ?";
    $param_types .= "s";
    $params[] = $fecha;

} elseif ($tipo === 'mensual') {
    $sql .= " AND DATE_FORMAT(p.fecha_pedido,'%Y-%m') = ?";
    $param_types .= "s";
    $params[] = $mes;

} else {
    $sql .= " AND YEAR(p.fecha_pedido) = ?";
    $param_types .= "i";
    $params[] = (int)$anio;
}

$sql .= " ORDER BY p.id ASC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$res = $stmt->get_result();

/* =========================================
   CALCULAR RESUMEN SEGÚN TIPO DE SERVICIO
   ========================================= */
$total_pedidos = 0;
$total_litros = 0.0;

$cil20 = 0;
$cil30 = 0;
$cil45 = 0;
$total_cilindros = 0;

// Reiniciamos puntero
$res->data_seek(0);

while ($r = $res->fetch_assoc()) {

    if ($tipo_servicio === "Estacionario") {

        $total_pedidos++;

        if ($r['unidad'] === "Litros") {
            $total_litros += floatval($r['cantidad']);
        }

    } elseif ($tipo_servicio === "Cilindro") {

        $total_pedidos++;

        if ($r['unidad'] === "Kg") {
            if ($r['capacidad_kg'] == "20") $cil20++;
            if ($r['capacidad_kg'] == "30") $cil30++;
            if ($r['capacidad_kg'] == "45") $cil45++;
        }

        $total_cilindros = $cil20 + $cil30 + $cil45;
    }
}

/* =============================
   CREAR DOCUMENTO EXCEL
   ============================= */
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// TÍTULO
$sheet->mergeCells("A1:H1");
$sheet->setCellValue("A1", "GAS TECOMATLÁN – Reporte de pedidos");

$sheet->mergeCells("A2:H2");
$sheet->setCellValue("A2", "Periodo: " . ($tipo === 'diario' ? $fecha : ($tipo === 'mensual' ? $mes : $anio)));

/* =============================
   RESUMEN DINÁMICO
   ============================= */
$lineaResumen = 4;
$sheet->setCellValue("A$lineaResumen", "Resumen del periodo:");
$sheet->getStyle("A$lineaResumen")->getFont()->setBold(true);
$lineaResumen++;

if ($tipo_servicio === "Estacionario") {

    $sheet->setCellValue("A$lineaResumen", "Total pedidos:");
    $sheet->setCellValue("B$lineaResumen", $total_pedidos);
    $lineaResumen++;

    $sheet->setCellValue("A$lineaResumen", "Total litros:");
    $sheet->setCellValue("B$lineaResumen", number_format($total_litros, 2));
    $lineaResumen++;

}

if ($tipo_servicio === "Cilindro") {

    $sheet->setCellValue("A$lineaResumen", "Total pedidos:");
    $sheet->setCellValue("B$lineaResumen", $total_pedidos);
    $lineaResumen++;

    $sheet->setCellValue("A$lineaResumen", "Cilindros 20 kg:");
    $sheet->setCellValue("B$lineaResumen", $cil20);
    $lineaResumen++;

    $sheet->setCellValue("A$lineaResumen", "Cilindros 30 kg:");
    $sheet->setCellValue("B$lineaResumen", $cil30);
    $lineaResumen++;

    $sheet->setCellValue("A$lineaResumen", "Cilindros 45 kg:");
    $sheet->setCellValue("B$lineaResumen", $cil45);
    $lineaResumen++;

    $sheet->setCellValue("A$lineaResumen", "Total cilindros:");
    $sheet->setCellValue("B$lineaResumen", $total_cilindros);
    $lineaResumen++;
}

/* =============================
   ENCABEZADOS DE TABLA
   ============================= */
$startRow = $lineaResumen + 1;

$headers = ["ID","Fecha","Cliente","Cantidad","Pago","Servicio","Estado","Unidad"];
$col = "A";

foreach ($headers as $h) {
    $sheet->setCellValue($col . $startRow, $h);
    $col++;
}

// Estilo encabezado
$sheet->getStyle("A$startRow:H$startRow")->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'color' => ['rgb' => '008000']
    ]
]);

/* =============================
   LLENAR TABLA
   ============================= */
$rowNum = $startRow + 1;
$res->data_seek(0);

while ($row = $res->fetch_assoc()) {

    $cantidad_txt = $row['cantidad'] . " " . $row['unidad'];

    if ($row['unidad'] === "Kg" && $row['tipo_servicio'] === "Cilindro") {
        $cantidad_txt = $row['cantidad'] . " cilindro(s) de {$row['capacidad_kg']}kg";
    }

    $sheet->setCellValue("A$rowNum", $row['id']);
    $sheet->setCellValue("B$rowNum", $row['fecha_pedido']);
    $sheet->setCellValue("C$rowNum", $row['cliente_id'] . " - " . $row['cliente_nombre']);
    $sheet->setCellValue("D$rowNum", $cantidad_txt);
    $sheet->setCellValue("E$rowNum", $row['forma_pago']);
    $sheet->setCellValue("F$rowNum", $row['tipo_servicio']);
    $sheet->setCellValue("G$rowNum", $row['estado']);
    $sheet->setCellValue("H$rowNum", $row['unidad_asignada']);

    $rowNum++;
}

/* =============================
   BORDES
   ============================= */
$sheet->getStyle("A$startRow:H" . ($rowNum - 1))->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN
        ]
    ]
]);

// Ajustar columnas
foreach (range('A','H') as $c) {
    $sheet->getColumnDimension($c)->setAutoSize(true);
}

/* =============================
   DESCARGA
   ============================= */
header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header("Content-Disposition: attachment; filename=reporte_pedidos.xlsx");
$writer = new Xlsx($spreadsheet);
$writer->save("php://output");
exit;

?>
