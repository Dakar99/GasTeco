<?php

/* CONFIGURACIÓN */
define("WHATSAPP_TOKEN", "TU_TOKEN");
define("PHONE_ID", "TU_PHONE_ID");

/* FUNCIÓN GENERAL PARA ENVIAR MENSAJES */
function enviarWhatsapp($telefono, $mensaje){

    $telefono = "521".$telefono;

    $url = "https://graph.facebook.com/v18.0/".PHONE_ID."/messages";

    $data = [
        "messaging_product" => "whatsapp",
        "to" => $telefono,
        "type" => "text",
        "text" => [
            "body" => $mensaje
        ]
    ];

    $headers = [
        "Authorization: Bearer ".WHATSAPP_TOKEN,
        "Content-Type: application/json"
    ];

    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);

    curl_close($ch);

    return $response;
}

/* MENSAJE CUANDO SE REGISTRA CLIENTE */
function whatsappRegistroCliente($telefono,$nombre,$numero_cliente){

$mensaje = "Hola $nombre 👋

Tu registro fue exitoso ✅

Número de cliente: $numero_cliente

Bienvenido a GAS TECOMATLÁN.
Ahora puedes realizar pedidos fácilmente.";

enviarWhatsapp($telefono,$mensaje);

}

/* MENSAJE CUANDO SE CREA PEDIDO */
function whatsappPedidoCliente($telefono,$nombre,$folio,$producto,$cantidad){

$mensaje = "Hola $nombre 👋

Tu pedido fue registrado correctamente 🚚

Folio: #$folio
Producto: $producto
Cantidad: $cantidad

Gracias por confiar en GAS TECOMATLÁN.";

enviarWhatsapp($telefono,$mensaje);

}

/* MENSAJE A LA EMPRESA */
function whatsappPedidoEmpresa($telefono_empresa,$nombre,$telefono,$folio,$producto,$cantidad,$direccion){

$mensaje = "🚨 NUEVO PEDIDO DE GAS

Cliente: $nombre
Teléfono: $telefono
Dirección: $direccion

Producto: $producto
Cantidad: $cantidad

Folio: #$folio";

enviarWhatsapp($telefono_empresa,$mensaje);

}

?>