<?php
// ============================================
// ROUTER PRINCIPAL - licitacionesgt.com
// Lee el NOG del subdominio y renderiza el template
// ============================================

// Extraer NOG del subdominio
// nog28359127.licitacionesgt.com → 28359127
$host = $_SERVER['HTTP_HOST'] ?? '';
$nog_id = '';

if (preg_match('/^nog(\d+)\./i', $host, $matches)) {
    $nog_id = $matches[1];
}

// Desarrollo local: permitir ?nog=28359127
if (empty($nog_id) && isset($_GET['nog'])) {
    $nog_id = preg_replace('/[^0-9]/', '', $_GET['nog']);
}

// Si no hay NOG, mostrar página principal
if (empty($nog_id)) {
    require_once __DIR__ . '/landing.php';
    exit;
}

// Verificar que existe el archivo de datos
$datos_file = __DIR__ . '/datos/' . $nog_id . '.php';

if (!file_exists($datos_file)) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

// Cargar datos del contrato
require_once $datos_file;

// Renderizar template
require_once __DIR__ . '/template.php';
