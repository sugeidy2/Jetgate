<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * API REST — Módulo 3: Handling, Combustible & GSE
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$has_db = isset($pdo) && $pdo !== null;

// Datasets de respaldo para demostración inmediata si MySQL está en espera
$mock_tanques = [
    [
        'id' => 1, 'codigo_tanque' => 'TK-JET-01', 'tipo_combustible' => 'JET A-1',
        'capacidad_litros' => 95000.00, 'nivel_actual_litros' => 74200.00,
        'densidad_estandar_kg_l' => 0.8040, 'lote_activo' => 'LOTE-JET-26B-09',
        'temperatura_c' => 15.2, 'ultima_inspeccion_calidad' => '2026-11-10', 'estado' => 'operativo',
        'precio_litro_usd' => 1.480
    ],
    [
        'id' => 2, 'codigo_tanque' => 'TK-JET-02', 'tipo_combustible' => 'JET A-1',
        'capacidad_litros' => 95000.00, 'nivel_actual_litros' => 88600.00,
        'densidad_estandar_kg_l' => 0.8035, 'lote_activo' => 'LOTE-JET-26B-10',
        'temperatura_c' => 15.0, 'ultima_inspeccion_calidad' => '2026-11-12', 'estado' => 'operativo',
        'precio_litro_usd' => 1.480
    ],
    [
        'id' => 3, 'codigo_tanque' => 'TK-AVGAS-01', 'tipo_combustible' => 'AVGAS 100LL',
        'capacidad_litros' => 35000.00, 'nivel_actual_litros' => 26800.00,
        'densidad_estandar_kg_l' => 0.7180, 'lote_activo' => 'LOTE-AVG-26A-04',
        'temperatura_c' => 16.0, 'ultima_inspeccion_calidad' => '2026-11-08', 'estado' => 'operativo',
        'precio_litro_usd' => 2.150
    ]
];

$mock_despachos = [
    [
        'id' => 1, 'numero_remision' => 'FUEL-2026-0155', 'vuelo_id' => 2, 'ppr_numero' => 'PPR-2026-0882',
        'aeronave_id' => 2, 'matricula' => 'N750CX', 'modelo' => 'Citation X+',
        'tanque_id' => 1, 'codigo_tanque' => 'TK-JET-01', 'tipo_combustible' => 'JET A-1',
        'lote_numero' => 'LOTE-JET-26B-09', 'densidad_medida' => 0.8042, 'temperatura_c' => 16.5,
        'litros_despachados' => 4500.00, 'galones_us' => 1188.77, 'precio_por_litro_usd' => 1.480,
        'total_costo_usd' => 6660.00, 'operario_despachador' => 'Jorge Rivas',
        'firma_piloto' => 'Capt. Martin Sterling', 'fecha_hora' => '2026-11-13 17:10:00'
    ],
    [
        'id' => 2, 'numero_remision' => 'FUEL-2026-0154', 'vuelo_id' => 1, 'ppr_numero' => 'PPR-2026-0881',
        'aeronave_id' => 1, 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER',
        'tanque_id' => 1, 'codigo_tanque' => 'TK-JET-01', 'tipo_combustible' => 'JET A-1',
        'lote_numero' => 'LOTE-JET-26B-09', 'densidad_medida' => 0.8038, 'temperatura_c' => 17.0,
        'litros_despachados' => 7800.00, 'galones_us' => 2060.54, 'precio_por_litro_usd' => 1.480,
        'total_costo_usd' => 11544.00, 'operario_despachador' => 'Jorge Rivas',
        'firma_piloto' => 'Capt. David Hamilton', 'fecha_hora' => '2026-11-13 15:00:00'
    ]
];

$mock_gse = [
    [
        'id' => 1, 'codigo_equipo' => 'GPU-01', 'nombre' => 'Unidad de Poder Terrestre Houchin 90kVA (115V/400Hz)',
        'tipo' => 'GPU_ELECTRICA', 'horometro_horas' => 1420.5, 'estado' => 'en_uso',
        'aeronave_asignada' => 'N650GX', 'posicion' => 'RAMPA-01',
        'ubicacion_sector' => 'RAMPA-01 (N650GX)', 'ultimo_servicio' => '2026-10-25'
    ],
    [
        'id' => 2, 'codigo_equipo' => 'ASU-01', 'nombre' => 'Arrancador Neumático Guinault Turbina 200ppm',
        'tipo' => 'ASU_ARRANQUE', 'horometro_horas' => 640.2, 'estado' => 'disponible',
        'aeronave_asignada' => null, 'posicion' => 'Sector Técnico Central',
        'ubicacion_sector' => 'Sector Técnico Central', 'ultimo_servicio' => '2026-10-18'
    ],
    [
        'id' => 3, 'codigo_equipo' => 'ACU-01', 'nombre' => 'Unidad de Aire Acondicionado y Climatización Móvil',
        'tipo' => 'AIRE_ACONDICIONADO', 'horometro_horas' => 895.0, 'estado' => 'disponible',
        'aeronave_asignada' => null, 'posicion' => 'Bahía GSE Norte',
        'ubicacion_sector' => 'Bahía GSE Norte', 'ultimo_servicio' => '2026-11-01'
    ],
    [
        'id' => 4, 'codigo_equipo' => 'LAV-01', 'nombre' => 'Camión de Servicio Lavatorio & Aguas Servidas',
        'tipo' => 'SERVICIO_LAVATORIO', 'horometro_horas' => 512.4, 'estado' => 'en_uso',
        'aeronave_asignada' => 'N750CX', 'posicion' => 'RAMPA-02',
        'ubicacion_sector' => 'RAMPA-02 (N750CX)', 'ultimo_servicio' => '2026-11-04'
    ],
    [
        'id' => 5, 'codigo_equipo' => 'H2O-01', 'nombre' => 'Unidad Sanitizada de Agua Potable Aeronáutica',
        'tipo' => 'AGUA_POTABLE', 'horometro_horas' => 340.1, 'estado' => 'disponible',
        'aeronave_asignada' => null, 'posicion' => 'Estación de Servicios GSE',
        'ubicacion_sector' => 'Estación de Servicios GSE', 'ultimo_servicio' => '2026-11-08'
    ],
    [
        'id' => 6, 'codigo_equipo' => 'CLN-01', 'nombre' => 'Equipo de Limpieza, Sanitización & Detailing VIP',
        'tipo' => 'LIMPIEZA_CABINA', 'horometro_horas' => 220.0, 'estado' => 'disponible',
        'aeronave_asignada' => null, 'posicion' => 'FBO Central',
        'ubicacion_sector' => 'FBO Central', 'ultimo_servicio' => '2026-11-11'
    ]
];

$mock_mantenimiento = [
    [
        'id' => 1, 'aeronave_id' => 2, 'matricula' => 'N750CX', 'modelo' => 'Citation X+',
        'vuelo_id' => 2, 'ppr_numero' => 'PPR-2026-0882',
        'tipo_inspeccion' => 'RECARGA_OXIGENO', 'estado' => 'completado_cleared',
        'tecnico_licencia' => 'TMA-8841 Roberto Cruz', 'presion_oxigeno_psi' => 1850.0,
        'observaciones' => 'Presión estándar restablecida para vuelo transatlántico. Sellos y manómetros certificados.',
        'fecha_hora' => '2026-11-13 17:25:00'
    ],
    [
        'id' => 2, 'aeronave_id' => 1, 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER',
        'vuelo_id' => 1, 'ppr_numero' => 'PPR-2026-0881',
        'tipo_inspeccion' => 'WALKAROUND_PREVUELO', 'estado' => 'completado_cleared',
        'tecnico_licencia' => 'TMA-9102 Oscar Méndez', 'presion_oxigeno_psi' => null,
        'observaciones' => 'Inspección visual sin impactos por aves (birdstrike), trenes de aterrizaje y reversas OK.',
        'fecha_hora' => '2026-11-13 14:40:00'
    ],
    [
        'id' => 3, 'aeronave_id' => 4, 'matricula' => 'XA-FLY', 'modelo' => 'Falcon 8X',
        'vuelo_id' => 4, 'ppr_numero' => 'PPR-2026-0884',
        'tipo_inspeccion' => 'NITROGENO_NEUMATICOS', 'estado' => 'programado',
        'tecnico_licencia' => 'TMA-7731 Carlos Vega', 'presion_oxigeno_psi' => null,
        'observaciones' => 'Chequeo de presiones en tren principal antes de salida hacia TNCM.',
        'fecha_hora' => '2026-11-13 19:30:00'
    ]
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = ($method === 'POST') ? ($_POST['action'] ?? '') : ($_GET['action'] ?? '');

// Soporte para JSON body en POST
if ($method === 'POST' && $action === '') {
    $raw_body = file_get_contents('php://input');
    $body = json_decode($raw_body, true) ?? [];
    $action = trim((string)($body['action'] ?? ''));
    $_POST = array_merge($_POST, $body);
}

try {
    // =========================================================================
    // ACCIONES GET
    // =========================================================================
    if ($method === 'GET') {
        
        // ---- listar_tanques -------------------------------------------------
        if ($action === 'listar_tanques') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_tanques, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("SELECT * FROM tanques_combustible ORDER BY id ASC");
            $tanques = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $tanques]);
            exit;
        }

        // ---- listar_despachos -----------------------------------------------
        if ($action === 'listar_despachos') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_despachos, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("
                SELECT d.*, a.matricula, a.modelo, v.ppr_numero, t.codigo_tanque
                FROM despachos_combustible d
                JOIN aeronaves a ON d.aeronave_id = a.id
                LEFT JOIN vuelos v ON d.vuelo_id = v.id
                LEFT JOIN tanques_combustible t ON d.tanque_id = t.id
                ORDER BY d.id DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // ---- listar_gse -----------------------------------------------------
        if ($action === 'listar_gse') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_gse, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("SELECT * FROM equipos_gse ORDER BY id ASC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // ---- listar_mantenimiento -------------------------------------------
        if ($action === 'listar_mantenimiento') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_mantenimiento, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("
                SELECT m.*, a.matricula, a.modelo, v.ppr_numero
                FROM mantenimiento_linea m
                JOIN aeronaves a ON m.aeronave_id = a.id
                LEFT JOIN vuelos v ON m.vuelo_id = v.id
                ORDER BY m.id DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // ---- listar_vuelos_activos ------------------------------------------
        if ($action === 'listar_vuelos_activos') {
            if (!$has_db) {
                $mock_vuelos = [
                    ['id' => 1, 'ppr_numero' => 'PPR-2026-0881', 'aeronave_id' => 1, 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'posicion' => 'RAMPA-01'],
                    ['id' => 2, 'ppr_numero' => 'PPR-2026-0882', 'aeronave_id' => 2, 'matricula' => 'N750CX', 'modelo' => 'Citation X+', 'posicion' => 'RAMPA-02'],
                    ['id' => 4, 'ppr_numero' => 'PPR-2026-0884', 'aeronave_id' => 4, 'matricula' => 'XA-FLY', 'modelo' => 'Falcon 8X', 'posicion' => 'RAMPA-03']
                ];
                echo json_encode(['success' => true, 'data' => $mock_vuelos, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("
                SELECT v.id, v.ppr_numero, v.aeronave_id, a.matricula, a.modelo, p.codigo_posicion AS posicion
                FROM vuelos v
                JOIN aeronaves a ON v.aeronave_id = a.id
                LEFT JOIN posiciones_rampa p ON v.posicion_rampa_id = p.id
                WHERE v.estado_vuelo IN ('PROGRAMADO', 'EN_VUELO', 'EN_RAMPA', 'ATERRIZADO')
                ORDER BY v.id DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // Acción GET no reconocida
        echo json_encode(['success' => false, 'error' => "Acción GET '{$action}' no reconocida."]);
        exit;
    }

    // =========================================================================
    // ACCIONES POST
    // =========================================================================
    if ($method === 'POST') {

        // ---- registrar_despacho ---------------------------------------------
        if ($action === 'registrar_despacho') {
            $vuelo_id          = !empty($_POST['vuelo_id']) ? (int)$_POST['vuelo_id'] : null;
            $aeronave_id       = (int)($_POST['aeronave_id'] ?? 0);
            $tanque_id         = (int)($_POST['tanque_id'] ?? 1);
            $tipo_combustible  = trim($_POST['tipo_combustible'] ?? 'JET A-1');
            $lote_numero       = trim($_POST['lote_numero'] ?? 'LOTE-JET-26B-09');
            $densidad_medida   = (float)($_POST['densidad_medida'] ?? 0.8040);
            $temperatura_c     = (float)($_POST['temperatura_c'] ?? 15.0);
            $litros            = (float)($_POST['litros_despachados'] ?? 0);
            $galones           = (float)($_POST['galones_us'] ?? 0);
            $precio_litro      = (float)($_POST['precio_por_litro_usd'] ?? 1.48);
            $total_usd         = (float)($_POST['total_costo_usd'] ?? ($litros * $precio_litro));
            $operario          = trim($_POST['operario_despachador'] ?? 'Operador Rampa');
            $firma_piloto      = trim($_POST['firma_piloto'] ?? 'Capitán al mando');
            $fecha_hora        = date('Y-m-d H:i:s');

            // Conversión recíproca si falta uno de los dos
            if ($litros <= 0 && $galones > 0) {
                $litros = round($galones * 3.78541, 2);
            } elseif ($galones <= 0 && $litros > 0) {
                $galones = round($litros / 3.78541, 2);
            }

            if ($litros <= 0) {
                echo json_encode(['success' => false, 'error' => 'La cantidad de combustible debe ser mayor a 0.']);
                exit;
            }

            // Generar número de remisión
            $year = date('Y');
            $remision = 'FUEL-' . $year . '-' . str_pad((string)rand(100, 9999), 4, '0', STR_PAD_LEFT);

            if (!$has_db) {
                echo json_encode([
                    'success' => true,
                    'numero_remision' => $remision,
                    'litros' => $litros,
                    'galones' => $galones,
                    'total_usd' => $total_usd,
                    'simulado' => true
                ]);
                exit;
            }

            $pdo->beginTransaction();
            try {
                $stmtIns = $pdo->prepare("
                    INSERT INTO despachos_combustible 
                        (numero_remision, vuelo_id, aeronave_id, tanque_id, tipo_combustible,
                         lote_numero, densidad_medida, temperatura_c, litros_despachados,
                         galones_us, precio_por_litro_usd, total_costo_usd, operario_despachador,
                         firma_piloto, fecha_hora)
                    VALUES 
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmtIns->execute([
                    $remision, $vuelo_id, $aeronave_id, $tanque_id, $tipo_combustible,
                    $lote_numero, $densidad_medida, $temperatura_c, $litros,
                    $galones, $precio_litro, $total_usd, $operario,
                    $firma_piloto, $fecha_hora
                ]);

                // Descontar combustible del tanque
                $stmtT = $pdo->prepare("
                    UPDATE tanques_combustible 
                    SET nivel_actual_litros = GREATEST(0, nivel_actual_litros - ?) 
                    WHERE id = ?
                ");
                $stmtT->execute([$litros, $tanque_id]);

                $pdo->commit();
                echo json_encode([
                    'success' => true,
                    'id' => (int)$pdo->lastInsertId(),
                    'numero_remision' => $remision,
                    'total_usd' => $total_usd
                ]);
                exit;
            } catch (\Exception $e) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error al guardar despacho: ' . $e->getMessage()]);
                exit;
            }
        }

        // ---- solicitar_gse --------------------------------------------------
        if ($action === 'solicitar_gse') {
            $equipo_id = (int)($_POST['equipo_id'] ?? 0);
            $vuelo_id  = (int)($_POST['vuelo_id'] ?? 0);
            $aeronave  = trim($_POST['aeronave_matricula'] ?? 'Aeronave en Rampa');
            $posicion  = trim($_POST['posicion_rampa'] ?? 'Rampa FBO');

            if ($equipo_id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Equipo GSE inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("
                UPDATE equipos_gse 
                SET estado = 'en_uso', 
                    ubicacion_sector = CONCAT(?, ' (', ?, ')')
                WHERE id = ?
            ");
            $stmt->execute([$posicion, $aeronave, $equipo_id]);
            echo json_encode(['success' => true]);
            exit;
        }

        // ---- liberar_gse ----------------------------------------------------
        if ($action === 'liberar_gse') {
            $equipo_id = (int)($_POST['equipo_id'] ?? 0);
            $horas_uso = (float)($_POST['horas_uso'] ?? 1.0);

            if ($equipo_id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Equipo GSE inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("
                UPDATE equipos_gse 
                SET estado = 'disponible', 
                    horometro_horas = horometro_horas + ?,
                    ubicacion_sector = 'Estación Central GSE'
                WHERE id = ?
            ");
            $stmt->execute([$horas_uso, $equipo_id]);
            echo json_encode(['success' => true]);
            exit;
        }

        // ---- registrar_mantenimiento ----------------------------------------
        if ($action === 'registrar_mantenimiento') {
            $aeronave_id       = (int)($_POST['aeronave_id'] ?? 0);
            $vuelo_id          = !empty($_POST['vuelo_id']) ? (int)$_POST['vuelo_id'] : null;
            $tipo_inspeccion   = trim($_POST['tipo_inspeccion'] ?? 'WALKAROUND_PREVUELO');
            $tecnico_licencia  = trim($_POST['tecnico_licencia'] ?? 'TMA-CERTIFICADO');
            $presion_oxigeno   = !empty($_POST['presion_oxigeno_psi']) ? (float)$_POST['presion_oxigeno_psi'] : null;
            $observaciones     = trim($_POST['observaciones'] ?? 'Inspección prevuelo sin novedades.');
            $estado            = trim($_POST['estado'] ?? 'completado_cleared');
            $fecha_hora        = date('Y-m-d H:i:s');

            if ($aeronave_id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Aeronave no seleccionada.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO mantenimiento_linea 
                    (aeronave_id, vuelo_id, tipo_inspeccion, estado, tecnico_licencia,
                     presion_oxigeno_psi, observaciones, fecha_hora)
                VALUES 
                    (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $aeronave_id, $vuelo_id, $tipo_inspeccion, $estado, $tecnico_licencia,
                $presion_oxigeno, $observaciones, $fecha_hora
            ]);

            echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
            exit;
        }

        // ---- actualizar_estado_mantenimiento --------------------------------
        if ($action === 'actualizar_estado_mantenimiento') {
            $id     = (int)($_POST['id'] ?? 0);
            $estado = trim($_POST['estado'] ?? 'completado_cleared');

            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'ID de registro inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE mantenimiento_linea SET estado = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);
            echo json_encode(['success' => true]);
            exit;
        }

        echo json_encode(['success' => false, 'error' => "Acción POST '{$action}' no reconocida."]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Método HTTP no soportado.']);
} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Error BD: ' . $e->getMessage()]);
} catch (\Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
}
