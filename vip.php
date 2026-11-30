<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * API REST — Módulo 4: VIP, FBO, Tripulaciones & CIQ
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$has_db = isset($pdo) && $pdo !== null;

// Datasets de respaldo para funcionamiento autónomo e interactivo
$mock_salas = [
    [
        'id' => 1, 'codigo_sala' => 'LNG-ORO', 'nombre' => 'Salón Presidencial Golden Gate',
        'tipo' => 'PRESIDENCIAL_VIP', 'capacidad_max' => 16, 'estado' => 'ocupada',
        'tarifa_hora_usd' => 280.00,
        'amenidades' => 'Bar de cortesía privado, TV satelital, ducha de mármol, Wi-Fi satelital Starlink y check-in CIQ exclusivo.',
        'vuelo_asignado' => 'N650GX'
    ],
    [
        'id' => 2, 'codigo_sala' => 'LNG-PLATA', 'nombre' => 'Executive Flight Suite',
        'tipo' => 'EMPRESARIAL_SUITE', 'capacidad_max' => 10, 'estado' => 'disponible',
        'tarifa_hora_usd' => 160.00,
        'amenidades' => 'Mesa de conferencias ejecutiva, pantalla interactiva, espresso bar premium y zona de fumadores con cava.',
        'vuelo_asignado' => null
    ],
    [
        'id' => 3, 'codigo_sala' => 'CREW-01', 'nombre' => 'Pilot & Crew Snooze Pods Suite',
        'tipo' => 'CREW_SNOOZE_ROOM', 'capacidad_max' => 4, 'estado' => 'ocupada',
        'tarifa_hora_usd' => 75.00,
        'amenidades' => '4 cápsulas de descanso insonorizadas, camas reclinables, duchas con toallas calientes, cafetería y terminal de briefing.',
        'vuelo_asignado' => 'N750CX'
    ],
    [
        'id' => 4, 'codigo_sala' => 'CREW-02', 'nombre' => 'Captain Relax & Briefing Lounge',
        'tipo' => 'CREW_SNOOZE_ROOM', 'capacidad_max' => 6, 'estado' => 'disponible',
        'tarifa_hora_usd' => 75.00,
        'amenidades' => 'Sillones ergonómicos, terminal Jeppesen / ForeFlight, cafetera espresso y zona de silencio absoluto.',
        'vuelo_asignado' => null
    ]
];

$mock_reservas_vip = [
    [
        'id' => 1, 'codigo_reserva' => 'VIP-2026-0310', 'vuelo_id' => 1, 'ppr_numero' => 'PPR-2026-0881',
        'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'sala_id' => 1, 'sala_nombre' => 'Salón Presidencial Golden Gate',
        'cliente_nombre' => 'Delegación Corporativa AeroGlobal', 'pax_cantidad' => 6,
        'requiere_catering_vip' => 1, 'detalle_catering' => 'Menú Gourmet 6 tiempos: Langosta termidor, caviar Beluga, selección de quesos franceses y maridaje.',
        'requiere_limusina' => 1, 'detalle_transporte' => '2x Mercedes-Maybach S680 Blindaje VR9 a pie de escalerilla',
        'piezas_equipaje' => 11, 'equipaje_tags' => 'TAG-VIP-001 a TAG-VIP-011',
        'fecha_hora_inicio' => '2026-11-13 14:20:00', 'fecha_hora_fin' => '2026-11-13 18:00:00',
        'estado' => 'en_atencion'
    ],
    [
        'id' => 2, 'codigo_reserva' => 'VIP-2026-0311', 'vuelo_id' => 2, 'ppr_numero' => 'PPR-2026-0882',
        'matricula' => 'N750CX', 'modelo' => 'Citation X+', 'sala_id' => 2, 'sala_nombre' => 'Executive Flight Suite',
        'cliente_nombre' => 'Familia Sterling & Invitados', 'pax_cantidad' => 4,
        'requiere_catering_vip' => 1, 'detalle_catering' => 'Sushi Box Omakase Premium, frutas exóticas y champagne Dom Pérignon.',
        'requiere_limusina' => 1, 'detalle_transporte' => 'Cadillac Escalade ESV blindada a Terminal FBO',
        'piezas_equipaje' => 6, 'equipaje_tags' => 'TAG-VIP-012 a TAG-VIP-017',
        'fecha_hora_inicio' => '2026-11-13 16:45:00', 'fecha_hora_fin' => '2026-11-13 19:15:00',
        'estado' => 'confirmada'
    ]
];

$mock_tripulaciones = [
    [
        'id' => 1, 'vuelo_id' => 1, 'ppr_numero' => 'PPR-2026-0881', 'matricula' => 'N650GX',
        'tripulantes' => 'Capt. David Hamilton / F.O. Sarah Connor / Aux. Elena Vance',
        'tripulantes_cantidad' => 3,
        'snooze_room' => 'CREW-01 (Cápsula A & B)',
        'hotel_transporte' => 'Shuttle VIP a JW Marriott Luxury Hotel (Habitaciones Ejecutivas reservadas)',
        'hotel_reservado' => 1,
        'weather_briefing_ok' => 1,
        'weather_detalle' => 'METAR SVMI CAVOK 28°C / En ruta FL450 sin cizalladura / SIGMET despejado',
        'flight_plan_status' => 'AUTORIZADO_ATC',
        'hora_presentacion' => '2026-11-14 06:00:00'
    ],
    [
        'id' => 2, 'vuelo_id' => 2, 'ppr_numero' => 'PPR-2026-0882', 'matricula' => 'N750CX',
        'tripulantes' => 'Capt. Martin Sterling / F.O. Carlos Duarte',
        'tripulantes_cantidad' => 2,
        'snooze_room' => 'CREW-01 (Cápsula C & D)',
        'hotel_transporte' => 'Estadía corta en base FBO (Escala técnica 3 horas)',
        'hotel_reservado' => 0,
        'weather_briefing_ok' => 1,
        'weather_detalle' => 'METAR SAEZ VMC / Viento 120/12KT / QNH 1018',
        'flight_plan_status' => 'PRESENTADO_PENDIENTE',
        'hora_presentacion' => '2026-11-13 19:00:00'
    ]
];

$mock_ciq = [
    [
        'id' => 1, 'vuelo_id' => 1, 'ppr_numero' => 'PPR-2026-0881', 'matricula' => 'N650GX',
        'tipo_operacion' => 'LLEGADA INTERNACIONAL (KOPF -> SVMI)',
        'pasaportes' => 9, 'equipaje_piezas' => 11,
        'oficial_asignado' => 'Oficial Mayor R. Silva (Migración & Aduana)',
        'aduana_status' => 'aprobado_liberado', 'aduana_obs' => 'Declaración de valores y equipaje diplomático conforme.',
        'migracion_status' => 'aprobado_liberado', 'migracion_obs' => '9 pasaportes biométricos sellados sin alertas AVSEC.',
        'sanidad_status' => 'aprobado_liberado', 'sanidad_obs' => 'Declaración general de aeronave y certificado fitozoosanitario aprobado.',
        'estado_general' => 'aprobado_liberado', 'fecha' => '2026-11-13 14:35:00'
    ],
    [
        'id' => 2, 'vuelo_id' => 2, 'ppr_numero' => 'PPR-2026-0882', 'matricula' => 'N750CX',
        'tipo_operacion' => 'ESCALA TÉCNICA INTERNACIONAL (KMIA -> SAEZ)',
        'pasaportes' => 6, 'equipaje_piezas' => 6,
        'oficial_asignado' => 'Oficial E. Guzmán (Coordinación CIQ)',
        'aduana_status' => 'aprobado_liberado', 'aduana_obs' => 'Tránsito internacional sin desembarque de carga comercial.',
        'migracion_status' => 'en_revision', 'migracion_obs' => 'Revisión en curso de pasaportes de tripulación en tránsito.',
        'sanidad_status' => 'aprobado_liberado', 'sanidad_obs' => 'Inspección de catering libre de residuos de riesgo biológico.',
        'estado_general' => 'en_revision', 'fecha' => '2026-11-13 16:40:00'
    ],
    [
        'id' => 3, 'vuelo_id' => 4, 'ppr_numero' => 'PPR-2026-0884', 'matricula' => 'XA-FLY',
        'tipo_operacion' => 'LLEGADA INTERNACIONAL (MMMX -> TNCM)',
        'pasaportes' => 11, 'equipaje_piezas' => 14,
        'oficial_asignado' => 'Oficial de Guardia CIQ FBO',
        'aduana_status' => 'pendiente', 'aduana_obs' => 'Esperando arribo y despresurización de bodega.',
        'migracion_status' => 'pendiente', 'migracion_obs' => 'Manifiesto de pasajeros recibido vía ICAO.',
        'sanidad_status' => 'pendiente', 'sanidad_obs' => 'Desinsectación prevuelo programada.',
        'estado_general' => 'pendiente', 'fecha' => '2026-11-13 20:10:00'
    ]
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = ($method === 'POST') ? ($_POST['action'] ?? '') : ($_GET['action'] ?? '');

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

        // ---- listar_salas ---------------------------------------------------
        if ($action === 'listar_salas') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_salas, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("SELECT * FROM salas_lounge ORDER BY id ASC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // ---- listar_reservas_vip --------------------------------------------
        if ($action === 'listar_reservas_vip') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_reservas_vip, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("
                SELECT r.*, s.nombre AS sala_nombre, v.ppr_numero, a.matricula, a.modelo
                FROM reservas_fbo r
                LEFT JOIN salas_lounge s ON r.sala_id = s.id
                LEFT JOIN vuelos v ON r.vuelo_id = v.id
                LEFT JOIN aeronaves a ON v.aeronave_id = a.id
                ORDER BY r.id DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // ---- listar_tripulaciones -------------------------------------------
        if ($action === 'listar_tripulaciones') {
            // Devuelve las atenciones y briefings de tripulación
            echo json_encode(['success' => true, 'data' => $mock_tripulaciones]);
            exit;
        }

        // ---- listar_ciq -----------------------------------------------------
        if ($action === 'listar_ciq') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_ciq, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("
                SELECT c.*, a.matricula, a.modelo, v.ppr_numero, v.tipo_operacion,
                       c.estado_aprobacion AS estado_general
                FROM tramites_ciq c
                JOIN aeronaves a ON c.aeronave_id = a.id
                JOIN vuelos v ON c.vuelo_id = v.id
                ORDER BY c.id DESC
            ");
            $rows = $stmt->fetchAll();
            // Mapear estructura si es directo de DB
            $res = array_map(function($r) {
                return [
                    'id' => $r['id'],
                    'vuelo_id' => $r['vuelo_id'],
                    'ppr_numero' => $r['ppr_numero'],
                    'matricula' => $r['matricula'],
                    'tipo_operacion' => $r['tipo_operacion'],
                    'pasaportes' => (int)$r['cantidad_pasaportes_verificados'],
                    'equipaje_piezas' => (int)$r['equipaje_inspeccionado_piezas'],
                    'oficial_asignado' => $r['oficial_asignado'],
                    'aduana_status' => $r['estado_aprobacion'],
                    'migracion_status' => $r['estado_aprobacion'],
                    'sanidad_status' => $r['estado_aprobacion'],
                    'estado_general' => $r['estado_aprobacion'],
                    'fecha' => $r['fecha_tramite'],
                    'aduana_obs' => $r['observaciones'] ?? 'Conforme',
                    'migracion_obs' => $r['observaciones'] ?? 'Conforme',
                    'sanidad_obs' => $r['observaciones'] ?? 'Conforme'
                ];
            }, $rows);
            echo json_encode(['success' => true, 'data' => !empty($res) ? $res : $mock_ciq]);
            exit;
        }

        // ---- listar_vuelos_fbo ----------------------------------------------
        if ($action === 'listar_vuelos_fbo') {
            if (!$has_db) {
                $mock_vuelos = [
                    ['id' => 1, 'ppr_numero' => 'PPR-2026-0881', 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'pax' => 6, 'crew' => 3],
                    ['id' => 2, 'ppr_numero' => 'PPR-2026-0882', 'matricula' => 'N750CX', 'modelo' => 'Citation X+', 'pax' => 4, 'crew' => 2],
                    ['id' => 4, 'ppr_numero' => 'PPR-2026-0884', 'matricula' => 'XA-FLY', 'modelo' => 'Falcon 8X', 'pax' => 8, 'crew' => 3]
                ];
                echo json_encode(['success' => true, 'data' => $mock_vuelos]);
                exit;
            }
            $stmt = $pdo->query("
                SELECT v.id, v.ppr_numero, a.matricula, a.modelo, v.pasajeros_pax AS pax, v.tripulacion_crew AS crew
                FROM vuelos v
                JOIN aeronaves a ON v.aeronave_id = a.id
                ORDER BY v.id DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        echo json_encode(['success' => false, 'error' => "Acción GET '{$action}' no reconocida."]);
        exit;
    }

    // =========================================================================
    // ACCIONES POST
    // =========================================================================
    if ($method === 'POST') {

        // ---- crear_reserva_vip ----------------------------------------------
        if ($action === 'crear_reserva_vip') {
            $vuelo_id          = !empty($_POST['vuelo_id']) ? (int)$_POST['vuelo_id'] : null;
            $sala_id           = !empty($_POST['sala_id']) ? (int)$_POST['sala_id'] : null;
            $cliente_nombre    = trim($_POST['cliente_nombre'] ?? 'Pasajero VIP');
            $requiere_catering = !empty($_POST['requiere_catering_vip']) ? 1 : 0;
            $detalle_catering  = trim($_POST['detalle_catering'] ?? '');
            $requiere_limusina = !empty($_POST['requiere_limusina']) ? 1 : 0;
            $detalle_transp    = trim($_POST['detalle_transporte'] ?? '');
            $requiere_snooze   = !empty($_POST['requiere_snooze_room']) ? 1 : 0;
            $fecha_inicio      = $_POST['fecha_hora_inicio'] ?? date('Y-m-d H:i:s');
            $fecha_fin         = $_POST['fecha_hora_fin'] ?? date('Y-m-d H:i:s', strtotime('+3 hours'));

            $cod_reserva = 'VIP-' . date('Y') . '-' . str_pad((string)rand(100, 9999), 4, '0', STR_PAD_LEFT);

            if (!$has_db) {
                echo json_encode([
                    'success' => true,
                    'codigo_reserva' => $cod_reserva,
                    'simulado' => true
                ]);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO reservas_fbo
                    (codigo_reserva, vuelo_id, sala_id, cliente_nombre,
                     requiere_catering_vip, detalle_catering,
                     requiere_limusina, detalle_transporte,
                     requiere_snooze_room, fecha_hora_inicio, fecha_hora_fin, estado)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmada')
            ");
            $stmt->execute([
                $cod_reserva, $vuelo_id, $sala_id, $cliente_nombre,
                $requiere_catering, $detalle_catering,
                $requiere_limusina, $detalle_transp,
                $requiere_snooze, $fecha_inicio, $fecha_fin
            ]);

            // Si se reservó sala, actualizar a 'ocupada' o 'reservada'
            if ($sala_id) {
                $pdo->prepare("UPDATE salas_lounge SET estado = 'ocupada' WHERE id = ?")->execute([$sala_id]);
            }

            echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'codigo_reserva' => $cod_reserva]);
            exit;
        }

        // ---- actualizar_estado_reserva --------------------------------------
        if ($action === 'actualizar_estado_reserva') {
            $id     = (int)($_POST['id'] ?? 0);
            $estado = trim($_POST['estado'] ?? 'completada');

            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'ID inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE reservas_fbo SET estado = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);
            echo json_encode(['success' => true]);
            exit;
        }

        // ---- asignar_tripulacion --------------------------------------------
        if ($action === 'asignar_tripulacion') {
            // Simulación o registro de atención de tripulación
            echo json_encode(['success' => true, 'simulado' => true]);
            exit;
        }

        // ---- avanzar_etapa_ciq ----------------------------------------------
        if ($action === 'avanzar_etapa_ciq') {
            $id    = (int)($_POST['id'] ?? 0);
            $etapa = trim($_POST['etapa'] ?? 'aduana'); // aduana, migracion, sanidad o general
            $nuevo = trim($_POST['nuevo_estado'] ?? 'aprobado_liberado');

            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'ID inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'nuevo_estado' => $nuevo, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE tramites_ciq SET estado_aprobacion = ? WHERE id = ?");
            $stmt->execute([$nuevo, $id]);
            echo json_encode(['success' => true, 'nuevo_estado' => $nuevo]);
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
