<?php
require 'config.php';
require 'whatsapp.php';

// ========================
// Inicialización de variables
// ========================
$mensaje = "";        // Mensajes de error o confirmación
$folio = null;      // ID del pedido generado
$cliente = null;      // Datos del cliente
$wa_url_empresa = "";        // Link WhatsApp empresa
$wa_url_cliente = "";        // Link WhatsApp cliente
$numero_cliente = 0;         // Número de cliente por defecto
$tipo_servicio = "";        // Cilindro o Estacionario
$capacidad_kg = "";        // Capacidad del cilindro
$forma_pago = "";        // Forma de pago
$cantidad_estacionario_post = ""; // Cantidad estacionario
$unidad_estacionario_post = "Litros"; // Unidad por defecto
$direccion_entrega_post = "";       // Dirección
$referencia_entrega_post = "";       // Referencia
$ruta_post = "";       // Ruta seleccionada
$monto_total = 0;


$res = $conn->query("SELECT * FROM configuracion LIMIT 1");
$config = $res->fetch_assoc();

$precio_litro = $config['precio_litro'];
$precio_kg = $config['precio_kg'];

/* ===========================================================
   CARGAR RUTAS Y UNIDADES DESDE unidades_vehiculares
   =========================================================== */
$rutas = [];
$unidadesPorRuta = []; // clave: "ruta|tipo_servicio" => ['id'=>.., 'texto'=>..]

$sqlRutas = "SELECT id, ruta, tipo_unidad, tipo_servicio, numero_unidad
             FROM unidades_vehiculares
             WHERE activa = 1
             ORDER BY ruta, tipo_unidad";

$resRutas = $conn->query($sqlRutas);

if ($resRutas) {
  while ($row = $resRutas->fetch_assoc()) {
    if (!in_array($row['ruta'], $rutas, true)) {
      $rutas[] = $row['ruta'];
    }

    // Clave ruta + tipo de servicio (Cilindro / Estacionario)
    $clave = $row['ruta'] . '|' . $row['tipo_servicio'];

    // Texto legible de la unidad -> "Pipa 407", "Cilindrera 424"
    $textoUnidad = $row['tipo_unidad'] . " " . $row['numero_unidad'];

    $unidadesPorRuta[$clave] = [
      'id' => (int) $row['id'],
      'texto' => $textoUnidad
    ];
  }
}

// Valores por defecto para repoblar el formulario
$numero_cliente = isset($_GET['cliente']) ? (int) $_GET['cliente'] : 0;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $numero_cliente = (int) ($_POST['numero_cliente'] ?? $numero_cliente);
}
$tipo_servicio = $_POST['tipo_servicio'] ?? '';
$capacidad_kg = $_POST['capacidad_kg'] ?? '';
$forma_pago = $_POST['forma_pago'] ?? '';
$cantidad_estacionario_post = $_POST['cantidad_estacionario'] ?? '';
$unidad_estacionario_post = $_POST['unidad_estacionario'] ?? 'Litros';
$direccion_entrega_post = $_POST['direccion_entrega'] ?? '';
$referencia_entrega_post = $_POST['referencia_entrega'] ?? '';
$ruta_post = $_POST['ruta'] ?? '';
$cantidad_cilindros_post = $_POST['cantidad_cilindros'] ?? '';


if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $direccion_entrega = trim($direccion_entrega_post);
  $referencia_entrega = trim($referencia_entrega_post);
  $estado = 'Pendiente';

  // Determinar cantidad y unidad según el tipo de servicio
  $cantidad = 0;
  $unidad = '';

  if ($tipo_servicio === 'Cilindro') {

    $cantidad_cil = (int) ($cantidad_cilindros_post ?: 0);

    if ($cantidad_cil <= 0) {
      $mensaje = "Indica cuántos cilindros necesitas.";
    }

    $cantidad = $cantidad_cil;
    $unidad = 'Cilindros';

  } elseif ($tipo_servicio === 'Estacionario') {
    // Para estacionario, cantidad en litros o pesos (sin formato gracias al JS)
    $cantidad_est = (float) ($cantidad_estacionario_post ?: 0);
    $unidad_est = $unidad_estacionario_post;
    $cantidad = $cantidad_est;
    $unidad = $unidad_est;
  }

  // VALIDACIONES
  if ($tipo_servicio !== 'Cilindro' && $tipo_servicio !== 'Estacionario') {
    $mensaje = "Selecciona el tipo de servicio (gas en cilindro o gas estacionario).";
  } elseif ($tipo_servicio === 'Cilindro') {
    if (!in_array($capacidad_kg, ['20', '30', '45'], true)) {
      $mensaje = "Selecciona la capacidad del cilindro (20, 30 o 45 kg).";
    }
  } elseif ($tipo_servicio === 'Estacionario') {

    $cantidad_est = (float) ($cantidad_estacionario_post ?: 0);
    $unidad_est = $unidad_estacionario_post;

    $cantidad = $cantidad_est;
    $unidad = $unidad_est;

    if ($unidad_est == "Litros") {
      $monto_total = $cantidad_est * $precio_litro;
    }
  }

  // Validar ruta
  if ($mensaje === '' && trim($ruta_post) === '') {
    $mensaje = "Selecciona la ruta por donde pasa la unidad.";
  }

  if ($mensaje === '') {
    if ($direccion_entrega === '') {
      $mensaje = "Escribe la dirección donde se entregará el pedido.";
    } elseif ($referencia_entrega === '') {
      $mensaje = "Escribe una referencia del domicilio para facilitar la entrega.";
    }
  }

  if ($mensaje === '') {
    // Buscar cliente
    $stmt = $conn->prepare("SELECT id, nombre, telefono, direccion FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $numero_cliente);
    $stmt->execute();
    $res = $stmt->get_result();
    $cliente = $res->fetch_assoc();
    $stmt->close();

    if (!$cliente) {
      $mensaje = "❌ No encontramos ese número de cliente.";
    } else {
      // Si no es cilindro, no guardamos capacidad
      if ($tipo_servicio === 'Cilindro') {

        $cantidad_cil = (int) ($cantidad_cilindros_post ?: 0);

        if ($cantidad_cil <= 0) {
          $mensaje = "Indica cuántos cilindros necesitas.";
        }

        $cantidad = $cantidad_cil;
        $unidad = 'Cilindros';

        // calcular monto
        $monto_total = $cantidad_cil * $capacidad_kg * $precio_kg;
      }

      // 🔹 Buscar unidad vehicular segun RUTA + TIPO DE SERVICIO
      $unidad_vehicular_text = "";
      $unidad_id_asignada = null;

      $claveRutaServicio = $ruta_post . '|' . $tipo_servicio;

      if (isset($unidadesPorRuta[$claveRutaServicio])) {
        $unidad_id_asignada = $unidadesPorRuta[$claveRutaServicio]['id'];
        $unidad_vehicular_text = $unidadesPorRuta[$claveRutaServicio]['texto'];
      } else {
        // Si no hay registros, usar texto genérico
        if ($tipo_servicio === 'Cilindro') {
          $unidad_vehicular_text = "Unidad vehicular: Camioneta repartidora de cilindros.";
        } else {
          $unidad_vehicular_text = "Unidad vehicular: Pipa de gas estacionario.";
        }
        // unidad_id_asignada se queda null
      }

      // Insertar pedido con unidad_id también
      $cliente_id = $cliente['id'];

      $stmt = $conn->prepare("INSERT INTO pedidos
(cliente_id, unidad_id, tipo_servicio, capacidad_kg, unidad, forma_pago, estado, direccion_entrega, referencia_entrega, monto_total)
VALUES (?,?,?,?,?,?,?,?,?,?)");

      $stmt->bind_param(
        "iisssssssd",
        $cliente_id,
        $unidad_id_asignada,
        $tipo_servicio,
        $capacidad_kg,
        $unidad,
        $forma_pago,
        $estado,
        $direccion_entrega,
        $referencia_entrega,
        $monto_total
      );

      if ($stmt->execute()) {
        $folio = $stmt->insert_id; // 👈 ESTA ES LA LÍNEA CLAVE

        $mensaje = "✅ Tu pedido ha sido registrado correctamente.";

        // Tiempo estimado genérico
        $tiempo_estimado = "entre 30 y 60 minutos (aprox.)";

        /* ──────────────────────────────────────────────
         * TEXTO WHATSAPP PARA LA EMPRESA
         * ────────────────────────────────────────────── */
        $telefono = $cliente['telefono'];
        $nombre = $cliente['nombre'];
        $direccion = $direccion_entrega;

        $producto = $tipo_servicio == "Cilindro"
          ? "{$cantidad} cilindro(s) de {$capacidad_kg}kg"
          : "Gas estacionario";


        whatsappPedidoCliente($telefono, $nombre, $folio, $producto, $cantidad, $monto_total);

        whatsappPedidoEmpresa(
          "2751059277",
          $nombre,
          $telefono,
          $folio,
          $producto,
          $cantidad,
          $direccion,
          $monto_total
        );


      }
    }
  }
}

// Si viene número de cliente por GET y aún no hay $cliente cargado
if ($numero_cliente && !$cliente) {
  $stmt = $conn->prepare("SELECT id, nombre, telefono, direccion FROM clientes WHERE id = ?");
  $stmt->bind_param("i", $numero_cliente);
  $stmt->execute();
  $res = $stmt->get_result();
  $cliente = $res->fetch_assoc();
  $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <title>Pedido de gas - Gas Tecomatlán</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style_public.css">
</head>

<body>
  <div class="card">
    <div class="card-header"></div>
    <div class="card-body">
      <h2>Realizar pedido</h2>
      <p style="font-size:0.9rem;">Usa tu <strong>número de cliente</strong> para hacer tu pedido más rápido.</p>

      <?php if ($mensaje): ?>
        <div class="msg <?php echo $folio ? 'ok' : 'error'; ?>">
          <?php echo htmlspecialchars($mensaje); ?>
        </div>
      <?php endif; ?>

      <?php if ($folio): ?>

        <div class="ticket">

          <h3 style="text-align:center;">🧾 Ticket de pedido</h3>


          <p><strong>Folio:</strong> #<?php echo $folio; ?></p>

          <?php if ($cliente): ?>
            <p>
              <strong>Cliente:</strong> <?php echo htmlspecialchars($cliente['nombre']); ?><br>
              <strong>Tel:</strong> <?php echo htmlspecialchars($cliente['telefono']); ?>
            </p>
          <?php endif; ?>

          <hr>

          <p><strong>Servicio:</strong> <?php echo $tipo_servicio; ?></p>

          <p><strong>Unidad asignada:</strong><br>
            <?php echo htmlspecialchars($unidad_vehicular_text); ?>
          </p>

          <p><strong>Detalle:</strong><br>
            <?php if ($tipo_servicio === 'Cilindro'): ?>
              <?php echo $cantidad; ?> cilindro(s) de <?php echo $capacidad_kg; ?> kg
            <?php else: ?>
              <?php echo number_format($cantidad, 2); ?>     <?php echo $unidad; ?>
            <?php endif; ?>
          </p>

          <hr>

          <p>
            <strong>Forma de pago:</strong>
            <?php echo htmlspecialchars($forma_pago); ?>
          </p>

          <p style="font-size:18px;">
            <strong>Total a pagar:</strong><br>
            $<?php echo number_format($monto_total, 2); ?>
          </p>

          <hr>

          <p style="font-size:0.9rem;">
            En breve nos pondremos en contacto contigo para confirmar la entrega.
          </p>

          <p id="contador_redireccion" style="font-size:0.9rem; color:#666; margin-top:10px;">
            Serás redirigido en 5:00 minutos...
          </p>



        </div>

      <?php endif; ?>

      <!-- onsubmit para limpiar formato antes de enviar -->
      <?php if (!$folio): ?>
        <form method="post" onsubmit="return limpiarFormatoAntesDeEnviar();">
          <label>Número de cliente</label>
          <input type="number" name="numero_cliente"
            value="<?php echo $numero_cliente ? htmlspecialchars($numero_cliente) : ''; ?>" required>

          <?php if ($cliente): ?>
            <div class="cliente-info">
              <strong>Cliente:</strong> <?php echo htmlspecialchars($cliente['nombre']); ?><br>
              <strong>Tel:</strong> <?php echo htmlspecialchars($cliente['telefono']); ?><br>
              <strong>Dirección registrada:</strong><br>
              <?php echo nl2br(htmlspecialchars($cliente['direccion'])); ?>
            </div>
          <?php endif; ?>

          <label>Tipo de servicio</label>
          <select name="tipo_servicio" id="tipo_servicio" required>
            <option value="">Selecciona una opción</option>
            <option value="Cilindro" <?php echo ($tipo_servicio === 'Cilindro') ? 'selected' : ''; ?>>Gas en cilindro
            </option>
            <option value="Estacionario" <?php echo ($tipo_servicio === 'Estacionario') ? 'selected' : ''; ?>>Gas
              estacionario</option>
          </select>

          <!-- RUTA -->
          <label style="margin-top:10px;">Ruta</label>
          <select name="ruta" id="ruta" required>
            <option value="">Selecciona la ruta</option>
            <?php foreach ($rutas as $rutaItem): ?>
              <option value="<?php echo htmlspecialchars($rutaItem); ?>" <?php echo ($ruta_post === $rutaItem) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($rutaItem); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <!-- Unidad mostrada -->
          <label style="margin-top:10px;">Unidad que te atenderá</label>
          <input type="text" id="unidad_mostrada" readonly
            style="width:100%; padding:8px; margin-bottom:10px; border-radius:6px; border:1px solid #ccc;">

          <!-- BLOQUE PARA ESTACIONARIO: litros o pesos -->
          <div id="bloque_estacionario" style="display:none; margin-top:10px;">
            <label>Cantidad solicitada</label>
            <div class="fila-cantidad">
              <input type="text" name="cantidad_estacionario" id="cantidad_estacionario" placeholder="Ej. 30"
                value="<?php echo htmlspecialchars($cantidad_estacionario_post); ?>"
                onblur="formatearCantidadEstacionario();">

              <select name="unidad_estacionario" id="unidad_estacionario" onchange="formatearCantidadEstacionario();">
                <option value="Litros" <?php echo ($unidad_estacionario_post === 'Litros') ? 'selected' : ''; ?>>Litros
                </option>
                <option value="Pesos" <?php echo ($unidad_estacionario_post === 'Pesos') ? 'selected' : ''; ?>>Pesos ($)
                </option>
              </select>
            </div>
            <small>Ingresa los litros o el monto en pesos de tu carga estacionaria.</small>
          </div>

          <!-- BLOQUE PARA CILINDROS -->
          <div id="bloque_cilindro" style="display:none; margin-top:10px;">

            <label>Cantidad de cilindros</label>
            <input type="number" name="cantidad_cilindros" id="cantidad_cilindros" min="1" placeholder="Ej. 2"
              style="margin-bottom:8px;">

            <label>Capacidad del cilindro (kg)</label>
            <select name="capacidad_kg" id="capacidad_kg">
              <option value="">Selecciona capacidad</option>
              <option value="20">20 kg</option>
              <option value="30">30 kg</option>
              <option value="45">45 kg</option>
            </select>

          </div>


          <label style="margin-top:15px;">Forma de pago</label>
          <select name="forma_pago" id="forma_pago" onchange="mostrarBancos()" required>
            <option value="">Selecciona una opción</option>
            <option value="Efectivo" <?php echo ($forma_pago === 'Efectivo') ? 'selected' : ''; ?>>Efectivo</option>
            <option value="Transferencia" <?php echo ($forma_pago === 'Transferencia') ? 'selected' : ''; ?>>Transferencia
            </option>
          </select>



          <label style="margin-top:10px;">Monto estimado</label>
          <input type="text" id="monto_total" readonly>

          <div id="opciones_banco" style="display:none; margin-top:10px;">

            <label>Selecciona banco:</label>

            <div class="bancos-btns">

              <button type="button" class="btn-banco bbva" onclick="seleccionarBanco('bbva', this)">
                BBVA 💳
              </button>

              <button type="button" class="btn-banco banorte" onclick="seleccionarBanco('banorte', this)">
                Banorte 🏦
              </button>

            </div>

          </div>

          <div id="info_banco"></div>
          <label>Dirección donde se entregará el pedido</label>
          <textarea name="direccion_entrega" rows="2" placeholder="Calle, número, colonia, municipio" required><?php
          echo htmlspecialchars($direccion_entrega_post);
          ?></textarea>

          <label>Referencia del domicilio</label>
          <textarea name="referencia_entrega" rows="2" placeholder="Ej. Casa roja portón blanco, frente a la tienda X"
            required><?php
            echo htmlspecialchars($referencia_entrega_post);
            ?></textarea>

          <button type="submit">Enviar pedido</button>
        </form>
      <?php endif; ?>
    </div>
    <div class="card-footer">
      Somos GAS L.P · Seguro y confiable para tu hogar o negocio.
    </div>
  </div>

  <script>
    const precioLitro = <?php echo $precio_litro; ?>;
    const precioKg = <?php echo $precio_kg; ?>;

    function calcularMonto() {

      const tipoServicio = document.getElementById("tipo_servicio").value;
      const capacidad = document.getElementById("capacidad_kg").value;
      const cantidadCil = document.getElementById("cantidad_cilindros");
      if (cantidadCil) {
        cantidadCil.addEventListener("keyup", calcularMonto);
      }
      const montoInput = document.getElementById("monto_total");

      let total = 0;

      const cantidadCilindros = document.getElementById("cantidad_cilindros").value;

      if (tipoServicio === "Cilindro" && capacidad && cantidadCilindros) {

        total = capacidad * precioKg * cantidadCilindros;

      }
      if (tipoServicio === "Estacionario" && litros) {

        let litrosNum = litros.replace(/[^0-9.]/g, "");
        total = litrosNum * precioLitro;

      }

      montoInput.value = "$" + total.toLocaleString("es-MX", {
        minimumFractionDigits: 2
      });

    }

    document.addEventListener('DOMContentLoaded', function () {
      const tipoServicio = document.getElementById('tipo_servicio');
      const bloqueEstacionario = document.getElementById('bloque_estacionario');
      const bloqueCilindro = document.getElementById('bloque_cilindro');

      function actualizarBloques() {
        const ts = tipoServicio.value;

        if (ts === 'Cilindro') {
          bloqueCilindro.style.display = 'block';
          bloqueEstacionario.style.display = 'none';
        } else if (ts === 'Estacionario') {
          bloqueEstacionario.style.display = 'block';
          bloqueCilindro.style.display = 'none';
        } else {
          bloqueEstacionario.style.display = 'none';
          bloqueCilindro.style.display = 'none';
        }
      }

      if (tipoServicio) {
        tipoServicio.addEventListener('change', actualizarBloques);
        actualizarBloques(); // llamada inicial
      }

      // Si cambia la unidad, re-formateamos
      const unidadEst = document.getElementById('unidad_estacionario');
      if (unidadEst) {
        unidadEst.addEventListener('change', formatearCantidadEstacionario);
      }

      // Si ya hay cantidad escrita tras un POST, la formateamos
      const cantidadEst = document.getElementById('cantidad_estacionario');
      if (cantidadEst && cantidadEst.value) {
        formatearCantidadEstacionario();
      }

      // Mostrar datos de transferencia según forma de pago
      // Elementos del DOM
      const formaPago = document.getElementById('forma_pago');
      const datosTransferencia = document.getElementById('datos_transferencia');

      // Función que muestra/oculta bloques según la forma de pago
      function actualizarDatosPago() {
        if (!formaPago) return;

        // Primero ocultamos todo
        if (datosTransferencia) datosTransferencia.style.display = 'none';

        // Mostramos según la opción seleccionada
        if (formaPago.value === 'Transferencia') {
          if (datosTransferencia) datosTransferencia.style.display = 'block';
        }
      }


      // Escuchar cambios en el select de forma de pago
      if (formaPago) {
        formaPago.addEventListener('change', actualizarDatosPago);
        actualizarDatosPago(); // llamada inicial
      }


      /* ======= UNIDAD SEGÚN RUTA + TIPO DE SERVICIO ======= */
      const unidadesPorRutaJS = <?php
      echo json_encode($unidadesPorRuta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      ?>;

      const rutaSelect = document.getElementById('ruta');
      const tipoServicioSel = document.getElementById('tipo_servicio');
      const unidadMostradaInp = document.getElementById('unidad_mostrada');

      function actualizarUnidadMostrada() {
        if (!rutaSelect || !tipoServicioSel || !unidadMostradaInp) return;

        const ruta = rutaSelect.value;
        const tipo = tipoServicioSel.value;
        const clave = ruta + '|' + tipo;

        if (ruta && tipo && unidadesPorRutaJS[clave]) {
          unidadMostradaInp.value = unidadesPorRutaJS[clave].texto;
        } else if (ruta && tipo) {
          unidadMostradaInp.value = 'No hay unidad configurada para esa ruta y servicio.';
        } else {
          unidadMostradaInp.value = '';
        }
      }

      if (rutaSelect && tipoServicioSel) {
        rutaSelect.addEventListener('change', actualizarUnidadMostrada);
        tipoServicioSel.addEventListener('change', actualizarUnidadMostrada);
        actualizarUnidadMostrada();
      }
      document.getElementById("tipo_servicio").addEventListener("change", calcularMonto);

      const capacidad = document.getElementById("capacidad_kg");
      if (capacidad) {
        capacidad.addEventListener("change", calcularMonto);
      }

      const litros = document.getElementById("cantidad_estacionario");
      if (litros) {
        litros.addEventListener("keyup", calcularMonto);
      }

      const forma = document.getElementById("forma_pago");
      if (forma) {
        forma.addEventListener("change", calcularMonto);
      }
    });

    /* ===== Formato de cantidad para gas estacionario ===== */
    function formatearCantidadEstacionario() {
      const input = document.getElementById('cantidad_estacionario');
      const unidad = document.getElementById('unidad_estacionario');

      if (!input || !unidad) return;

      let raw = input.value.replace(/[^0-9.]/g, '');

      if (!raw) {
        input.value = '';
        return;
      }

      const valor = parseFloat(raw);
      if (isNaN(valor)) {
        return;
      }

      if (unidad.value === 'Litros') {
        input.value = valor.toLocaleString('es-MX', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });
      } else if (unidad.value === 'Pesos') {
        input.value = valor.toLocaleString('es-MX', {
          style: 'currency',
          currency: 'MXN',
          minimumFractionDigits: 2
        });
      } else {
        input.value = valor;
      }
    }

    /* ===== Limpiar formato antes de enviar el formulario ===== */
    function limpiarFormatoAntesDeEnviar() {
      const tipoServicio = document.getElementById('tipo_servicio');
      const input = document.getElementById('cantidad_estacionario');
      const unidad = document.getElementById('unidad_estacionario');

      if (tipoServicio && tipoServicio.value === 'Estacionario' && input && unidad) {
        let valor = input.value || '';
        valor = valor.replace(/\$/g, '').replace(/,/g, '').trim();
        input.value = valor;  // PHP recibirá "1200.00" o "800"
      }

      return true;
    }
  </script>

  <script>
    function mostrarBancos() {
      let metodo = document.getElementById("forma_pago").value;
      let bancos = document.getElementById("opciones_banco");

      if (metodo === "Transferencia") {
        bancos.style.display = "block";
      } else {
        bancos.style.display = "none";
        document.getElementById("info_banco").innerHTML = "";
      }
    }

    function seleccionarBanco(banco, boton) {

      let info = document.getElementById("info_banco");

      document.querySelectorAll(".btn-banco").forEach(btn => {
        btn.classList.remove("activo");
      });

      boton.classList.add("activo");

      if (banco === "bbva") {
        info.innerHTML = `
            <div style="border-left:5px solid #072146; padding:10px;">
                <strong>BBVA</strong><br>
                Cuenta: 1234567890<br>
                CLABE: 012345678901234567<br>
                Nombre: Gas Tecomatlán
            </div>
        `;
      }
      else if (banco === "banorte") {
        info.innerHTML = `
            <div style="border-left:5px solid #E30613; padding:10px;">
                <strong>Banorte</strong><br>
                Cuenta: 9876543210<br>
                CLABE: 987654321098765432<br>
                Nombre: Gas Tecomatlán
            </div>
        `;
      }
    }
  </script>

  <?php if ($folio): ?>
    <script>
      let tiempo = 300; // 300 segundos = 5 minutos

      const contador = document.getElementById("contador_redireccion");

      const intervalo = setInterval(function () {

        let minutos = Math.floor(tiempo / 60);
        let segundos = tiempo % 60;

        // Formato bonito 05:00
        let formato =
          String(minutos).padStart(2, '0') + ":" +
          String(segundos).padStart(2, '0');

        if (contador) {
          contador.innerText = "Serás redirigido en " + formato + " minutos...";
        }

        tiempo--;

        if (tiempo < 0) {
          clearInterval(intervalo);
          window.location.href = "pedido.php";
        }

      }, 1000);
    </script>

  <?php endif; ?>
</body>

</html>