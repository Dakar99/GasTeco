<?php
// reportes_pedidos.php - Reporte diario, mensual y anual de pedidos
require 'auth.php';
require 'config.php';

// Tipo de reporte: diario, mensual, anual
$tipo = $_GET['tipo'] ?? 'diario';

// ==========================
// TITULO DINÁMICO DEL PDF
// ==========================
$tipo_servicio = $_GET['tipo_servicio'] ?? '';


$hoy = date('Y-m-d');
$mesActual = date('Y-m');
$anioActual = date('Y');

// Valores seleccionados en el formulario
$fecha_sel = $_GET['fecha'] ?? $hoy;         // para diario
$mes_sel = $_GET['mes'] ?? $mesActual;   // para mensual (YYYY-MM)
$anio_sel = $_GET['anio'] ?? $anioActual;  // para anual

// Para mostrar en el título del reporte
$descripcion_periodo = '';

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
    p.direccion_entrega,
    p.referencia_entrega,

    c.id AS cliente_id,
    c.nombre,
    c.telefono,

    u.numero_unidad AS unidad_asignada

  FROM pedidos p
  JOIN clientes c 
      ON p.cliente_id = c.id
  LEFT JOIN unidades_vehiculares u 
      ON p.unidad_id = u.id
  WHERE 1=1
";



$param_types = '';
$params = [];

// FILTRO: tipo de servicio
if ($tipo_servicio !== '') {
  $sql .= " AND p.tipo_servicio = ? ";
  $param_types .= 's';
  $params[] = $tipo_servicio;
}

if ($tipo === 'diario') {
  $descripcion_periodo = "Día: " . $fecha_sel;
  $sql .= " AND DATE(p.fecha_pedido) = ? ORDER BY p.fecha_pedido DESC";
  $param_types .= 's';
  $params[] = $fecha_sel;

} elseif ($tipo === 'mensual') {

  $anio = substr($mes_sel, 0, 4);
  $mes = substr($mes_sel, 5, 2);

  $descripcion_periodo = "Mes: " . $mes_sel;
  $sql .= " AND YEAR(p.fecha_pedido) = ? AND MONTH(p.fecha_pedido) = ? ORDER BY p.fecha_pedido DESC";
  $param_types .= 'ii';
  $params[] = (int) $anio;
  $params[] = (int) $mes;

} else {

  $descripcion_periodo = "Año: " . $anio_sel;
  $sql .= " AND YEAR(p.fecha_pedido) = ? ORDER BY p.fecha_pedido DESC";
  $param_types .= 'i';
  $params[] = (int) $anio_sel;
}

$stmt = $conn->prepare($sql);

if ($param_types !== '') {
  $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$res = $stmt->get_result();

// Totales
$total_pedidos = 0;
$total_litros = 0;

// Totales de cilindros por capacidad
$total_cilindros = 0;
$total_cilindros_20 = 0;
$total_cilindros_30 = 0;
$total_cilindros_45 = 0;

$pedidos = [];
while ($row = $res->fetch_assoc()) {
  $pedidos[] = $row;
  $total_pedidos++;

  // Litros (estacionario)
  if ($row['unidad'] === 'Litros') {
    $total_litros += (float) $row['cantidad'];
  }

  // Cilindros
  if ($row['unidad'] === 'Kg' && $row['tipo_servicio'] === 'Cilindro') {
    $cantidad = (int) $row['cantidad'];
    $cap = $row['capacidad_kg'];

    $total_cilindros += $cantidad;

    if ($cap === '20')
      $total_cilindros_20 += $cantidad;
    elseif ($cap === '30')
      $total_cilindros_30 += $cantidad;
    elseif ($cap === '45')
      $total_cilindros_45 += $cantidad;
  }
}

$stmt->close();

// URL para PDF
$url_pdf = "reportes_pedidos_pdf.php?tipo=" . urlencode($tipo);
$url_pdf .= "&tipo_servicio=" . urlencode($tipo_servicio);

if ($tipo === 'diario') {
  $url_pdf .= "&fecha=" . urlencode($fecha_sel);
} elseif ($tipo === 'mensual') {
  $url_pdf .= "&mes=" . urlencode($mes_sel);
} else {
  $url_pdf .= "&anio=" . urlencode($anio_sel);
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <title>Reportes de pedidos - Gas Tecomatlán</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_admin.css">
</head>

<body>
  <header>
    <div>
      <h1>Reportes de pedidos</h1>
      <div class="sub">Gas Tecomatlán · Reporte <?php echo htmlspecialchars($tipo); ?></div>
    </div>
    <div>
      <a href="index.php">Panel</a> |
      <a href="logout.php">Salir</a>
    </div>
  </header>

  <div class="container">

    <!-- Filtros -->
    <div class="card" style="margin-bottom:20px;">
      <div class="card-body">
        <h2>Filtros de reporte</h2>
        <form method="get" class="filtros-form">

          <label>Tipo de reporte</label>
          <select name="tipo" onchange="this.form.submit()">
            <option value="diario" <?php if ($tipo === 'diario')
              echo 'selected'; ?>>Diario</option>
            <option value="mensual" <?php if ($tipo === 'mensual')
              echo 'selected'; ?>>Mensual</option>
            <option value="anual" <?php if ($tipo === 'anual')
              echo 'selected'; ?>>Anual</option>
          </select>

          <!-- 🔥 NUEVO FILTRO -->
          <label>Tipo de servicio</label>
          <select name="tipo_servicio">
            <option value="">-- Todos --</option>
            <option value="Cilindro" <?= $tipo_servicio === 'Cilindro' ? 'selected' : '' ?>>Cilindro</option>
            <option value="Estacionario" <?= $tipo_servicio === 'Estacionario' ? 'selected' : '' ?>>Gas Estacionario
            </option>
          </select>

          <?php if ($tipo === 'diario'): ?>
            <label>Fecha</label>
            <input type="date" name="fecha" value="<?php echo htmlspecialchars($fecha_sel); ?>">
          <?php elseif ($tipo === 'mensual'): ?>
            <label>Mes</label>
            <input type="month" name="mes" value="<?php echo htmlspecialchars($mes_sel); ?>">
          <?php else: ?>
            <label>Año</label>
            <input type="number" name="anio" min="2000" max="2100" value="<?php echo htmlspecialchars($anio_sel); ?>">
          <?php endif; ?>

          <button type="submit">Ver reporte</button>
        </form>
      </div>
    </div>

    <!-- Resumen -->
    <div class="card" style="margin-bottom:20px;">
      <div class="card-body">
        <h2>Resumen del periodo</h2>

        <p><strong><?php echo htmlspecialchars($descripcion_periodo); ?></strong></p>

        <?php if ($tipo_servicio !== ''): ?>
          <p><strong>Servicio seleccionado:</strong> <?= htmlspecialchars($tipo_servicio) ?></p>
        <?php else: ?>
          <p><strong>Servicio seleccionado:</strong> Todos</p>
        <?php endif; ?>

        <p>Total de pedidos:
          <strong><?php echo $total_pedidos; ?></strong>
        </p>

        <!-- 🔥 SOLO LITROS (si Estacionario o Todos) -->
        <?php if ($tipo_servicio === 'Estacionario' || $tipo_servicio === ''): ?>
          <p>Total de litros solicitados:
            <strong><?php echo number_format($total_litros, 2); ?> L</strong>
          </p>
        <?php endif; ?>

        <!-- 🔥 SOLO CILINDROS (si Cilindro o Todos) -->
        <?php if ($tipo_servicio === 'Cilindro' || $tipo_servicio === ''): ?>
          <p>Total de cilindros solicitados:
            <strong><?php echo number_format($total_cilindros); ?> cilindros</strong>
          </p>

          <ul style="font-size:0.9rem; margin-top:5px; padding-left:18px;">
            <li>Cilindros 20 kg: <strong><?= $total_cilindros_20 ?></strong></li>
            <li>Cilindros 30 kg: <strong><?= $total_cilindros_30 ?></strong></li>
            <li>Cilindros 45 kg: <strong><?= $total_cilindros_45 ?></strong></li>
          </ul>
        <?php endif; ?>


        <!-- BOTONES PDF SEGÚN TIPO DE SERVICIO -->
        <div class="pdf-buttons">

          <!-- BOTÓN EXCEL -->
          <a href="reporte_pedidos_excel.php?tipo=<?= $tipo ?>
    <?php if ($tipo === 'diario'): ?>&fecha=<?= $fecha_sel ?><?php endif; ?>
    <?php if ($tipo === 'mensual'): ?>&mes=<?= $mes_sel ?><?php endif; ?>
    <?php if ($tipo === 'anual'): ?>&anio=<?= $anio_sel ?><?php endif; ?>
    &tipo_servicio=<?= $tipo_servicio ?>" class="excel-btn" style="
        display:inline-block;
        padding:8px 12px;
        background:#1d6f42;
        color:white;
        text-decoration:none;
        border-radius:5px;
        margin-left:10px;
   ">
            📊 Exportar Excel
          </a>


          <?php
          // Construir URL base según tipo de periodo
          $base_url_pdf = "reportes_pedidos_pdf.php?tipo=" . $tipo;

          if ($tipo === 'diario') {
            $base_url_pdf .= "&fecha=" . $fecha_sel;
          } elseif ($tipo === 'mensual') {
            $base_url_pdf .= "&mes=" . $mes_sel;
          } else {
            $base_url_pdf .= "&anio=" . $anio_sel;
          }
          ?>

          <?php if ($tipo_servicio === ''): ?>
            <a href="<?= $base_url_pdf ?>&tipo_servicio=" class="btn-pdf">
              📄 PDF - Todos
            </a>


          <?php elseif ($tipo_servicio === 'Cilindro'): ?>
            <a href="<?= $base_url_pdf ?>&tipo_servicio=Cilindro" class="btn-pdf">
              🟢 PDF - Solo Cilindros
            </a>


          <?php elseif ($tipo_servicio === 'Estacionario'): ?>
            <a href="<?= $base_url_pdf ?>&tipo_servicio=Estacionario" class="btn-pdf">
              🔥 PDF - Gas Estacionario
            </a>

          <?php endif; ?>

        </div>

      </div>
    </div>


    <!-- Detalle de pedidos -->
    <table>
      <thead>
        <tr>
          <th>Folio</th>
          <th>Fecha</th>
          <th>Cliente</th>
          <th>Pedido</th>
          <th>Pago</th>
          <th>Entrega</th>
          <th>Estado</th>
        </tr>
      </thead>
      <tbody>

        <?php if (empty($pedidos)): ?>
          <tr>
            <td colspan="7">No hay pedidos con los filtros seleccionados.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($pedidos as $row): ?>

            <?php
            $cantidad_txt = $row['cantidad'] . ' ' . $row['unidad'];

            if ($row['unidad'] === 'Kg' && $row['tipo_servicio'] === 'Cilindro') {
              $cantidad_txt = $row['cantidad'] . " cilindro(s) de {$row['capacidad_kg']} kg";
            }

            $estado_html = htmlspecialchars($row['estado']);
            switch ($row['estado']) {
              case 'Pendiente':
                $estado_html = '<span class="badge badge-pendiente">Pendiente</span>';
                break;
              case 'En proceso':
                $estado_html = '<span class="badge badge-proceso">En proceso</span>';
                break;
              case 'Entregado':
                $estado_html = '<span class="badge badge-entregado">Entregado</span>';
                break;
              case 'Cancelado':
                $estado_html = '<span class="badge badge-cancelado">Cancelado</span>';
                break;
            }
            ?>

            <tr>
              <td>#<?= $row['id'] ?></td>
              <td><?= $row['fecha_pedido'] ?></td>
              <td>
                (<?= $row['cliente_id'] ?>) <?= htmlspecialchars($row['nombre']) ?><br>
                Tel: <?= htmlspecialchars($row['telefono']) ?>
              </td>
              <td>
                <?= $cantidad_txt ?><br>
                <div class="chip-servicio"><?= htmlspecialchars($row['tipo_servicio']) ?></div>

                <?php if (!empty($row['unidad_asignada'])): ?>
                  <br><strong>Unidad:</strong> <?= htmlspecialchars($row['unidad_asignada']) ?>
                <?php endif; ?>
              </td>
              <td><span class="chip-pago"><?= htmlspecialchars($row['forma_pago']) ?></span></td>
              <td>
                <strong>Dirección:</strong><br>
                <?= nl2br(htmlspecialchars($row['direccion_entrega'])) ?><br>
                <strong>Referencia:</strong><br>
                <?= nl2br(htmlspecialchars($row['referencia_entrega'])) ?>
              </td>
              <td><?= $estado_html ?></td>
            </tr>

          <?php endforeach; ?>
        <?php endif; ?>

      </tbody>
    </table>
  </div>

</body>

</html>