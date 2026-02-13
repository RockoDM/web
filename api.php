<?php
// api.php - Soporte Multi-Dispositivo
date_default_timezone_set('America/Mexico_City');
header("Access-Control-Allow-Origin: *");
header('Content-Type: application/json');

$db_file = 'clientes_db.json'; 
if (!file_exists($db_file)) file_put_contents($db_file, json_encode([]));
$clientes = json_decode(file_get_contents($db_file), true);

$codigo = isset($_GET['code']) ? strtoupper($_GET['code']) : '';
$device_id = isset($_GET['device']) ? $_GET['device'] : '';

if (empty($codigo) || empty($device_id)) {
    echo json_encode(["status" => "error", "msg" => "Faltan datos"]);
    exit;
}

if (!isset($clientes[$codigo])) {
    echo json_encode(["status" => "error", "msg" => "Codigo invalido"]);
    exit;
}

$info = $clientes[$codigo];
$ahora = date("Y-m-d H:i:s");

// --- 1. ACTIVAR TIEMPO (Si es nuevo) ---
if (isset($info['horas']) && $info['horas'] > 0 && $info['vence'] == "" && empty($info['devices'])) {
    $segundos = $info['horas'] * 3600;
    $clientes[$codigo]['vence'] = date("Y-m-d H:i:s", time() + $segundos);
    $info['vence'] = $clientes[$codigo]['vence']; // Actualizar local
}

// --- 2. CHECAR VENCIMIENTO ---
if ($info['vence'] != "" && $ahora > $info['vence']) {
    echo json_encode(["status" => "expired", "msg" => "Vencio el: " . substr($info['vence'], 0, 16)]);
    exit;
}

// --- 3. LÓGICA MULTI-DISPOSITIVO (PANTALLAS) ---

// Asegurarnos de que existan las estructuras (Migración automática)
if (!isset($clientes[$codigo]['devices'])) {
    // Si era un cliente viejo con un solo device, lo movemos al array nuevo
    $clientes[$codigo]['devices'] = [];
    if (isset($info['device']) && $info['device'] != "") {
        $clientes[$codigo]['devices'][] = $info['device'];
    }
}
// Si no tiene límite definido, por defecto es 1
$limite = isset($info['limite']) ? (int)$info['limite'] : 1;
$lista_dispositivos = $clientes[$codigo]['devices'];

// A) ¿El dispositivo YA está en la lista? -> PASE
if (in_array($device_id, $lista_dispositivos)) {
    echo json_encode(["status" => "success", "msg" => "Bienvenido (Dispositivo Registrado)"]);
    exit;
}

// B) ¿No está, pero hay espacio? -> REGISTRAR Y PASAR
if (count($lista_dispositivos) < $limite) {
    $clientes[$codigo]['devices'][] = $device_id;
    file_put_contents($db_file, json_encode($clientes));
    
    echo json_encode(["status" => "success", "msg" => "Dispositivo Nuevo Vinculado (" . (count($lista_dispositivos)+1) . "/$limite)"]);
    exit;
}

// C) ¿Lista llena? -> BLOQUEAR
echo json_encode(["status" => "error", "msg" => "Limite de pantallas alcanzado ($limite max)"]);
?>