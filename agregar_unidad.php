<?php
require 'config.php';

$choferes = $conn->query("SELECT id, nombre FROM choferes");

if($_POST){
$num = $_POST['num'];
$tipo = $_POST['tipo'];
$chofer_id = $_POST['chofer_id'];

$stmt = $conn->prepare("INSERT INTO unidades_vehiculares (num_unidad, tipo_unidad, chofer_id) VALUES (?, ?, ?)");
$stmt->bind_param("ssi", $num, $tipo, $chofer_id);
$stmt->execute();

header("Location: unidades.php");
}
?>

<form method="POST">
<input name="num" placeholder="Unidad">
<input name="tipo" placeholder="Tipo">

<select name="chofer_id">
<option value="">Seleccionar chofer</option>
<?php while($c=$choferes->fetch_assoc()): ?>
<option value="<?= $c['id'] ?>"><?= $c['nombre'] ?></option>
<?php endwhile; ?>
</select>

<button>Guardar</button>
</form>