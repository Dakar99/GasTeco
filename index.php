<?php
require 'auth.php';
require 'config.php';

// Obtener precios actuales
$res = $conn->query("SELECT * FROM configuracion LIMIT 1");
$config = $res->fetch_assoc();

// Guardar cambios
if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $precio_litro = $_POST['precio_litro'];
  $precio_kg = $_POST['precio_kg'];

  $stmt = $conn->prepare("UPDATE configuracion SET precio_litro=?, precio_kg=? WHERE id=1");
  $stmt->bind_param("dd", $precio_litro, $precio_kg);
  $stmt->execute();

  $mensaje = "✅ Precios actualizados correctamente";

  // refrescar valores
  $config['precio_litro'] = $precio_litro;
  $config['precio_kg'] = $precio_kg;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Panel - Gas Tecomatlán</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_admin.css">
</head>
<body>
<header>
  <h1>Gas Tecomatlán - Panel</h1>
  <div class="user">
    <?php echo htmlspecialchars($_SESSION['nombre'] ?? ''); ?> |
    <a href="logout.php">Salir</a>
  </div>
</header>

<div class="container">
  <div class="card">
    <div class="card-body">
      <h2>Opciones</h2>

      <!-- Clientes -->
      <a class="btn" href="clientes.php">Clientes (alta / listado)</a>

      <!-- Panel general de pedidos -->
      <a class="btn secondary" href="admin_pedidos.php">Pedidos (panel)</a>

        <a class="btn secondary" href="unidades.php">Unidades (panel)</a>

        <a Class="btn secondary" href="choferes.php">Choferes (panel)</a>

      <!-- Reportes -->
      <a class="btn secondary" href="reportes_pedidos.php">Reportes de pedidos</a>

      <hr style="margin:20px 0;">

<h3>⚙️ Configuración de precios</h3>

<?php if (!empty($mensaje)): ?>
  <p style="color:green;"><?php echo $mensaje; ?></p>
<?php endif; ?>

<form method="post" class="form-precios">

  <label>Precio por litro ($)</label>
  <input type="number" step="0.01" name="precio_litro"
    value="<?php echo $config['precio_litro']; ?>" required>

  <label>Precio por kg ($)</label>
  <input type="number" step="0.01" name="precio_kg"
    value="<?php echo $config['precio_kg']; ?>" required>

  <button type="submit" class="btn">Guardar precios</button>

</form>


      <p style="margin-top:15px;font-size:0.9rem;">
        Páginas públicas:
        <br>• <strong>registro_cliente.php</strong> (para QR de registro)
        <br>• <strong>pedido.php</strong> (para pedidos con número de cliente)
      </p>

    </div>
  </div>
</div>
</body>
</html>
