<?php
// Ejemplo de configuración para InfinityFree
define('DB_HOST', 'sql311.infinityfree.com'); // <-- El Host Name que te dio InfinityFree
define('DB_USER', 'if0_40053338'); // <-- El User Name que te dio InfinityFree
define('DB_PASS', 'oASpqmVjVVd7GwP'); // <-- La contraseña que creaste
define('DB_NAME', 'if0_40053338_coesens_db'); // <-- El Database Name que te dio InfinityFree

// Crear conexión
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar conexión
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Establecer el charset a utf8mb4 para soportar emojis y caracteres especiales
$conn->set_charset("utf8mb4");
?>

