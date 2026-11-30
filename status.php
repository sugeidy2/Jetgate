<?php
/**
 * ============================================================================
 * JETGATE: API Endpoint - Estado del Sistema y Telemetría
 * ============================================================================
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

$response = [
    'status'       => 'operational',
    'system'       => 'JetGate Aviation OS',
    'version'      => '2.4.0-PROD',
    'zulu_time'    => gmdate('Y-m-d\TH:i:s\Z'),
    'icao_base'    => 'SVMI',
    'db_connected' => $db_connected,
];

if ($db_connected && $pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM vuelos WHERE estado_vuelo IN ('PROGRAMADO','EN_VUELO','EN_RAMPA')");
        $row = $stmt->fetch();
        $response['vuelos_activos'] = (int)($row['total'] ?? 0);
    } catch (PDOException $e) {
        $response['db_query_error'] = $e->getMessage();
    }
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
