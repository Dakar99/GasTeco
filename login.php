<?php
require 'config.php';
session_start();

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($usuario === '' || $password === '') {
        $mensaje = "Escribe usuario y contraseña.";
    } else {
        $stmt = $conn->prepare("SELECT id, usuario, password, nombre FROM usuarios WHERE usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();

        if ($row && $row['password'] === $password) {
            $_SESSION['usuario_id'] = $row['id'];
            $_SESSION['usuario']    = $row['usuario'];
            $_SESSION['nombre']     = $row['nombre'];
            header("Location: index.php");
            exit;
        } else {
            $mensaje = "Usuario o contraseña incorrectos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Login - Gas Tecomatlán</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_admin.css">
</head>
<body>
<div class="card login-card">
  <div class="card-header"></div>
  <div class="card-body">
    <h2>Acceso administrador</h2>
    <?php if($mensaje): ?>
      <div class="msg error"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>
    <form method="post">
      <label>Usuario</label>
      <input type="text" name="usuario" required>
      <label>Contraseña</label>
      <input type="password" name="password" required>
      <button type="submit">Entrar</button>
    </form>
  </div>
</div>
</body>
</html>
