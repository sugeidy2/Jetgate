<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * API REST — Módulo de Operaciones (PPR, Vuelos, Posiciones de Rampa)
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// ─── Helpers ────────────────────────────────────────────────────────────────

function respond(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function errorOut(string $message, int $code = 400): never
{
    respond(['success' => false, 'error' => $message], $code);
}

// ─── Verificar conexión y soporte de modo resiliencia ─────────────────────────
$has_db = isset($pdo) && $pdo !== null;

// ─── Routing ────────────────────────────────────────────────────────────────

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = '';

if ($method === 'GET') {
    $action = trim($_GET['action'] ?? '');
} elseif ($method === 'POST') {
    $action = trim($_POST['action'] ?? '');
    // También soportar JSON body
    if ($action === '') {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $action = trim((string)($body['action'] ?? ''));
        $_POST  = array_merge($_POST, $body);
    }
}

if ($action === '') {
    errorOut('Acción no especificada.');
}

// ─── Datasets de demostración cuando BD está en espera de inicialización ──────
$mock_aeronaves = [
    ['id' => 1, 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'fabricante' => 'Gulfstream Aerospace', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 45200.00, 'envergadura_m' => 30.36, 'longitud_m' => 30.41],
    ['id' => 2, 'matricula' => 'N750CX', 'modelo' => 'Citation X+', 'fabricante' => 'Cessna Textron', 'categoria' => 'Super Mid-Size', 'mtow_kg' => 16601.00, 'envergadura_m' => 19.48, 'longitud_m' => 22.05],
    ['id' => 3, 'matricula' => 'LV-BZD', 'modelo' => 'Learjet 75', 'fabricante' => 'Bombardier', 'categoria' => 'Light Jet', 'mtow_kg' => 9752.00, 'envergadura_m' => 15.51, 'longitud_m' => 17.56],
    ['id' => 4, 'matricula' => 'XA-FLY', 'modelo' => 'Falcon 8X', 'fabricante' => 'Dassault Aviation', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 33113.00, 'envergadura_m' => 26.29, 'longitud_m' => 24.46],
    ['id' => 5, 'matricula' => 'HP-9901', 'modelo' => 'Global 7500', 'fabricante' => 'Bombardier', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 52096.00, 'envergadura_m' => 31.70, 'longitud_m' => 33.80],
    ['id' => 6, 'matricula' => 'XB-JET', 'modelo' => 'PC-24 Super Versatile', 'fabricante' => 'Pilatus Aircraft', 'categoria' => 'Light Jet', 'mtow_kg' => 8300.00, 'envergadura_m' => 17.00, 'longitud_m' => 16.85],
];

$mock_posiciones = [
    ['id' => 1, 'codigo_posicion' => 'RAMPA-01', 'tipo' => 'VIP_PRESIDENCIAL', 'envergadura_max_m' => 35.0, 'mtow_max_kg' => 60000.0, 'estado' => 'ocupada', 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'ppr_numero' => 'PPR-2026-0881', 'estado_vuelo' => 'EN_RAMPA'],
    ['id' => 2, 'codigo_posicion' => 'RAMPA-02', 'tipo' => 'EJECUTIVA_NORTE', 'envergadura_max_m' => 32.0, 'mtow_max_kg' => 48000.0, 'estado' => 'ocupada', 'matricula' => 'N750CX', 'modelo' => 'Citation X+', 'ppr_numero' => 'PPR-2026-0882', 'estado_vuelo' => 'EN_RAMPA'],
    ['id' => 3, 'codigo_posicion' => 'RAMPA-03', 'tipo' => 'EJECUTIVA_SUR', 'envergadura_max_m' => 28.0, 'mtow_max_kg' => 35000.0, 'estado' => 'disponible', 'matricula' => null, 'modelo' => null, 'ppr_numero' => null, 'estado_vuelo' => null],
    ['id' => 4, 'codigo_posicion' => 'RAMPA-04', 'tipo' => 'CARGA_EXPRESS', 'envergadura_max_m' => 30.0, 'mtow_max_kg' => 40000.0, 'estado' => 'disponible', 'matricula' => null, 'modelo' => null, 'ppr_numero' => null, 'estado_vuelo' => null],
    ['id' => 5, 'codigo_posicion' => 'RAMPA-05', 'tipo' => 'MANTENIMIENTO_QUICK', 'envergadura_max_m' => 25.0, 'mtow_max_kg' => 25000.0, 'estado' => 'reservada', 'matricula' => 'HP-9901', 'modelo' => 'Global 7500', 'ppr_numero' => 'PPR-2026-0885', 'estado_vuelo' => 'PROGRAMADO'],
    ['id' => 6, 'codigo_posicion' => 'RAMPA-06', 'tipo' => 'EJECUTIVA_SUR', 'envergadura_max_m' => 28.0, 'mtow_max_kg' => 35000.0, 'estado' => 'disponible', 'matricula' => null, 'modelo' => null, 'ppr_numero' => null, 'estado_vuelo' => null],
    ['id' => 7, 'codigo_posicion' => 'RAMPA-07', 'tipo' => 'EJECUTIVA_NORTE', 'envergadura_max_m' => 30.0, 'mtow_max_kg' => 42000.0, 'estado' => 'disponible', 'matricula' => null, 'modelo' => null, 'ppr_numero' => null, 'estado_vuelo' => null],
    ['id' => 8, 'codigo_posicion' => 'RAMPA-08', 'tipo' => 'VIP_PRESIDENCIAL', 'envergadura_max_m' => 36.0, 'mtow_max_kg' => 65000.0, 'estado' => 'disponible', 'matricula' => null, 'modelo' => null, 'ppr_numero' => null, 'estado_vuelo' => null],
];

$mock_vuelos = [
    [
        'id' => 1, 'ppr_numero' => 'PPR-2026-0881', 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'fabricante' => 'Gulfstream Aerospace', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 45200.00, 'tipo_operacion' => 'LLEGADA', 'origen_icao' => 'KOPF', 'destino_icao' => 'SVMI', 'eta' => '2026-11-13 14:15:00', 'etd' => null, 'ata' => '2026-11-13 14:22:00', 'atd' => null, 'estado_vuelo' => 'EN_RAMPA', 'codigo_posicion' => 'RAMPA-01', 'pasajeros_pax' => 6, 'tripulacion_crew' => 3, 'proposito_vuelo' => 'Traslado Corporativo VIP', 'observaciones' => 'Requiere CIQ rápido y limusina a pie de rampa.'
    ],
    [
        'id' => 2, 'ppr_numero' => 'PPR-2026-0882', 'matricula' => 'N750CX', 'modelo' => 'Citation X+', 'fabricante' => 'Cessna Textron', 'categoria' => 'Super Mid-Size', 'mtow_kg' => 16601.00, 'tipo_operacion' => 'ESCALA_TECNICA', 'origen_icao' => 'KMIA', 'destino_icao' => 'SAEZ', 'eta' => '2026-11-13 16:30:00', 'etd' => '2026-11-13 19:45:00', 'ata' => '2026-11-13 16:28:00', 'atd' => null, 'estado_vuelo' => 'EN_RAMPA', 'codigo_posicion' => 'RAMPA-02', 'pasajeros_pax' => 4, 'tripulacion_crew' => 2, 'proposito_vuelo' => 'Reabastecimiento y Descanso', 'observaciones' => 'Solicita 4,500 litros de JET A-1 y catering sushi premium.'
    ],
    [
        'id' => 3, 'ppr_numero' => 'PPR-2026-0883', 'matricula' => 'LV-BZD', 'modelo' => 'Learjet 75', 'fabricante' => 'Bombardier', 'categoria' => 'Light Jet', 'mtow_kg' => 9752.00, 'tipo_operacion' => 'TO_HANGAR', 'origen_icao' => 'SABE', 'destino_icao' => 'MDPC', 'eta' => '2026-11-12 18:00:00', 'etd' => '2026-11-16 10:00:00', 'ata' => '2026-11-12 18:05:00', 'atd' => null, 'estado_vuelo' => 'EN_HANGAR', 'codigo_posicion' => 'HNG-CHARLIE', 'pasajeros_pax' => 2, 'tripulacion_crew' => 2, 'proposito_vuelo' => 'Pernocta en Hangar y Mantenimiento', 'observaciones' => 'Aeronave resguardada bajo contrato de hangaraje mensual.'
    ],
    [
        'id' => 4, 'ppr_numero' => 'PPR-2026-0884', 'matricula' => 'XA-FLY', 'modelo' => 'Falcon 8X', 'fabricante' => 'Dassault Aviation', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 33113.00, 'tipo_operacion' => 'LLEGADA', 'origen_icao' => 'MMMX', 'destino_icao' => 'TNCM', 'eta' => '2026-11-13 20:10:00', 'etd' => '2026-11-14 08:30:00', 'ata' => null, 'atd' => null, 'estado_vuelo' => 'EN_VUELO', 'codigo_posicion' => 'RAMPA-03', 'pasajeros_pax' => 8, 'tripulacion_crew' => 3, 'proposito_vuelo' => 'Vuelo Privado Familiar', 'observaciones' => 'En ruta a FL410. Confirmada posición RAMPA-03.'
    ],
    [
        'id' => 5, 'ppr_numero' => 'PPR-2026-0885', 'matricula' => 'HP-9901', 'modelo' => 'Global 7500', 'fabricante' => 'Bombardier', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 52096.00, 'tipo_operacion' => 'SALIDA', 'origen_icao' => 'SVMI', 'destino_icao' => 'EGGW', 'eta' => null, 'etd' => '2026-11-14 07:00:00', 'ata' => null, 'atd' => null, 'estado_vuelo' => 'PROGRAMADO', 'codigo_posicion' => 'RAMPA-05', 'pasajeros_pax' => 12, 'tripulacion_crew' => 4, 'proposito_vuelo' => 'Vuelo Intercontinental Londres Luton', 'observaciones' => 'Plan de vuelo IFR presentado.'
    ]
];

// ─── Acciones GET ────────────────────────────────────────────────────────────

try {
    switch ($action) {

        // ── listar_vuelos ────────────────────────────────────────────────────
        case 'listar_vuelos': {
            if (!$has_db) {
                respond(['success' => true, 'data' => $mock_vuelos, 'simulado' => true]);
            }
            $sql = "
                SELECT
                    v.id,
                    v.ppr_numero,
                    a.matricula,
                    a.modelo,
                    a.fabricante,
                    a.categoria,
                    a.mtow_kg,
                    v.tipo_operacion,
                    v.origen_icao,
                    v.destino_icao,
                    v.eta,
                    v.etd,
                    v.ata,
                    v.atd,
                    v.estado_vuelo,
                    pr.codigo_posicion,
                    v.pasajeros_pax,
                    v.tripulacion_crew,
                    v.proposito_vuelo,
                    v.observaciones
                FROM vuelos v
                INNER JOIN aeronaves a ON a.id = v.aeronave_id
                LEFT JOIN posiciones_rampa pr ON pr.id = v.posicion_rampa_id
                ORDER BY v.id DESC
            ";
            $stmt = $pdo->query($sql);
            respond(['success' => true, 'data' => $stmt->fetchAll()]);
        }

        // ── listar_aeronaves ─────────────────────────────────────────────────
        case 'listar_aeronaves': {
            if (!$has_db) {
                respond(['success' => true, 'data' => $mock_aeronaves, 'simulado' => true]);
            }
            $stmt = $pdo->query("
                SELECT id, matricula, modelo, fabricante, categoria, mtow_kg, envergadura_m
                FROM aeronaves
                ORDER BY matricula ASC
            ");
            respond(['success' => true, 'data' => $stmt->fetchAll()]);
        }

        // ── listar_posiciones ────────────────────────────────────────────────
        case 'listar_posiciones': {
            if (!$has_db) {
                respond(['success' => true, 'data' => $mock_posiciones, 'simulado' => true]);
            }
            $stmt = $pdo->query("
                SELECT id, codigo_posicion, tipo, envergadura_max_m, mtow_max_kg, estado
                FROM posiciones_rampa
                ORDER BY codigo_posicion ASC
            ");
            respond(['success' => true, 'data' => $stmt->fetchAll()]);
        }

        // ── listar_posiciones_con_vuelo (para el mapa SVG) ───────────────────
        case 'listar_posiciones_con_vuelo': {
            if (!$has_db) {
                respond(['success' => true, 'data' => $mock_posiciones, 'simulado' => true]);
            }
            $stmt = $pdo->query("
                SELECT
                    pr.id,
                    pr.codigo_posicion,
                    pr.tipo,
                    pr.envergadura_max_m,
                    pr.mtow_max_kg,
                    pr.estado,
                    a.matricula,
                    a.modelo,
                    v.ppr_numero,
                    v.estado_vuelo
                FROM posiciones_rampa pr
                LEFT JOIN vuelos v ON v.posicion_rampa_id = pr.id
                    AND v.estado_vuelo IN ('EN_RAMPA','EN_VUELO','ATERRIZADO')
                LEFT JOIN aeronaves a ON a.id = v.aeronave_id
                ORDER BY pr.codigo_posicion ASC
            ");
            respond(['success' => true, 'data' => $stmt->fetchAll()]);
        }

        // ── listar_ppr_pendientes ────────────────────────────────────────────
        case 'listar_ppr_pendientes': {
            if (!$has_db) {
                $pendientes = array_values(array_filter($mock_vuelos, fn($v) => $v['estado_vuelo'] === 'PROGRAMADO'));
                respond(['success' => true, 'data' => $pendientes, 'simulado' => true]);
            }
            $sql = "
                SELECT
                    v.id,
                    v.ppr_numero,
                    a.matricula,
                    a.modelo,
                    a.categoria,
                    v.tipo_operacion,
                    v.origen_icao,
                    v.destino_icao,
                    v.eta,
                    v.etd,
                    v.pasajeros_pax,
                    v.tripulacion_crew,
                    v.proposito_vuelo,
                    v.observaciones,
                    v.estado_vuelo
                FROM vuelos v
                INNER JOIN aeronaves a ON a.id = v.aeronave_id
                WHERE v.estado_vuelo = 'PROGRAMADO'
                ORDER BY v.created_at DESC
            ";
            $stmt = $pdo->query($sql);
            respond(['success' => true, 'data' => $stmt->fetchAll()]);
        }

        // ── Acciones POST ────────────────────────────────────────────────────

        // ── crear_ppr ────────────────────────────────────────────────────────
        case 'crear_ppr': {
            if ($method !== 'POST') errorOut('Método no permitido.', 405);

            $aeronave_id     = (int)($_POST['aeronave_id'] ?? 0);
            $tipo_operacion  = trim($_POST['tipo_operacion'] ?? '');
            $origen_icao     = strtoupper(trim($_POST['origen_icao'] ?? ''));
            $destino_icao    = strtoupper(trim($_POST['destino_icao'] ?? ''));
            $eta             = $_POST['eta'] ?? null;
            $etd             = $_POST['etd'] ?? null;
            $pasajeros_pax   = (int)($_POST['pasajeros_pax'] ?? 0);
            $tripulacion_crew = (int)($_POST['tripulacion_crew'] ?? 2);
            $proposito_vuelo = trim($_POST['proposito_vuelo'] ?? 'Ejecutivo / Privado');
            $observaciones   = trim($_POST['observaciones'] ?? '');

            // Validaciones básicas
            if ($aeronave_id <= 0) errorOut('aeronave_id inválido.');
            $tipos_validos = ['LLEGADA', 'SALIDA', 'ESCALA_TECNICA', 'TO_HANGAR'];
            if (!in_array($tipo_operacion, $tipos_validos, true)) {
                errorOut('tipo_operacion inválido.');
            }
            if (strlen($origen_icao) !== 4) errorOut('origen_icao debe tener 4 caracteres.');
            if (strlen($destino_icao) !== 4) errorOut('destino_icao debe tener 4 caracteres.');

            if (!$has_db) {
                respond(['success' => true, 'id' => 999, 'ppr_numero' => 'PPR-' . date('Y') . '-0886', 'simulado' => true]);
            }

            // Normalizar datetimes vacíos
            $eta = ($eta !== '' && $eta !== null) ? $eta : null;
            $etd = ($etd !== '' && $etd !== null) ? $etd : null;

            // Generar PPR número: PPR-YYYY-NNNN
            $year = date('Y');
            $stmtMax = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM vuelos");
            $nextId  = (int)$stmtMax->fetchColumn();
            $pprNumero = 'PPR-' . $year . '-' . str_pad((string)$nextId, 4, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare("
                INSERT INTO vuelos
                    (ppr_numero, aeronave_id, tipo_operacion, origen_icao, destino_icao,
                     eta, etd, pasajeros_pax, tripulacion_crew, proposito_vuelo, observaciones)
                VALUES
                    (:ppr_numero, :aeronave_id, :tipo_operacion, :origen_icao, :destino_icao,
                     :eta, :etd, :pasajeros_pax, :tripulacion_crew, :proposito_vuelo, :observaciones)
            ");
            $stmt->execute([
                ':ppr_numero'      => $pprNumero,
                ':aeronave_id'     => $aeronave_id,
                ':tipo_operacion'  => $tipo_operacion,
                ':origen_icao'     => $origen_icao,
                ':destino_icao'    => $destino_icao,
                ':eta'             => $eta,
                ':etd'             => $etd,
                ':pasajeros_pax'   => $pasajeros_pax,
                ':tripulacion_crew' => $tripulacion_crew,
                ':proposito_vuelo' => $proposito_vuelo !== '' ? $proposito_vuelo : 'Ejecutivo / Privado',
                ':observaciones'   => $observaciones !== '' ? $observaciones : null,
            ]);

            $insertedId = (int)$pdo->lastInsertId();
            respond(['success' => true, 'id' => $insertedId, 'ppr_numero' => $pprNumero]);
        }

        // ── aprobar_ppr ──────────────────────────────────────────────────────
        case 'aprobar_ppr': {
            if ($method !== 'POST') errorOut('Método no permitido.', 405);

            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) errorOut('ID inválido.');

            if (!$has_db) {
                respond(['success' => true, 'simulado' => true]);
            }

            $stmt = $pdo->prepare("
                UPDATE vuelos SET estado_vuelo = 'EN_RAMPA'
                WHERE id = :id AND estado_vuelo = 'PROGRAMADO'
            ");
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                errorOut('PPR no encontrado o no está en estado PROGRAMADO.');
            }
            respond(['success' => true]);
        }

        // ── rechazar_ppr ─────────────────────────────────────────────────────
        case 'rechazar_ppr': {
            if ($method !== 'POST') errorOut('Método no permitido.', 405);

            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) errorOut('ID inválido.');

            if (!$has_db) {
                respond(['success' => true, 'simulado' => true]);
            }

            $stmt = $pdo->prepare("
                UPDATE vuelos SET estado_vuelo = 'CANCELADO' WHERE id = :id
            ");
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                errorOut('PPR no encontrado.');
            }
            respond(['success' => true]);
        }

        // ── asignar_posicion ─────────────────────────────────────────────────
        case 'asignar_posicion': {
            if ($method !== 'POST') errorOut('Método no permitido.', 405);

            $vuelo_id    = (int)($_POST['vuelo_id'] ?? 0);
            $posicion_id = (int)($_POST['posicion_id'] ?? 0);
            if ($vuelo_id <= 0 || $posicion_id <= 0) errorOut('IDs inválidos.');

            if (!$has_db) {
                respond(['success' => true, 'simulado' => true]);
            }

            $pdo->beginTransaction();
            try {
                $stmtV = $pdo->prepare("UPDATE vuelos SET posicion_rampa_id = :pid WHERE id = :vid");
                $stmtV->execute([':pid' => $posicion_id, ':vid' => $vuelo_id]);

                $stmtP = $pdo->prepare("UPDATE posiciones_rampa SET estado = 'ocupada' WHERE id = :pid");
                $stmtP->execute([':pid' => $posicion_id]);

                $pdo->commit();
            } catch (\Exception $e) {
                $pdo->rollBack();
                throw $e;
            }

            respond(['success' => true]);
        }

        // ── actualizar_estado ────────────────────────────────────────────────
        case 'actualizar_estado': {
            if ($method !== 'POST') errorOut('Método no permitido.', 405);

            $id           = (int)($_POST['id'] ?? 0);
            $estado_vuelo = trim($_POST['estado_vuelo'] ?? '');

            $estados_validos = [
                'PROGRAMADO', 'EN_VUELO', 'ATERRIZADO',
                'EN_RAMPA', 'EN_HANGAR', 'DESPEGADO', 'CANCELADO'
            ];

            if ($id <= 0) errorOut('ID inválido.');
            if (!in_array($estado_vuelo, $estados_validos, true)) {
                errorOut('estado_vuelo inválido. Valores permitidos: ' . implode(', ', $estados_validos));
            }

            if (!$has_db) {
                respond(['success' => true, 'simulado' => true]);
            }

            $stmt = $pdo->prepare("UPDATE vuelos SET estado_vuelo = :estado WHERE id = :id");
            $stmt->execute([':estado' => $estado_vuelo, ':id' => $id]);

            if ($stmt->rowCount() === 0) {
                errorOut('Vuelo no encontrado o estado sin cambio.');
            }
            respond(['success' => true]);
        }

        // ── actualizar_tiempo ────────────────────────────────────────────────
        case 'actualizar_tiempo': {
            if ($method !== 'POST') errorOut('Método no permitido.', 405);

            $id    = (int)($_POST['id'] ?? 0);
            $campo = trim($_POST['campo'] ?? '');
            $valor = trim($_POST['valor'] ?? '');

            $campos_permitidos = ['eta', 'etd', 'ata', 'atd'];
            if ($id <= 0) errorOut('ID inválido.');
            if (!in_array($campo, $campos_permitidos, true)) {
                errorOut('campo inválido. Valores permitidos: eta, etd, ata, atd.');
            }

            if (!$has_db) {
                respond(['success' => true, 'simulado' => true]);
            }

            // Validar formato datetime básico (YYYY-MM-DD HH:MM o ISO)
            $valor_norm = str_replace('T', ' ', $valor);
            if ($valor_norm !== '' && !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', $valor_norm)) {
                errorOut('Formato de fecha/hora inválido.');
            }
            $valor_final = $valor_norm !== '' ? $valor_norm : null;

            // Campo ya validado contra lista blanca — seguro usar en SQL dinámico
            $stmt = $pdo->prepare("UPDATE vuelos SET {$campo} = :valor WHERE id = :id");
            $stmt->execute([':valor' => $valor_final, ':id' => $id]);

            if ($stmt->rowCount() === 0) {
                errorOut('Vuelo no encontrado o valor sin cambio.');
            }
            respond(['success' => true]);
        }

        default:
            errorOut("Acción '{$action}' no reconocida.", 404);
    }
} catch (\PDOException $e) {
    errorOut('Error de base de datos: ' . $e->getMessage(), 500);
} catch (\Exception $e) {
    errorOut('Error interno: ' . $e->getMessage(), 500);
}
