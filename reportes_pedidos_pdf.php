<?php
require('fpdf/fpdf.php');
include(__DIR__ . '/config.php');
ob_start();
error_reporting(0);

// ==========================
// DATOS RECIBIDOS
// ==========================

$fecha_descarga = date('Y-m-d H:i');

// Detectar tipo de periodo automáticamente
$fecha = $_GET['fecha'] ?? null;   
$mes   = $_GET['mes']   ?? null;  
$anio  = $_GET['anio']  ?? null;   

// Determinar periodo consultado
if ($fecha) {
    $periodo = "Día: $fecha";
} elseif ($mes) {
    $periodo = "Mes: $mes";
} elseif ($anio) {
    $periodo = "Año: $anio";
} else {
    $periodo = "Todo el historial";
}

$tipo_servicio = $_GET['tipo_servicio'] ?? '';

if ($tipo_servicio === "Cilindro") {
    $titulo_pdf = "Reporte de Pedidos de Cilindros";
} elseif ($tipo_servicio === "Estacionario") {
    $titulo_pdf = "Reporte de Pedidos de Gas Estacionario";
} else {
    $titulo_pdf = "Reporte General de Pedidos";
}


// ==========================
// CONSULTA DE PEDIDOS
// ==========================

$query = $conn->prepare("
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
    ORDER BY p.id ASC
");
$query->execute();
$result = $query->get_result();


// ==========================
// CALCULAR TOTALES
// ==========================

$contador_pedidos = 0;
$total_litros = 0;
$cil20 = 0;
$cil30 = 0;
$cil45 = 0;

// Guardamos las filas para después imprimir la tabla
$rows = [];

while ($row = $result->fetch_assoc()) {

    $contador_pedidos++;

    if ($row['tipo_servicio'] === "Estacionario") {
        $total_litros += $row['cantidad'];
    }

    if ($row['tipo_servicio'] === "Cilindro") {
        if ($row['capacidad_kg'] == 20) $cil20++;
        if ($row['capacidad_kg'] == 30) $cil30++;
        if ($row['capacidad_kg'] == 45) $cil45++;
    }

    $rows[] = $row; // GUARDAR FILA
}


// ==========================
// INICIA PDF
// ==========================

$pdf = new FPDF('P', 'mm', 'Letter');
$pdf->AddPage();

// LOGO
$logo = "img/Logotipo_Gas_Tecomatlan.png";
if (file_exists($logo)) {
    $pdf->Image($logo, 10, 10, 40);
}

$desfase = 10;


// ENCABEZADO
$pdf->SetXY(0 + $desfase, 15);
$pdf->SetFont('Arial','B',18);
$pdf->Cell(0,10,utf8_decode('GAS TECOMATLÁN'),0,1,'C');

$pdf->SetFont('Arial','B',14);
$pdf->SetX(0 + $desfase);
$pdf->Cell(0,10,utf8_decode($titulo_pdf),0,1,'C');

$pdf->Ln(3);

// DIRECCIÓN
$pdf->SetFont('Arial','',10);
$pdf->Cell(0,5,utf8_decode('Dirección: Carretera Palomas - Tlapa Kilómetro 18.75, Tecomatlán.'),0,1,'C');
$pdf->Cell(0,5,utf8_decode('74870 Tecomatlán, Puebla.'),0,1,'C');
$pdf->Cell(0,5,utf8_decode('Teléfono: 275 441 2120'),0,1,'C');

$pdf->Ln(5);


// ==========================
// RESUMEN IZQUIERDA + CILINDROS DERECHA
// ==========================

$yInicio = 60;

// Resumen izquierdo
$pdf->SetFont('Arial','B',12);
$pdf->SetXY(10, $yInicio);
$pdf->Cell(90,8,"Resumen del período",0,1,'L');

$pdf->SetFont('Arial','',11);

$pdf->SetXY(10, $yInicio + 10);
$pdf->Cell(90,7,"Fecha del reporte (descarga): $fecha_descarga",0,1,'L');

$pdf->SetXY(10, $yInicio + 17);
$pdf->Cell(90,7,utf8_decode("Periodo consultado: $periodo"),0,1,'L');

$pdf->SetXY(10, $yInicio + 24);
$pdf->Cell(90,7,"Total de pedidos: $contador_pedidos",0,1,'L');

$yLeft = $yInicio + 31;

if ($tipo_servicio === "Estacionario" || $tipo_servicio === "") {
    $pdf->SetXY(10, $yLeft);
    $pdf->Cell(90,7,"Total de litros solicitados: " . number_format($total_litros, 2) . " L",0,1,'L');
    $yLeft += 7;
}


// Columna derecha: Cilindros
$yRight = $yInicio;

if ($tipo_servicio === "Cilindro" || $tipo_servicio === "") {

    $pdf->SetFont('Arial','B',12);
    $pdf->SetXY(150, $yRight);
    $pdf->Cell(50,7,utf8_decode("Cilindros solicitados:"),0,1,'L');

    $yRight += 8;
    $pdf->SetFont('Arial','',11);

    $pdf->SetXY(150, $yRight);
    $pdf->Cell(50,7,"20 kg: $cil20",0,1,'L');

    $yRight += 7;
    $pdf->SetXY(150, $yRight);
    $pdf->Cell(50,7,"30 kg: $cil30",0,1,'L');

    $yRight += 7;
    $pdf->SetXY(150, $yRight);
    $pdf->Cell(50,7,"45 kg: $cil45",0,1,'L');
}



// ==========================
// TABLA
// ==========================

$tablaY = max($yLeft, $yRight) + 10;
$pdf->SetY($tablaY);

$pdf->SetFont('Arial','B',11);
$pdf->SetFillColor(0,102,0);
$pdf->SetTextColor(255,255,255);

$w = [12, 30, 45, 25, 22, 25, 25, 18];
$headers = ['ID','Fecha','Cliente','Cant.','Pago','Servicio','Estado','Unidad'];

foreach ($headers as $i => $col) {
    $pdf->Cell($w[$i],8,$col,1,0,'C',true);
}
$pdf->Ln();

$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(0,0,0);


// IMPRESIÓN DE FILAS
if (count($rows) > 0) {
    foreach ($rows as $row) {

        $fecha_sin_seg = substr($row['fecha_pedido'], 0, 16);
        $cliente = "(".$row['cliente_id'].") ".utf8_decode($row['cliente_nombre']);

        $pdf->Cell($w[0],8,$row['id'],1);
        $pdf->Cell($w[1],8,$fecha_sin_seg,1);
        $pdf->Cell($w[2],8,$cliente,1);
        $pdf->Cell($w[3],8,$row['cantidad'].' '.$row['unidad'],1);
        $pdf->Cell($w[4],8,$row['forma_pago'],1);
        $pdf->Cell($w[5],8,$row['tipo_servicio'],1);
        $pdf->Cell($w[6],8,$row['estado'],1);
        $pdf->Cell($w[7],8,($row['unidad_asignada'] ?: '—'),1);
        $pdf->Ln();
    }
} else {
    $pdf->Ln(5);
    $pdf->SetFont('Arial','I',11);
    $pdf->Cell(0,10,'No hay pedidos en el período seleccionado.',0,1,'C');
}


// PIE
$pdf->Ln(5);
$pdf->SetFont('Arial','I',9);
$pdf->Cell(0,10,'Reporte generado automaticamente por el sistema Gas Tecomatlan',0,1,'C');

$pdf->Output('D', 'reporte_gas.pdf');
?>
