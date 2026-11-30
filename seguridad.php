<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * API REST — Módulo 5: Seguridad AVSEC, Pases QR, Listas Negras & SMS
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$has_db = isset($pdo) && $pdo !== null;

// Datasets de respaldo para funcionamiento autónomo
$mock_pases = [
    [
        'id' => 1, 'codigo_pase' => 'PASS-2026-0901',
        'token_qr' => '7f8a9b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0',
        'nombre_completo' => 'Héctor Daniel Zambrano', 'documento_identidad' => 'ID-88392109',
        'empresa' => 'Blackstone VIP Chauffeurs', 'rol_acceso' => 'CHOFER_VIP',
        'placa_vehiculo' => 'VIP-889-CD', 'vuelo_relacionado_id' => 1, 'ppr_numero' => 'PPR-2026-0881',
        'matricula' => 'N650GX', 'zonas_autorizadas' => 'Punto Control Sur, Rampa FBO Gate 1',
        'valido_desde' => '2026-11-13 13:30:00', 'valido_hasta' => '2026-11-14 23:59:00',
        'estado' => 'ingresado', 'motivo_visita' => 'Recojo a pie de aeronave N650GX'
    ],
    [
        'id' => 2, 'codigo_pase' => 'PASS-2026-0902',
        'token_qr' => '1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e4f5a6b7c8d9e0f1a2',
        'nombre_completo' => 'Ing. Javier Arismendi', 'documento_identidad' => 'ID-45129901',
        'empresa' => 'Rolls-Royce Engine Support', 'rol_acceso' => 'MECANICO_EXTERNO',
        'placa_vehiculo' => 'ENG-441-MX', 'vuelo_relacionado_id' => 4, 'ppr_numero' => 'PPR-2026-0884',
        'matricula' => 'XA-FLY', 'zonas_autorizadas' => 'Hangar Bravo, Rampa 3, Taller GSE',
        'valido_desde' => '2026-11-13 18:00:00', 'valido_hasta' => '2026-11-15 12:00:00',
        'estado' => 'valido', 'motivo_visita' => 'Inspección de boroscopía y soporte de planta motriz'
    ],
    [
        'id' => 3, 'codigo_pase' => 'PASS-2026-0903',
        'token_qr' => '9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a5f4e3d2c1b0a9f8',
        'nombre_completo' => 'Sgt. Marcos Benítez', 'documento_identidad' => 'ID-77291033',
        'empresa' => 'Protección Diplomática Federal', 'rol_acceso' => 'ESCOLTA_ARMADA',
        'placa_vehiculo' => 'ARM-990-CD', 'vuelo_relacionado_id' => 1, 'ppr_numero' => 'PPR-2026-0881',
        'matricula' => 'N650GX', 'zonas_autorizadas' => 'Perímetro Rampa 1, Salón Oro',
        'valido_desde' => '2026-11-12 10:00:00', 'valido_hasta' => '2026-11-13 12:00:00',
        'estado' => 'expirado', 'motivo_visita' => 'Custodia de comitiva presidencial'
    ]
];

$mock_listas_negras = [
    [
        'id' => 1, 'tipo_entidad' => 'MATRICULA', 'identificador' => 'TG-BLOCKED',
        'nombre_alias' => 'Aeronave irregular no autorizada',
        'motivo_alerta' => 'Orden judicial internacional por embargo y sospecha de vuelo clandestino.',
        'nivel_alerta' => 'CRITICO_BLOQUEO', 'reportado_por' => 'Aeronáutica Civil / OACI',
        'activa' => 1, 'fecha_registro' => '2026-09-15 10:00:00'
    ],
    [
        'id' => 2, 'tipo_entidad' => 'CHOFER', 'identificador' => 'ID-99201044',
        'nombre_alias' => 'Gonzalo Valenzuela (Conductor)',
        'motivo_alerta' => 'Falsificación reiterada de credencial y maniobra no autorizada en calle de rodaje.',
        'nivel_alerta' => 'CRITICO_BLOQUEO', 'reportado_por' => 'Seguridad AVSEC JetGate',
        'activa' => 1, 'fecha_registro' => '2026-10-04 14:20:00'
    ],
    [
        'id' => 3, 'tipo_entidad' => 'VEHICULO_PLACA', 'identificador' => 'SUSP-772-XX',
        'nombre_alias' => 'Camioneta Pickup Negra sospechosa',
        'motivo_alerta' => 'Vehículo vinculado a intrusión en cerca perimetral exterior sector Norte.',
        'nivel_alerta' => 'ADVERTENCIA_INSPECCION', 'reportado_por' => 'Patrullaje AVSEC',
        'activa' => 1, 'fecha_registro' => '2026-11-01 08:30:00'
    ]
];

$mock_sms = [
    [
        'id' => 1, 'codigo_sms' => 'SMS-2026-0034', 'tipo_evento' => 'FOD_RAMPA',
        'gravedad' => 'MEDIA', 'lugar_ocurrencia' => 'Calle de Rodaje Bravo frente a Rampa 2',
        'descripcion_evento' => 'Se detectó tuerca metálica de 2 pulgadas sobre calle de rodaje antes del arribo del vuelo N750CX.',
        'accion_correctiva_inmediata' => 'Barrido magnético completado y retiro inmediato de residuo. Verificación sin daños en neumáticos.',
        'responsable_investigacion' => 'Ing. Manuel Fonseca (Jefe SMS)',
        'estado_resolucion' => 'CERRADO', 'fecha_reporte' => '2026-11-13 16:05:00'
    ],
    [
        'id' => 2, 'codigo_sms' => 'SMS-2026-0035', 'tipo_evento' => 'FALLA_EQUIPO_GSE',
        'gravedad' => 'BAJA', 'lugar_ocurrencia' => 'Sector Tanques de Combustible',
        'descripcion_evento' => 'Manguera de drenaje secundario con microfuga estática sin derrame al suelo.',
        'accion_correctiva_inmediata' => 'Equipo retirado a taller y reemplazo por unidad redundante certificada.',
        'responsable_investigacion' => 'Carlos Mendoza (Supervisor)',
        'estado_resolucion' => 'MITIGADO', 'fecha_reporte' => '2026-11-13 11:30:00'
    ],
    [
        'id' => 3, 'codigo_sms' => 'SMS-2026-0036', 'tipo_evento' => 'DERRAME_COMBUSTIBLE',
        'gravedad' => 'ALTA', 'lugar_ocurrencia' => 'Bahía de Hidrantes Rampa 4',
        'descripcion_evento' => 'Goteo de 3 litros de JET A-1 durante acople rápido con hidrante móvil.',
        'accion_correctiva_inmediata' => 'Aplicación inmediata de material absorbente biodegradable, acordonamiento y prueba de presión del sello.',
        'responsable_investigacion' => 'Sgt. Rodrigo Peña (Seguridad AVSEC)',
        'estado_resolucion' => 'EN_ANALISIS', 'fecha_reporte' => '2026-11-13 18:15:00'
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

        // ---- listar_pases ---------------------------------------------------
        if ($action === 'listar_pases') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_pases, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("
                SELECT p.*, v.ppr_numero, a.matricula
                FROM pases_acceso_qr p
                LEFT JOIN vuelos v ON p.vuelo_relacionado_id = v.id
                LEFT JOIN aeronaves a ON v.aeronave_id = a.id
                ORDER BY p.id DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // ---- obtener_pase ---------------------------------------------------
        if ($action === 'obtener_pase') {
            $codigo = trim($_GET['codigo'] ?? '');
            if (!$has_db) {
                $p = null;
                foreach ($mock_pases as $item) {
                    if ($item['codigo_pase'] === $codigo || $item['token_qr'] === $codigo) {
                        $p = $item;
                        break;
                    }
                }
                if ($p) {
                    echo json_encode(['success' => true, 'data' => $p, 'simulado' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Pase no encontrado']);
                }
                exit;
            }

            $stmt = $pdo->prepare("
                SELECT p.*, v.ppr_numero, a.matricula, a.modelo
                FROM pases_acceso_qr p
                LEFT JOIN vuelos v ON p.vuelo_relacionado_id = v.id
                LEFT JOIN aeronaves a ON v.aeronave_id = a.id
                WHERE p.codigo_pase = ? OR p.token_qr = ?
                LIMIT 1
            ");
            $stmt->execute([$codigo, $codigo]);
            $pase = $stmt->fetch();
            if ($pase) {
                echo json_encode(['success' => true, 'data' => $pase]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Pase no encontrado']);
            }
            exit;
        }

        // ---- listar_listas_negras -------------------------------------------
        if ($action === 'listar_listas_negras') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_listas_negras, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("SELECT * FROM listas_negras ORDER BY id DESC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            exit;
        }

        // ---- verificar_coincidencia -----------------------------------------
        if ($action === 'verificar_coincidencia') {
            $id_val = strtoupper(trim($_GET['identificador'] ?? ''));
            if ($id_val === '') {
                echo json_encode(['coincidencia' => false]);
                exit;
            }

            if (!$has_db) {
                $found = null;
                foreach ($mock_listas_negras as $item) {
                    if (strtoupper($item['identificador']) === $id_val && $item['activa']) {
                        $found = $item;
                        break;
                    }
                }
                if ($found) {
                    echo json_encode([
                        'coincidencia' => true,
                        'nivel' => $found['nivel_alerta'],
                        'motivo' => $found['motivo_alerta'],
                        'alias' => $found['nombre_alias']
                    ]);
                } else {
                    echo json_encode(['coincidencia' => false]);
                }
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM listas_negras WHERE UPPER(identificador) = ? AND activa = 1 LIMIT 1");
            $stmt->execute([$id_val]);
            $row = $stmt->fetch();
            if ($row) {
                echo json_encode([
                    'coincidencia' => true,
                    'nivel' => $row['nivel_alerta'],
                    'motivo' => $row['motivo_alerta'],
                    'alias' => $row['nombre_alias']
                ]);
            } else {
                echo json_encode(['coincidencia' => false]);
            }
            exit;
        }

        // ---- listar_sms -----------------------------------------------------
        if ($action === 'listar_sms') {
            if (!$has_db) {
                echo json_encode(['success' => true, 'data' => $mock_sms, 'simulado' => true]);
                exit;
            }
            $stmt = $pdo->query("SELECT * FROM auditoria_sms ORDER BY id DESC");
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

        // ---- crear_pase -----------------------------------------------------
        if ($action === 'crear_pase') {
            $nombre       = trim($_POST['nombre_completo'] ?? '');
            $documento    = trim($_POST['documento_identidad'] ?? '');
            $empresa      = trim($_POST['empresa'] ?? '');
            $rol          = trim($_POST['rol_acceso'] ?? 'CHOFER_VIP');
            $placa        = strtoupper(trim($_POST['placa_vehiculo'] ?? ''));
            $vuelo_id     = !empty($_POST['vuelo_relacionado_id']) ? (int)$_POST['vuelo_relacionado_id'] : null;
            $zonas        = trim($_POST['zonas_autorizadas'] ?? 'Rampa FBO, Puerta R2');
            $valido_desde = $_POST['valido_desde'] ?? date('Y-m-d H:i:s');
            $valido_hasta = $_POST['valido_hasta'] ?? date('Y-m-d H:i:s', strtotime('+8 hours'));
            $motivo       = trim($_POST['motivo_visita'] ?? 'Ingreso autorizado a plataforma');

            if ($nombre === '' || $documento === '') {
                echo json_encode(['success' => false, 'error' => 'Nombre y documento son obligatorios.']);
                exit;
            }

            $year = date('Y');
            $seq = str_pad((string)rand(100, 9999), 4, '0', STR_PAD_LEFT);
            $codigo_pase = "PASS-{$year}-{$seq}";
            $token_qr = bin2hex(random_bytes(32));

            if (!$has_db) {
                echo json_encode([
                    'success' => true,
                    'codigo_pase' => $codigo_pase,
                    'token_qr' => $token_qr,
                    'simulado' => true
                ]);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO pases_acceso_qr
                    (codigo_pase, token_qr, nombre_completo, documento_identidad, empresa,
                     rol_acceso, placa_vehiculo, vuelo_relacionado_id, zonas_autorizadas,
                     valido_desde, valido_hasta, estado, motivo_visita)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'valido', ?)
            ");
            $stmt->execute([
                $codigo_pase, $token_qr, $nombre, $documento, $empresa,
                $rol, $placa ?: null, $vuelo_id, $zonas,
                $valido_desde, $valido_hasta, $motivo
            ]);

            echo json_encode([
                'success' => true,
                'id' => (int)$pdo->lastInsertId(),
                'codigo_pase' => $codigo_pase,
                'token_qr' => $token_qr
            ]);
            exit;
        }

        // ---- cambiar_estado_pase --------------------------------------------
        if ($action === 'cambiar_estado_pase') {
            $id     = (int)($_POST['id'] ?? 0);
            $estado = trim($_POST['estado'] ?? 'valido');

            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'ID de pase inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE pases_acceso_qr SET estado = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);
            echo json_encode(['success' => true]);
            exit;
        }

        // ---- crear_lista_negra ----------------------------------------------
        if ($action === 'crear_lista_negra') {
            $tipo      = trim($_POST['tipo_entidad'] ?? 'MATRICULA');
            $ident     = strtoupper(trim($_POST['identificador'] ?? ''));
            $alias     = trim($_POST['nombre_alias'] ?? '');
            $motivo    = trim($_POST['motivo_alerta'] ?? '');
            $nivel     = trim($_POST['nivel_alerta'] ?? 'CRITICO_BLOQUEO');
            $reportado = trim($_POST['reportado_por'] ?? 'Seguridad AVSEC');
            $fecha     = date('Y-m-d H:i:s');

            if ($ident === '' || $motivo === '') {
                echo json_encode(['success' => false, 'error' => 'Identificador y motivo son obligatorios.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO listas_negras
                    (tipo_entidad, identificador, nombre_alias, motivo_alerta,
                     nivel_alerta, reportado_por, activa, fecha_registro)
                VALUES
                    (?, ?, ?, ?, ?, ?, 1, ?)
            ");
            $stmt->execute([$tipo, $ident, $alias, $motivo, $nivel, $reportado, $fecha]);
            echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
            exit;
        }

        // ---- eliminar_lista_negra -------------------------------------------
        if ($action === 'eliminar_lista_negra') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'ID inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM listas_negras WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }

        // ---- crear_reporte_sms ----------------------------------------------
        if ($action === 'crear_reporte_sms') {
            $tipo        = trim($_POST['tipo_evento'] ?? 'FOD_RAMPA');
            $gravedad    = trim($_POST['gravedad'] ?? 'MEDIA');
            $lugar       = trim($_POST['lugar_ocurrencia'] ?? 'Rampa Principal');
            $desc        = trim($_POST['descripcion_evento'] ?? '');
            $accion_corr = trim($_POST['accion_correctiva_inmediata'] ?? '');
            $responsable = trim($_POST['responsable_investigacion'] ?? 'Oficial SMS');
            $fecha       = date('Y-m-d H:i:s');

            $year = date('Y');
            $seq = str_pad((string)rand(10, 9999), 4, '0', STR_PAD_LEFT);
            $codigo_sms = "SMS-{$year}-{$seq}";

            if ($desc === '') {
                echo json_encode(['success' => false, 'error' => 'La descripción del evento es requerida.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'codigo_sms' => $codigo_sms, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO auditoria_sms
                    (codigo_sms, tipo_evento, gravedad, lugar_ocurrencia,
                     descripcion_evento, accion_correctiva_inmediata,
                     responsable_investigacion, estado_resolucion, fecha_reporte)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, 'ABIERTO', ?)
            ");
            $stmt->execute([
                $codigo_sms, $tipo, $gravedad, $lugar,
                $desc, $accion_corr, $responsable, $fecha
            ]);
            echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'codigo_sms' => $codigo_sms]);
            exit;
        }

        // ---- actualizar_estado_sms ------------------------------------------
        if ($action === 'actualizar_estado_sms') {
            $id     = (int)($_POST['id'] ?? 0);
            $estado = trim($_POST['estado_resolucion'] ?? 'MITIGADO');

            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'ID inválido.']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE auditoria_sms SET estado_resolucion = ? WHERE id = ?");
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
