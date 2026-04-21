<?php
require 'config.php';
require 'whatsapp.php';

$mensaje = "";
$numero_cliente = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre    = trim($_POST['nombre'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');

    if ($nombre === '') {
        $mensaje = "Por favor escribe tu nombre.";
    } elseif (!preg_match('/^[0-9]{10}$/', $telefono)) {
        $mensaje = "El teléfono debe contener exactamente 10 dígitos.";
    } elseif ($direccion === '') {
        $mensaje = "Por favor escribe tu dirección.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO clientes (nombre, telefono, direccion) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("sss", $nombre, $telefono, $direccion);
    if ($stmt->execute()) {
    $numero_cliente = $stmt->insert_id;
    $mensaje = "¡Registro exitoso!";

    if ($stmt->execute()) {
 $numero_cliente = $stmt->insert_id;

whatsappRegistroCliente($telefono,$nombre,$numero_cliente);
}

        $stmt->close();
    }
}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registro de cliente - Gas Tecomatlán</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_public.css">
</head>
<body>
<div class="card">
  <div class="card-header"></div>
  <div class="card-body">
    <h2>Registro de cliente</h2>
    <p>Llena tus datos para obtener tu número de cliente y hacer tus pedidos más fácil.</p>

    <?php if($mensaje): ?>
      <div class="msg <?php echo $numero_cliente ? 'ok' : 'error'; ?>">
        <?php echo htmlspecialchars($mensaje); ?>
      </div>
    <?php endif; ?>

    <?php if($numero_cliente): ?>
      <p>Tu número de cliente es:</p>
      <p class="numero"><?php echo $numero_cliente; ?></p>
      <p>Guárdalo y escríbelo en tu tarjeta en el recuadro de <strong>"Número de cliente"</strong>.</p>
      <a class="btn-pedido" href="pedido.php?cliente=<?php echo $numero_cliente; ?>">
        Hacer mi primer pedido ahora
      </a>
    <?php else: ?>

      <!-- 🔴 Alerta interna para "rellena los campos" -->
      <div id="alertaCampos" style="display:none;"></div>

      <form method="post" id="formRegistro">

        <label for="nombre">Nombre completo</label>
        <input type="text" name="nombre" id="nombre" required>
      

        <label for="telefono">Teléfono</label>
        <input 
           type="tel" 
           name="telefono" 
           id="telefono"
           maxlength="10" minlength="10" 
           pattern="[0-9]{10}" 
           required 
           oninput="this.value = this.value.replace(/[^0-9]/g, '');"
           placeholder="Ej: 9531234567">

        <label for="direccion">Dirección</label>
        <textarea name="direccion" id="direccion" rows="3" required></textarea>
       

        <!-- 👇 YA NO INICIA DESHABILITADO -->
        <button type="submit" id="btnRegistrar">Registrarme</button>

      </form>
    <?php endif; ?>
  </div>
  <div class="card-footer">
    Somos GAS L.P · Seguro y confiable para tu hogar o negocio.
  </div>
</div>

<!-- Validación JS -->
<script>
const form       = document.getElementById('formRegistro');
const nombre     = document.getElementById('nombre');
const telefono   = document.getElementById('telefono');
const direccion  = document.getElementById('direccion');
const btn        = document.getElementById('btnRegistrar');
const alertaBox  = document.getElementById('alertaCampos');

const errorNombre    = document.getElementById('errorNombre');
const errorTel       = document.getElementById('errorTel');
const errorDireccion = document.getElementById('errorDireccion');

function marcarCampo(campo, esValido, errorEl, mostrarError) {
    if (esValido) {
        campo.classList.add('is-valid');
        campo.classList.remove('is-invalid');
        if (errorEl) errorEl.style.display = 'none';
    } else {
        campo.classList.add('is-invalid');
        campo.classList.remove('is-valid');
        if (errorEl) {
            errorEl.style.display = mostrarError ? 'block' : 'none';
        }
    }
}

function validarFormulario() {
    const nomVal = nombre.value.trim().length > 0;
    marcarCampo(nombre, nomVal, errorNombre, true);

    const telVal = telefono.value.length === 10;
    marcarCampo(telefono, telVal, errorTel, telefono.value.length > 0);

    const dirVal = direccion.value.trim().length > 0;
    marcarCampo(direccion, dirVal, errorDireccion, true);
}

if (nombre && telefono && direccion && btn && form) {
    nombre.addEventListener('input', validarFormulario);
    direccion.addEventListener('input', validarFormulario);

    telefono.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9]/g, '');
        validarFormulario();
    });

    // 🔴 Validación al enviar
    form.addEventListener('submit', function (e) {

        // Si el formulario NO es válido según HTML5...
        if (!form.checkValidity()) {
            e.preventDefault(); // evitar envío

            // Mostrar alerta general
            if (alertaBox) {
                alertaBox.innerHTML = `
                    <div class="alerta-error">
                        ⚠️ Por favor, rellena todos los campos correctamente antes de continuar.
                    </div>
                `;
                alertaBox.style.display = "block";
            }

            // Pinta bordes y mensajes debajo
            validarFormulario();

            // Forzar al navegador a mostrar sus mensajes nativos ("Rellena este campo")
            form.reportValidity();

            // Desvanecer alerta después de 3 segundos
            setTimeout(() => {
                if (!alertaBox) return;
                alertaBox.style.transition = "opacity 0.6s ease";
                alertaBox.style.opacity = "0";
                setTimeout(() => {
                    alertaBox.style.display = "none";
                    alertaBox.style.opacity = "1";
                    alertaBox.innerHTML = "";
                }, 600);
            }, 3000);

            return false;
        }

        // Si todo es válido, se envía normalmente
    });
}
</script>

</body>
</html>
