<?php
require 'auth.php';
require 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$nombre = $telefono = $direccion = "";
$mensaje = "";

if ($id) {
    $stmt = $conn->prepare("SELECT id, nombre, telefono, direccion FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $nombre    = $row['nombre'];
        $telefono  = $row['telefono'];
        $direccion = $row['direccion'];
    }
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id        = (int)($_POST['id'] ?? 0);
    $nombre    = trim($_POST['nombre'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');

    if ($nombre === '') {
        $mensaje = "El nombre es obligatorio.";
    } else {
        if ($id) {
            $stmt = $conn->prepare("UPDATE clientes SET nombre=?, telefono=?, direccion=? WHERE id=?");
            $stmt->bind_param("sssi", $nombre, $telefono, $direccion, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO clientes (nombre, telefono, direccion) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $nombre, $telefono, $direccion);
        }
        if ($stmt->execute()) {
            header("Location: clientes.php");
            exit;
        } else {
            $mensaje = "Error al guardar: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?php echo $id ? 'Editar' : 'Nuevo'; ?> cliente</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_admin.css">
</head>
<body>
<header>
  <div><?php echo $id ? 'Editar cliente' : 'Nuevo cliente'; ?></div>
  <div>
    <a href="clientes.php">Volver</a>
  </div>
</header>
<div class="container">
  <div class="card">
    <div class="card-body">
      <?php if($mensaje): ?><div class="msg error"><?php echo htmlspecialchars($mensaje); ?></div><?php endif; ?>

      <form method="post">
        <input type="hidden" name="id" value="<?php echo $id; ?>">

        <label>Nombre</label>
        <input type="text" name="nombre" required
               value="<?php echo htmlspecialchars($nombre); ?>">

        <label>Teléfono</label>
        <input type="text" name="telefono"
               value="<?php echo htmlspecialchars($telefono); ?>">

        <label>Dirección</label>
        <textarea name="direccion" rows="3"><?php echo htmlspecialchars($direccion); ?></textarea>

        <button type="submit">Guardar</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
