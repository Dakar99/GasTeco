<?php
require 'auth.php';
require 'config.php';

// Inicializar variables para evitar warnings
$accion = $_GET['accion'] ?? 'listar'; // listar | nueva | editar | actualizar | guardar | eliminar
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$mensaje = $_GET['msg'] ?? '';
$tipoMsg = $_GET['tipo'] ?? 'success'; // success | danger

// --------- UTILIDAD ----------
function limpiar($texto)
{
    return trim($texto ?? ''); // solo recorta espacios, no convierte a número
}

// --------- MANEJO POST (guardar / actualizar) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $numero_unidad = limpiar($_POST['numero_unidad'] ?? '');
    $tipo_unidad = $_POST['tipo_unidad'] ?? '';
    $tipo_servicio = $_POST['tipo_servicio'] ?? '';
    $ruta = limpiar($_POST['ruta'] ?? '');
    $zona = limpiar($_POST['zona'] ?? '');
    $activa = isset($_POST['activa']) ? 1 : 0;
    $chofer_id = $_POST['chofer_id'] ?? null;

    // Validación de campos obligatorios
    if ($numero_unidad === '' || $tipo_unidad === '' || $tipo_servicio === '' || $ruta === '' || $zona === '') {
        $msg = "Por favor completa todos los campos obligatorios.";
        if ($accion === 'guardar') {
            header("Location: unidades.php?accion=nueva&msg=" . urlencode($msg) . "&tipo=danger");
        } elseif ($accion === 'actualizar' && $id > 0) {
            header("Location: unidades.php?accion=editar&id={$id}&msg=" . urlencode($msg) . "&tipo=danger");
        }
        exit;
    }

    // --- Guardar nueva unidad ---
    if ($accion === 'guardar') {
        $stmt = $conn->prepare(
            "INSERT INTO unidades_vehiculares
(numero_unidad, tipo_unidad, tipo_servicio, ruta, zona, activa, chofer_id)
VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssii", $numero_unidad, $tipo_unidad, $tipo_servicio, $ruta, $zona, $activa, $chofer_id);

        if ($stmt->execute()) {
            $msg = "Unidad agregada correctamente.";
            header("Location: unidades.php?msg=" . urlencode($msg) . "&tipo=success");
        } else {
            $msg = "Error al guardar: " . $conn->error;
            header("Location: unidades.php?accion=nueva&msg=" . urlencode($msg) . "&tipo=danger");
        }
        $stmt->close();
        exit;
    }

    // --- Actualizar unidad existente ---
    if ($accion === 'actualizar' && $id > 0) {
        $stmt = $conn->prepare(
            "UPDATE unidades_vehiculares
             SET numero_unidad = ?, tipo_unidad = ?, tipo_servicio = ?, ruta = ?, zona = ?, activa = ?, chofer_id = ?
             WHERE id = ?"
        );
       $stmt->bind_param("ssssssii", $numero_unidad, $tipo_unidad, $tipo_servicio, $ruta, $zona, $activa, $chofer_id, $id);

        if ($stmt->execute()) {
            $msg = "Unidad actualizada correctamente.";
            header("Location: unidades.php?msg=" . urlencode($msg) . "&tipo=success");
        } else {
            $msg = "Error al actualizar: " . $conn->error;
            header("Location: unidades.php?accion=editar&id={$id}&msg=" . urlencode($msg) . "&tipo=danger");
        }
        $stmt->close();
        exit;
    }
}


// --------- ELIMINAR ----------
if ($accion === 'eliminar' && $id > 0) {
    $stmt = $conn->prepare("DELETE FROM unidades_vehiculares WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    $msg = "Unidad eliminada.";
    header("Location: unidades.php?msg=" . urlencode($msg) . "&tipo=success");
    exit;
}

// --------- DATOS PARA EDITAR ----------
$unidadEditar = null;
if ($accion === 'editar' && $id > 0) {
    $stmt = $conn->prepare(
        "SELECT id, numero_unidad, tipo_unidad, tipo_servicio, ruta, zona, activa, chofer_id
FROM unidades_vehiculares
WHERE id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $unidadEditar = $res->fetch_assoc();
    $stmt->close();

    if (!$unidadEditar) {
        header("Location: unidades.php?msg=" . urlencode("Unidad no encontrada.") . "&tipo=danger");
        exit;
    }
}

// --------- LISTADO ---------
$sqlListado = "
SELECT u.*, c.nombre AS chofer_nombre
FROM unidades_vehiculares u
LEFT JOIN choferes c ON u.chofer_id = c.id
ORDER BY u.tipo_unidad, u.numero_unidad
";
$resultListado = $conn->query($sqlListado);

$choferes = $conn->query("SELECT id, nombre FROM choferes");
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Panel de unidades - Gas Tecomatlán</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/unidades.css">

</head>

<body>

    <!-- Barra superior tipo Panel de pedidos -->
    <div class="top-bar">
        <div class="title">
            Panel de unidades<br>
            <span style="font-size:0.8rem;font-weight:normal;">
                Gas Tecomatlán · Control de unidades vehiculares
            </span>
        </div>
        <div class="links">
            <a href="index.php">Panel</a> |
            <a href="logout.php">Salir</a>
        </div>
    </div>

    <div class="panel-wrapper">
        <div class="panel-subtitle">
            Gestión de unidades: alta, edición y baja de pipas y cilindreras.
        </div>

        <div class="panel-box">

            <?php if ($mensaje): ?>
                <div class="alert-panel <?php echo $tipoMsg === 'danger' ? 'alert-danger' : 'alert-success'; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <!-- Barra de acciones -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <div></div>
                <?php if ($accion === 'listar'): ?>
                    <a href="unidades.php?accion=nueva" class="btn-mini btn-agregar">+ Agregar unidad</a>
                <?php else: ?>
                    <a href="unidades.php" class="btn-mini btn-secundario">Ver listado</a>
                <?php endif; ?>
            </div>

            <!-- LISTADO -->
            <?php if ($accion === 'listar'): ?>
                <table class="tabla-panel">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Núm. unidad</th>
                            <th>Tipo unidad</th>
                            <th>Servicio</th>
                            <th>Ruta</th>
                            <th>Zona</th>
                            <th>Chofer</th> <!-- NUEVO -->
                            <th>Estatus</th>
                            <th style="width:150px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        if ($resultListado && $resultListado->num_rows > 0):
                            while ($row = $resultListado->fetch_assoc()):
                                $estatus = $row['activa'] ? 'Activa' : 'Inactiva';
                                $badgeClass = $row['activa'] ? 'badge-activa' : 'badge-inactiva';
                                ?>
                                <tr>
                                    <td>#<?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($row['numero_unidad']); ?></td>
                                    <td><?php echo htmlspecialchars($row['tipo_unidad']); ?></td>
                                    <td><?php echo htmlspecialchars($row['tipo_servicio']); ?></td>
                                    <td><?php echo htmlspecialchars($row['ruta']); ?></td>
                                    <td><?php echo htmlspecialchars($row['zona']); ?></td>
                                    <td><?php echo htmlspecialchars($row['chofer_nombre'] ?? 'Sin asignar'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo $estatus; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="unidades.php?accion=editar&id=<?php echo $row['id']; ?>"
                                            class="btn-mini btn-primario">Editar</a>
                                        <a href="unidades.php?accion=eliminar&id=<?php echo $row['id']; ?>"
                                            class="btn-mini btn-peligro"
                                            onclick="return confirm('¿Seguro que deseas eliminar esta unidad?');">
                                            Eliminar
                                        </a>
                                    </td>
                                </tr>
                                <?php
                            endwhile;
                        else: ?>
                            <tr>
                                <td colspan="8">No hay unidades registradas.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- FORMULARIO: NUEVA UNIDAD -->
            <?php if ($accion === 'nueva'): ?>
                <div class="form-panel">
                    <h4 style="margin-top:0;margin-bottom:8px;">Agregar nueva unidad</h4>

                    <form method="post" action="unidades.php?accion=guardar">
                        <div class="form-row">
                            <label for="numero_unidad">Número de unidad</label>
                            <input type="text" name="numero_unidad" id="numero_unidad" placeholder="Ej: U-01, P-02"
                                required>
                        </div>

                        <div class="form-row">
                            <label for="tipo_unidad">Tipo de unidad</label>
                            <select name="tipo_unidad" id="tipo_unidad" required>
                                <option value="">-- Selecciona --</option>
                                <option value="Cilindrera">Cilindrera</option>
                                <option value="Pipa">Pipa</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <label for="tipo_servicio">Tipo de servicio</label>
                            <select name="tipo_servicio" id="tipo_servicio" required>
                                <option value="">-- Selecciona --</option>
                                <option value="Cilindro">Cilindro</option>
                                <option value="Estacionario">Estacionario</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <label for="ruta">Ruta</label>
                            <input type="text" name="ruta" id="ruta" placeholder="Ej: Ruta Centro" required>
                        </div>

                        <div class="form-row">
                            <label for="zona">Zona</label>
                            <input type="text" name="zona" id="zona" placeholder="Ej: Zona Tecomatlán" required>
                        </div>

                        <div class="form-row">
                            <label for="chofer_id">Chofer</label>
                            <select name="chofer_id" id="chofer_id">
                                <option value="">-- Seleccionar chofer --</option>
                                <?php while ($c = $choferes->fetch_assoc()): ?>
                                    <option value="<?= $c['id'] ?>">
                                        <?= $c['nombre'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-check">
                            <label>
                                <input type="checkbox" name="activa" checked> Unidad activa
                            </label>
                        </div>

                        <div style="margin-top:10px;">
                            <button type="submit" class="btn-mini btn-agregar">Guardar unidad</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- FORMULARIO: EDITAR UNIDAD -->
            <?php if ($accion === 'editar' && $unidadEditar): ?>
                <div class="form-panel">
                    <h4 style="margin-top:0;margin-bottom:8px;">Editar unidad</h4>

                    <form method="post" action="unidades.php?accion=actualizar&id=<?php echo $unidadEditar['id']; ?>">

                        <div class="form-row">
                            <label for="numero_unidad">Número de unidad</label>
                            <input type="text" name="numero_unidad" id="numero_unidad"
                                value="<?php echo htmlspecialchars($unidadEditar['numero_unidad']); ?>" required>
                        </div>

                        <div class="form-row">
                            <label for="tipo_unidad">Tipo de unidad</label>
                            <select name="tipo_unidad" id="tipo_unidad" required>
                                <option value="">-- Selecciona --</option>
                                <option value="Cilindrera" <?php echo ($unidadEditar['tipo_unidad'] === 'Cilindrera') ? 'selected' : ''; ?>>Cilindrera</option>
                                <option value="Pipa" <?php echo ($unidadEditar['tipo_unidad'] === 'Pipa') ? 'selected' : ''; ?>>Pipa</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <label for="tipo_servicio">Tipo de servicio</label>
                            <select name="tipo_servicio" id="tipo_servicio" required>
                                <option value="">-- Selecciona --</option>
                                <option value="Cilindro" <?php echo ($unidadEditar['tipo_servicio'] === 'Cilindro') ? 'selected' : ''; ?>>Cilindro</option>
                                <option value="Estacionario" <?php echo ($unidadEditar['tipo_servicio'] === 'Estacionario') ? 'selected' : ''; ?>>Estacionario</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <label for="ruta">Ruta</label>
                            <input type="text" name="ruta" id="ruta"
                                value="<?php echo htmlspecialchars($unidadEditar['ruta']); ?>" required>
                        </div>

                        <div class="form-row">
                            <label for="zona">Zona</label>
                            <input type="text" name="zona" id="zona"
                                value="<?php echo htmlspecialchars($unidadEditar['zona']); ?>" required>
                        </div>

                        <div class="form-row">
                            <label for="chofer_id">Chofer</label>
                            <select name="chofer_id" id="chofer_id">
                                <option value="">-- Seleccionar chofer --</option>
                                <?php
                                $choferes = $conn->query("SELECT id, nombre FROM choferes");
                                while ($c = $choferes->fetch_assoc()):
                                    ?>
                                    <option value="<?= $c['id'] ?>" <?= ($unidadEditar['chofer_id'] == $c['id']) ? 'selected' : '' ?>>
                                        <?= $c['nombre'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-check">
                            <label>
                                <input type="checkbox" name="activa" <?php echo ($unidadEditar['activa'] ? 'checked' : ''); ?>>
                                Unidad activa
                            </label>
                        </div>

                        <div style="margin-top:10px;">
                            <button type="submit" class="btn-mini btn-primario">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        </div>
    </div>

</body>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const alertBox = document.querySelector(".alert-panel");
        if (alertBox) {
            setTimeout(() => {
                alertBox.style.transition = "opacity 0.8s ease";
                alertBox.style.opacity = "0";

                setTimeout(() => {
                    alertBox.remove();
                }, 800);
            }, 2500); // El mensaje dura 2.5 segundos visible
        }
    });
</script>

</html>