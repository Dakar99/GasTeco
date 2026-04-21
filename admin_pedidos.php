<?php
require 'auth.php';
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pedido_id'], $_POST['estado'])) {
    $pedido_id = (int)$_POST['pedido_id'];
    $estado    = $_POST['estado'];

    $estados_validos = ['Pendiente','En proceso','Entregado','Cancelado'];
    if (in_array($estado, $estados_validos, true)) {
        $stmt = $conn->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
        $stmt->bind_param("si", $estado, $pedido_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: admin_pedidos.php");
    exit;
}

/*
 * Ahora también traemos más datos de la unidad:
 *  - p.unidad_id        (FK)
 *  - u.id               (id real de la unidad)
 *  - u.nombre_unidad
 *  - u.numero_unidad
 *  - u.tipo_unidad      (Cilindrera / Pipa)
 *  - u.ruta
 *  - u.zona
 *  - u.activa
 */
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
      p.unidad_id,

      c.id   AS cliente_id,
      c.nombre,
      c.telefono,

      u.id            AS unidad_real_id,
      u.numero_unidad,
      u.tipo_unidad,
      u.ruta,
      u.zona,
      u.activa
  FROM pedidos p
  JOIN clientes c
      ON p.cliente_id = c.id
  LEFT JOIN unidades_vehiculares u
      ON p.unidad_id = u.id
  ORDER BY p.fecha_pedido DESC
";
$res = $conn->query($sql);

function badge_estado($estado) {
    switch ($estado) {
        case 'Pendiente':   return '<span class="badge badge-pendiente">Pendiente</span>';
        case 'En proceso':  return '<span class="badge badge-proceso">En proceso</span>';
        case 'Entregado':   return '<span class="badge badge-entregado">Entregado</span>';
        case 'Cancelado':   return '<span class="badge badge-cancelado">Cancelado</span>';
        default:            return htmlspecialchars($estado);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Panel de pedidos - Gas Tecomatlán</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_admin.css">
</head>
<body>
<header>
  <div>
    <h1>Panel de pedidos</h1>
    <div class="sub">Gas Tecomatlán · Control de pedidos por número de cliente</div>
  </div>
  <div>
    <a href="index.php">Panel</a> |
    <a href="logout.php">Salir</a>
  </div>
</header>

<div class="container">
  <table>
    <thead>
      <tr>
        <th>Folio</th>
        <th>Fecha</th>
        <th>Cliente</th>
        <th>Pedido</th>
        <th>Pago</th>
        <th>Unidad vehicular</th>
        <th>Entrega</th>
        <th>Estado</th>
      </tr>
    </thead>
    <tbody>
    <?php while ($row = $res->fetch_assoc()): ?>
      <?php
        // Texto del pedido
        $cantidad_txt = $row['cantidad'] . ' ' . $row['unidad'];
        if ($row['unidad'] === 'Kg' && $row['tipo_servicio'] === 'Cilindro' && $row['capacidad_kg']) {
            $cantidad_txt = $row['cantidad'] . ' cilindro(s) de ' . $row['capacidad_kg'] . ' kg';
        }

        // Datos de la unidad
        $tiene_unidad = !empty($row['unidad_real_id']);

        $texto_activa = ($row['activa'] ?? null) == 1 ? 'Activa' : 'Inactiva';
      ?>
      <tr>
        <td data-label="Folio">#<?php echo $row['id']; ?></td>
        <td data-label="Fecha"><?php echo $row['fecha_pedido']; ?></td>

        <td data-label="Cliente">
          <span class="resaltado">
            (<?php echo $row['cliente_id']; ?>) <?php echo htmlspecialchars($row['nombre']); ?>
          </span><br>
          Tel: <?php echo htmlspecialchars($row['telefono']); ?>
        </td>

        <td data-label="Pedido">
          <div><?php echo htmlspecialchars($cantidad_txt); ?></div>
          <div class="chip-servicio"><?php echo htmlspecialchars($row['tipo_servicio']); ?></div>
        </td>

        <td data-label="Pago">
          <span class="chip-pago"><?php echo htmlspecialchars($row['forma_pago']); ?></span>
        </td>

        <!-- 🔹 Unidad vehicular con todos los datos -->
        <td data-label="Unidad vehicular">
          <?php if ($tiene_unidad): ?>
            <strong>
              #<?php echo (int)$row['unidad_real_id']; ?>
              <?php if (!empty($row['numero_unidad'])): ?>
                - <?php echo htmlspecialchars($row['numero_unidad']); ?>
              <?php endif; ?>
            </strong><br>

            <?php if (!empty($row['tipo_unidad'])): ?>
              <span class="small">Tipo: <?php echo htmlspecialchars($row['tipo_unidad']); ?></span><br>
            <?php endif; ?>

            <?php if (!empty($row['ruta'])): ?>
              <span class="small">Ruta: <?php echo htmlspecialchars($row['ruta']); ?></span><br>
            <?php endif; ?>

            <?php if (!empty($row['zona'])): ?>
              <span class="small">Zona: <?php echo htmlspecialchars($row['zona']); ?></span><br>
            <?php endif; ?>

            <span class="small">Estado unidad: <?php echo htmlspecialchars($texto_activa); ?></span>
          <?php else: ?>
            <span class="small">Sin unidad asignada</span>
          <?php endif; ?>
        </td>

        <td data-label="Entrega">
          <strong>Dirección:</strong><br>
          <?php echo nl2br(htmlspecialchars($row['direccion_entrega'])); ?><br>
          <strong>Referencia:</strong><br>
          <?php echo nl2br(htmlspecialchars($row['referencia_entrega'])); ?>
        </td>

        <td data-label="Estado">
          <?php echo badge_estado($row['estado']); ?>
          <form method="post" class="estado-form">
            <input type="hidden" name="pedido_id" value="<?php echo $row['id']; ?>">
            <select name="estado">
              <option value="Pendiente"   <?php if($row['estado']==='Pendiente')  echo 'selected'; ?>>Pendiente</option>
              <option value="En proceso"  <?php if($row['estado']==='En proceso') echo 'selected'; ?>>En proceso</option>
              <option value="Entregado"   <?php if($row['estado']==='Entregado')  echo 'selected'; ?>>Entregado</option>
              <option value="Cancelado"   <?php if($row['estado']==='Cancelado')  echo 'selected'; ?>>Cancelado</option>
            </select>
            <button type="submit">Guardar</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>
</body>
</html>
