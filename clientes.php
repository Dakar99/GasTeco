<?php
require 'auth.php';
require 'config.php';

$busqueda = trim($_GET['q'] ?? '');

$sql = "SELECT id, nombre, telefono, direccion, fecha_registro FROM clientes";
if ($busqueda !== '') {
    $sql .= " WHERE id = ? OR nombre LIKE ?";
}
$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if ($busqueda !== '') {
    $busqueda_id = (int)$busqueda;
    $busqueda_like = "%".$busqueda."%";
    $stmt->bind_param("is", $busqueda_id, $busqueda_like);
}
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Clientes - Gas Tecomatlán</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_admin.css">
</head>
<body>
<header>
  <div>Clientes</div>
  <div>
    <a href="index.php">Panel</a> |
    <a href="logout.php">Salir</a>
  </div>
</header>
<div class="container">
  <div class="top-bar">
    <form method="get">
      <input class="search-input" type="text" name="q" placeholder="No. cliente o nombre"
             value="<?php echo htmlspecialchars($busqueda); ?>">
      <button class="btn" type="submit">Buscar</button>
    </form>
    <a class="btn" href="cliente_form.php">Nuevo cliente</a>
  </div>

  <table>
    <tr>
      <th>No. cliente</th>
      <th>Nombre</th>
      <th>Teléfono</th>
      <th>Dirección</th>
      <th>Registro</th>
      <th>Acciones</th>
    </tr>
    <?php while($row = $res->fetch_assoc()): ?>
      <tr>
        <td><?php echo $row['id']; ?></td>
        <td><?php echo htmlspecialchars($row['nombre']); ?></td>
        <td><?php echo htmlspecialchars($row['telefono']); ?></td>
        <td><?php echo nl2br(htmlspecialchars($row['direccion'])); ?></td>
        <td><?php echo $row['fecha_registro']; ?></td>
        <td>
          <a class="btn" href="cliente_form.php?id=<?php echo $row['id']; ?>">Editar</a>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
</body>
</html>
