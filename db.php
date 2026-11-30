<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * Configuración de Base de Datos (PDO con UTF-8mb4)
 * ============================================================================
 * Diseñado con compatibilidad universal: Localhost (XAMPP/WAMP) e InfinityFree / Linux.
 */

declare(strict_types=1);

// Definir si estamos en modo desarrollo o producción
$is_production = false; // Cambiar a true al desplegar en InfinityFree / Servidor Remoto

if (!$is_production) {
    // -------------------------------------------------------------
    // CONFIGURACIÓN 1: ENTORNO LOCAL (XAMPP / Laragon / WAMP)
    // -------------------------------------------------------------
    $db_host = 'localhost';
    $db_port = '3306';
    $db_name = 'jetgate_db';
    $db_user = 'root';
    $db_pass = '';
} else {
    // -------------------------------------------------------------
    // CONFIGURACIÓN 2: INFINITYFREE / HOSTING REMOTO
    // (Reemplazar con los datos de tu panel vPanel / MySQL InfinityFree)
    // -------------------------------------------------------------
    $db_host = 'sql123.infinityfree.com'; // Servidor MySQL de InfinityFree
    $db_port = '3306';
    $db_name = 'if0_12345678_jetgate_db'; // Nombre con prefijo asignado por hosting
    $db_user = 'if0_12345678';            // Usuario asignado por hosting
    $db_pass = 'TuPasswordAqui';          // Tu contraseña del panel
}

// Opciones de conexión PDO seguras y de alto rendimiento
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";

$pdo = null;
$db_connected = false;
$db_error = null;

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
    $db_connected = true;
} catch (PDOException $e) {
    $pdo = null;
    $db_connected = false;
    $db_error = $e->getMessage();
    
    // Si estamos en producción registramos en error_log
    if ($is_production) {
        error_log("JetGate DB Connection Error: " . $e->getMessage());
    }
}
