<?php
require 'auth.php';
require 'config.php';

// ---------------- ACCIONES ----------------
$accion = $_GET['accion'] ?? 'listar';
$mensaje = $_GET['msg'] ?? '';
$tipoMsg = $_GET['tipo'] ?? 'success';

// Crear carpeta uploads si no existe
if (!is_dir("uploads")) {
    mkdir("uploads", 0777, true);
}

// ---------------- GUARDAR ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar') {

    $nombre = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $licencia = trim($_POST['licencia'] ?? '');

    $foto = null;

    if (!empty($_FILES['foto']['name'])) {
        $nombreArchivo = time() . "_" . $_FILES['foto']['name'];
        move_uploaded_file($_FILES['foto']['tmp_name'], "uploads/" . $nombreArchivo);
        $foto = $nombreArchivo;
    }

    if ($nombre === '' || $telefono === '' || $licencia === '') {
        header("Location: choferes.php?accion=nuevo&msg=Faltan campos&tipo=danger");
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO choferes (nombre, telefono, licencia, foto) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nombre, $telefono, $licencia, $foto);
    $stmt->execute();
    $stmt->close();

    header("Location: choferes.php?msg=Chofer agregado correctamente&tipo=success");
    exit;
}

// ---------------- LISTADO ----------------
$choferes = $conn->query("SELECT * FROM choferes ORDER BY nombre");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de choferes - Gas Tecomatlán</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="css/unidades.css">
</head>

<body>

<div class="top-bar">
    <div class="title">
        Panel de choferes<br>
        <span style="font-size:0.8rem;font-weight:normal;">
            Gas Tecomatlán · Control de choferes
        </span>
    </div>
    <div class="links">
        <a href="index.php">Panel</a> |
        <a href="logout.php">Salir</a>
    </div>
</div>

<div class="panel-wrapper">

    <div class="panel-subtitle">
        Gestión de choferes: alta, edición y baja.
    </div>

    <div class="panel-box">

        <!-- MENSAJE -->
        <?php if ($mensaje): ?>
            <div class="alert-panel <?= $tipoMsg === 'danger' ? 'alert-danger' : 'alert-success'; ?>">
                <?= htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- BOTÓN -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <div></div>

            <?php if ($accion === 'listar'): ?>
                <a href="choferes.php?accion=nuevo" class="btn-mini btn-agregar">
                    + Agregar chofer
                </a>
            <?php else: ?>
                <a href="choferes.php" class="btn-mini btn-secundario">
                    Ver listado
                </a>
            <?php endif; ?>
        </div>

        <!-- FORMULARIO -->
        <?php if ($accion === 'nuevo'): ?>
            <div class="form-panel">
                <h4 style="margin-top:0;margin-bottom:8px;">Agregar nuevo chofer</h4>

                <form method="post" action="choferes.php?accion=guardar" enctype="multipart/form-data">

                    <div class="form-row">
                        <label>Nombre</label>
                        <input type="text" name="nombre" required>
                    </div>

                    <div class="form-row">
                        <label>Teléfono</label>
                        <input type="text" name="telefono" required>
                    </div>

                    <div class="form-row">
                        <label>Licencia</label>
                        <input type="text" name="licencia" required>
                    </div>

                    <div class="form-row">
                        <label>Foto</label>
                        <input type="file" name="foto">
                    </div>

                    <div style="margin-top:10px;">
                        <button type="submit" class="btn-mini btn-agregar">
                            Guardar chofer
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- TABLA -->
        <?php if ($accion === 'listar'): ?>
        <table class="tabla-panel">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Foto</th>
                    <th>Nombre</th>
                    <th>Teléfono</th>
                    <th>Licencia</th>
                    <th style="width:150px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                while ($c = $choferes->fetch_assoc()):
                ?>
                <tr>
                    <td>#<?= $i++ ?></td>

                    <td>
                        <?php if ($c['foto']): ?>
                            <img src="uploads/<?= $c['foto'] ?>" width="40" style="border-radius:50%;">
                        <?php else: ?>
                            Sin foto
                        <?php endif; ?>
                    </td>

                    <td><?= htmlspecialchars($c['nombre']) ?></td>
                    <td><?= htmlspecialchars($c['telefono']) ?></td>
                    <td><?= htmlspecialchars($c['licencia']) ?></td>

                    <td>
                        <a href="choferes.php?accion=editar&id=<?= $c['id'] ?>"
                           class="btn-mini btn-primario">Editar</a>

                        <a href="choferes.php?accion=eliminar&id=<?= $c['id'] ?>"
                           class="btn-mini btn-peligro"
                           onclick="return confirm('¿Eliminar chofer?');">
                           Eliminar
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>

    </div>
</div>

</body>
</html>