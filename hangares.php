<?php
/**
 * ============================================================================
 * JETGATE: API REST — Módulo de Hangares
 * Gestión de Hangares, Contratos, Towing y Compatibilidad
 * ============================================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$has_db = isset($pdo) && $pdo !== null;

// Datasets de respaldo para demostración inmediata
$mock_hangares = [
    ['id' => 1, 'codigo_hangar' => 'HNG-ALPHA', 'nombre' => 'Hangar Alpha (Presidencial Ultra-Long)', 'largo_m' => 65.00, 'envergadura_max_m' => 48.00, 'altura_puerta_m' => 12.50, 'mtow_max_kg' => 60000.00, 'capacidad_max_aeronaves' => 3, 'ocupacion_actual' => 1, 'tarifa_diaria_base' => 950.00, 'estado' => 'operativo'],
    ['id' => 2, 'codigo_hangar' => 'HNG-BRAVO', 'nombre' => 'Hangar Bravo (Mantenimiento & Heavy Jets)', 'largo_m' => 55.00, 'envergadura_max_m' => 38.00, 'altura_puerta_m' => 10.00, 'mtow_max_kg' => 45000.00, 'capacidad_max_aeronaves' => 4, 'ocupacion_actual' => 1, 'tarifa_diaria_base' => 750.00, 'estado' => 'operativo'],
    ['id' => 3, 'codigo_hangar' => 'HNG-CHARLIE', 'nombre' => 'Hangar Charlie (Super Mid-Size & Ligeros)', 'largo_m' => 42.00, 'envergadura_max_m' => 26.00, 'altura_puerta_m' => 7.50, 'mtow_max_kg' => 25000.00, 'capacidad_max_aeronaves' => 5, 'ocupacion_actual' => 2, 'tarifa_diaria_base' => 500.00, 'estado' => 'operativo'],
];

$mock_aeronaves_hangar = [
    ['hangar_id' => 1, 'codigo_hangar' => 'HNG-ALPHA', 'nombre_hangar' => 'Hangar Alpha (Presidencial Ultra-Long)', 'aeronave_id' => 1, 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'fabricante' => 'Gulfstream Aerospace', 'envergadura_m' => 30.36, 'longitud_m' => 30.41, 'mtow_kg' => 45200.00, 'fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-17', 'estado_contrato' => 'activo'],
    ['hangar_id' => 3, 'codigo_hangar' => 'HNG-CHARLIE', 'nombre_hangar' => 'Hangar Charlie (Super Mid-Size & Ligeros)', 'aeronave_id' => 3, 'matricula' => 'LV-BZD', 'modelo' => 'Learjet 75', 'fabricante' => 'Bombardier Aerospace', 'envergadura_m' => 15.51, 'longitud_m' => 17.56, 'mtow_kg' => 9752.00, 'fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-30', 'estado_contrato' => 'activo'],
    ['hangar_id' => 2, 'codigo_hangar' => 'HNG-BRAVO', 'nombre_hangar' => 'Hangar Bravo (Mantenimiento & Heavy Jets)', 'aeronave_id' => 6, 'matricula' => 'XB-JET', 'modelo' => 'Pilatus PC-24', 'fabricante' => 'Pilatus Aircraft', 'envergadura_m' => 17.00, 'longitud_m' => 16.85, 'mtow_kg' => 8300.00, 'fecha_inicio' => '2026-11-05', 'fecha_fin' => '2026-11-20', 'estado_contrato' => 'activo']
];

$mock_towing = [
    ['id' => 1, 'codigo_orden' => 'TOW-2026-0041', 'aeronave_id' => 3, 'vuelo_id' => 3, 'origen_tipo' => 'RAMPA', 'origen_nombre' => 'RAMPA-03', 'destino_tipo' => 'HANGAR', 'destino_nombre' => 'HNG-CHARLIE Bahía 2', 'fecha_hora_programada' => '2026-11-12 19:00:00', 'fecha_hora_ejecucion' => '2026-11-12 19:15:00', 'operario_responsable' => 'Marcos Salcedo', 'equipo_tractor' => 'Tractor Schopf F110', 'estado' => 'completada', 'matricula' => 'LV-BZD', 'modelo' => 'Learjet 75'],
    ['id' => 2, 'codigo_orden' => 'TOW-2026-0042', 'aeronave_id' => 1, 'vuelo_id' => 1, 'origen_tipo' => 'RAMPA', 'origen_nombre' => 'RAMPA-01', 'destino_tipo' => 'HANGAR', 'destino_nombre' => 'HNG-ALPHA Bahía 1', 'fecha_hora_programada' => '2026-11-13 21:00:00', 'fecha_hora_ejecucion' => null, 'operario_responsable' => 'Marcos Salcedo', 'equipo_tractor' => 'Tractor Goldhofer AST-2P', 'estado' => 'pendiente', 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER']
];

$mock_contratos = [
    ['id' => 1, 'codigo_hangar' => 'HNG-CHARLIE', 'nombre_hangar' => 'Hangar Charlie (Super Mid-Size & Ligeros)', 'matricula' => 'LV-BZD', 'modelo' => 'Learjet 75', 'cliente_nombre' => 'Sur Aviation Corp S.A.', 'fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-30', 'tipo_periodo' => 'MENSUAL', 'tarifa_acordada_usd' => 9500.00, 'estado_contrato' => 'activo'],
    ['id' => 2, 'codigo_hangar' => 'HNG-ALPHA', 'nombre_hangar' => 'Hangar Alpha (Presidencial Ultra-Long)', 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'cliente_nombre' => 'AeroGlobal Executive Jets LLC', 'fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-17', 'tipo_periodo' => 'DIARIO', 'tarifa_acordada_usd' => 5700.00, 'estado_contrato' => 'activo']
];

$mock_tractores = [
    ['id' => 3, 'codigo_equipo' => 'TOW-01', 'nombre' => 'Tractor Goldhofer AST-2P Towbarless', 'tipo' => 'TRACTOR_TOWBARLESS', 'horometro_horas' => 2890.0, 'estado' => 'disponible', 'ubicacion_sector' => 'Hangar Alpha Estación GSE'],
    ['id' => 4, 'codigo_equipo' => 'TOW-02', 'nombre' => 'Tractor Schopf F110 Heavy Tow', 'tipo' => 'TRACTOR_TOWBARLESS', 'horometro_horas' => 1540.2, 'estado' => 'disponible', 'ubicacion_sector' => 'Rampa Central GSE']
];

$mock_aeronaves_all = [
    ['id' => 1, 'matricula' => 'N650GX', 'modelo' => 'Gulfstream G650ER', 'fabricante' => 'Gulfstream Aerospace', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 45200.00, 'envergadura_m' => 30.36, 'longitud_m' => 30.41, 'estado' => 'en_rampa'],
    ['id' => 2, 'matricula' => 'N750CX', 'modelo' => 'Citation X+', 'fabricante' => 'Cessna Textron', 'categoria' => 'Super Mid-Size', 'mtow_kg' => 16601.00, 'envergadura_m' => 19.48, 'longitud_m' => 22.05, 'estado' => 'en_rampa'],
    ['id' => 3, 'matricula' => 'LV-BZD', 'modelo' => 'Learjet 75', 'fabricante' => 'Bombardier', 'categoria' => 'Light Jet', 'mtow_kg' => 9752.00, 'envergadura_m' => 15.51, 'longitud_m' => 17.56, 'estado' => 'en_hangar'],
    ['id' => 4, 'matricula' => 'XA-FLY', 'modelo' => 'Falcon 8X', 'fabricante' => 'Dassault Aviation', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 33113.00, 'envergadura_m' => 26.29, 'longitud_m' => 24.46, 'estado' => 'operativo'],
    ['id' => 5, 'matricula' => 'HP-9901', 'modelo' => 'Global 7500', 'fabricante' => 'Bombardier', 'categoria' => 'Ultra-Long Range', 'mtow_kg' => 52096.00, 'envergadura_m' => 31.70, 'longitud_m' => 33.80, 'estado' => 'operativo'],
    ['id' => 6, 'matricula' => 'XB-JET', 'modelo' => 'PC-24 Super Versatile', 'fabricante' => 'Pilatus Aircraft', 'categoria' => 'Light Jet', 'mtow_kg' => 8300.00, 'envergadura_m' => 17.00, 'longitud_m' => 16.85, 'estado' => 'en_hangar']
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = ($method === 'POST') ? ($_POST['action'] ?? '') : ($_GET['action'] ?? '');

try {
    // =========================================================================
    // GET ACTIONS
    // =========================================================================
    if ($method === 'GET') {

        // ---- listar_hangares ------------------------------------------------
        if ($action === 'listar_hangares') {
            if (!$has_db) {
                echo json_encode($mock_hangares);
                exit;
            }
            $stmt = $pdo->query("
                SELECT id, codigo_hangar, nombre, largo_m, envergadura_max_m,
                       altura_puerta_m, mtow_max_kg, capacidad_max_aeronaves,
                       ocupacion_actual, tarifa_diaria_base, estado
                FROM hangares
                ORDER BY codigo_hangar ASC
            ");
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // ---- listar_aeronaves_en_hangar -------------------------------------
        if ($action === 'listar_aeronaves_en_hangar') {
            if (!$has_db) {
                echo json_encode($mock_aeronaves_hangar);
                exit;
            }
            $stmt = $pdo->query("
                SELECT
                    h.id            AS hangar_id,
                    h.codigo_hangar,
                    h.nombre        AS nombre_hangar,
                    a.id            AS aeronave_id,
                    a.matricula,
                    a.modelo,
                    a.fabricante,
                    a.envergadura_m,
                    a.longitud_m,
                    a.mtow_kg,
                    c.fecha_inicio,
                    c.fecha_fin,
                    c.estado        AS estado_contrato
                FROM contratos_hangar c
                INNER JOIN hangares   h ON h.id = c.hangar_id
                INNER JOIN aeronaves  a ON a.id = c.aeronave_id
                WHERE c.estado = 'activo'
                ORDER BY h.codigo_hangar, a.matricula
            ");
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // ---- listar_towing --------------------------------------------------
        if ($action === 'listar_towing') {
            if (!$has_db) {
                echo json_encode($mock_towing);
                exit;
            }
            $stmt = $pdo->query("
                SELECT
                    r.*,
                    a.matricula,
                    a.modelo
                FROM ordenes_remolque r
                INNER JOIN aeronaves a ON a.id = r.aeronave_id
                ORDER BY r.fecha_hora_programada DESC
            ");
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // ---- listar_contratos -----------------------------------------------
        if ($action === 'listar_contratos') {
            if (!$has_db) {
                echo json_encode($mock_contratos);
                exit;
            }
            $stmt = $pdo->query("
                SELECT
                    c.id,
                    h.codigo_hangar,
                    h.nombre        AS nombre_hangar,
                    a.matricula,
                    a.modelo,
                    c.cliente_nombre,
                    c.fecha_inicio,
                    c.fecha_fin,
                    c.tipo_periodo,
                    c.tarifa_acordada_usd,
                    c.estado        AS estado_contrato
                FROM contratos_hangar c
                INNER JOIN hangares  h ON h.id = c.hangar_id
                INNER JOIN aeronaves a ON a.id = c.aeronave_id
                ORDER BY c.fecha_inicio DESC
            ");
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // ---- validar_aeronave_hangar ----------------------------------------
        if ($action === 'validar_aeronave_hangar') {
            $aeronave_id = (int)($_GET['aeronave_id'] ?? 0);
            $hangar_id   = (int)($_GET['hangar_id']   ?? 0);

            if ($aeronave_id <= 0 || $hangar_id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Parámetros inválidos']);
                exit;
            }

            if (!$has_db) {
                $a = null;
                $h = null;
                foreach ($mock_aeronaves_all as $item) {
                    if ($item['id'] === $aeronave_id) { $a = $item; break; }
                }
                foreach ($mock_hangares as $item) {
                    if ($item['id'] === $hangar_id) { $h = $item; break; }
                }
            } else {
                $stmtA = $pdo->prepare("SELECT envergadura_m, longitud_m, mtow_kg FROM aeronaves WHERE id = ?");
                $stmtA->execute([$aeronave_id]);
                $a = $stmtA->fetch();

                $stmtH = $pdo->prepare("SELECT envergadura_max_m, largo_m, mtow_max_kg FROM hangares WHERE id = ?");
                $stmtH->execute([$hangar_id]);
                $h = $stmtH->fetch();
            }

            if (!$a || !$h) {
                echo json_encode(['success' => false, 'error' => 'Aeronave o hangar no encontrado']);
                exit;
            }

            $pct_env  = round((float)$a['envergadura_m'] / (float)$h['envergadura_max_m'] * 100, 2);
            $pct_long = round((float)$a['longitud_m']    / (float)$h['largo_m']           * 100, 2);
            $pct_mtow = round((float)$a['mtow_kg']       / (float)$h['mtow_max_kg']       * 100, 2);

            $cabe = ($pct_env <= 100 && $pct_long <= 100 && $pct_mtow <= 100);

            echo json_encode([
                'cabe'    => $cabe,
                'detalles' => [
                    'envergadura' => [
                        'valor'      => (float)$a['envergadura_m'],
                        'maximo'     => (float)$h['envergadura_max_m'],
                        'porcentaje' => $pct_env,
                        'ok'         => $pct_env <= 100,
                    ],
                    'longitud' => [
                        'valor'      => (float)$a['longitud_m'],
                        'maximo'     => (float)$h['largo_m'],
                        'porcentaje' => $pct_long,
                        'ok'         => $pct_long <= 100,
                    ],
                    'mtow' => [
                        'valor'      => (float)$a['mtow_kg'],
                        'maximo'     => (float)$h['mtow_max_kg'],
                        'porcentaje' => $pct_mtow,
                        'ok'         => $pct_mtow <= 100,
                    ],
                ],
            ]);
            exit;
        }

        // ---- listar_equipos_tractor -----------------------------------------
        if ($action === 'listar_equipos_tractor') {
            if (!$has_db) {
                echo json_encode($mock_tractores);
                exit;
            }
            $stmt = $pdo->prepare("SELECT * FROM equipos_gse WHERE tipo = 'TRACTOR_TOWBARLESS' ORDER BY codigo_equipo ASC");
            $stmt->execute();
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // ---- listar_aeronaves_disponibles -----------------------------------
        if ($action === 'listar_aeronaves_disponibles') {
            if (!$has_db) {
                echo json_encode($mock_aeronaves_all);
                exit;
            }
            $stmt = $pdo->prepare("
                SELECT id, matricula, modelo, fabricante, mtow_kg, envergadura_m, estado
                FROM aeronaves
                WHERE estado IN ('en_rampa', 'operativo', 'en_hangar')
                ORDER BY matricula ASC
            ");
            $stmt->execute();
            echo json_encode($stmt->fetchAll());
            exit;
        }

        // ---- listar_aeronaves (todas) ----------------------------------------
        if ($action === 'listar_aeronaves') {
            if (!$has_db) {
                echo json_encode($mock_aeronaves_all);
                exit;
            }
            $stmt = $pdo->query("
                SELECT id, matricula, modelo, fabricante, categoria, mtow_kg, envergadura_m, longitud_m, estado
                FROM aeronaves ORDER BY matricula ASC
            ");
            echo json_encode($stmt->fetchAll());
            exit;
        }

        echo json_encode(['success' => false, 'error' => "Acción GET desconocida: $action"]);
        exit;
    }

    // =========================================================================
    // POST ACTIONS
    // =========================================================================
    if ($method === 'POST') {

        // ---- crear_towing ---------------------------------------------------
        if ($action === 'crear_towing') {
            $aeronave_id          = (int)($_POST['aeronave_id'] ?? 0);
            $vuelo_id             = !empty($_POST['vuelo_id']) ? (int)$_POST['vuelo_id'] : null;
            $origen_tipo          = $_POST['origen_tipo']          ?? '';
            $origen_nombre        = $_POST['origen_nombre']        ?? '';
            $destino_tipo         = $_POST['destino_tipo']         ?? '';
            $destino_nombre       = $_POST['destino_nombre']       ?? '';
            $fecha_hora_prog      = $_POST['fecha_hora_programada'] ?? '';
            $operario             = $_POST['operario_responsable'] ?? '';
            $equipo_tractor       = $_POST['equipo_tractor']       ?? '';

            if (!$has_db) {
                // Simulación con verificación de conflicto si se usa tractor en uso
                if ($equipo_tractor === 'TRACTOR_OCUPADO') {
                    echo json_encode(['success' => false, 'error' => 'Tractor en uso']);
                    exit;
                }
                echo json_encode(['success' => true, 'id' => 999, 'codigo_orden' => 'TOW-' . date('Y') . '-0043', 'simulado' => true]);
                exit;
            }

            // Verificar conflicto de tractor
            $stmtChk = $pdo->prepare("
                SELECT codigo_orden FROM ordenes_remolque
                WHERE equipo_tractor = ? AND estado IN ('pendiente', 'en_proceso')
                LIMIT 1
            ");
            $stmtChk->execute([$equipo_tractor]);
            $conflicto = $stmtChk->fetch();
            if ($conflicto) {
                echo json_encode(['success' => false, 'error' => 'Tractor en uso: orden ' . $conflicto['codigo_orden']]);
                exit;
            }

            // Generar código TOW-YYYY-NNNN
            $year = date('Y');
            $stmtMax = $pdo->query("SELECT COUNT(*) AS total FROM ordenes_remolque WHERE codigo_orden LIKE 'TOW-{$year}-%'");
            $rowMax = $stmtMax->fetch();
            $seq = str_pad((string)(((int)$rowMax['total']) + 1), 4, '0', STR_PAD_LEFT);
            $codigo_orden = "TOW-{$year}-{$seq}";

            $stmtIns = $pdo->prepare("
                INSERT INTO ordenes_remolque
                    (codigo_orden, aeronave_id, vuelo_id, origen_tipo, origen_nombre,
                     destino_tipo, destino_nombre, fecha_hora_programada,
                     operario_responsable, equipo_tractor, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')
            ");
            $stmtIns->execute([
                $codigo_orden, $aeronave_id, $vuelo_id, $origen_tipo, $origen_nombre,
                $destino_tipo, $destino_nombre, $fecha_hora_prog,
                $operario, $equipo_tractor,
            ]);

            echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'codigo_orden' => $codigo_orden]);
            exit;
        }

        // ---- actualizar_estado_towing ---------------------------------------
        if ($action === 'actualizar_estado_towing') {
            $id     = (int)($_POST['id']     ?? 0);
            $estado = $_POST['estado'] ?? '';
            $estados_validos = ['pendiente', 'en_proceso', 'completada', 'cancelada'];

            if (!in_array($estado, $estados_validos, true)) {
                echo json_encode(['success' => false, 'error' => 'Estado inválido']);
                exit;
            }

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmtUpd = $pdo->prepare("UPDATE ordenes_remolque SET estado = ? WHERE id = ?");
            $stmtUpd->execute([$estado, $id]);

            // Si completada → actualizar estado aeronave según destino
            if ($estado === 'completada') {
                $stmtRow = $pdo->prepare("SELECT aeronave_id, destino_tipo FROM ordenes_remolque WHERE id = ?");
                $stmtRow->execute([$id]);
                $row = $stmtRow->fetch();
                if ($row) {
                    $nuevo_estado_av = match ($row['destino_tipo']) {
                        'HANGAR' => 'en_hangar',
                        'RAMPA'  => 'en_rampa',
                        default  => 'operativo',
                    };
                    $stmtAv = $pdo->prepare("UPDATE aeronaves SET estado = ? WHERE id = ?");
                    $stmtAv->execute([$nuevo_estado_av, $row['aeronave_id']]);
                }
            }

            echo json_encode(['success' => true]);
            exit;
        }

        // ---- crear_contrato -------------------------------------------------
        if ($action === 'crear_contrato') {
            $hangar_id             = (int)($_POST['hangar_id']             ?? 0);
            $aeronave_id           = (int)($_POST['aeronave_id']           ?? 0);
            $cliente_nombre        = $_POST['cliente_nombre']        ?? '';
            $fecha_inicio          = $_POST['fecha_inicio']          ?? '';
            $fecha_fin             = $_POST['fecha_fin']             ?? '';
            $tipo_periodo          = $_POST['tipo_periodo']          ?? 'MENSUAL';
            $tarifa_acordada_usd   = (float)($_POST['tarifa_acordada_usd']   ?? 0);
            $condiciones_especiales = $_POST['condiciones_especiales'] ?? null;

            if (!$has_db) {
                echo json_encode(['success' => true, 'id' => 999, 'simulado' => true]);
                exit;
            }

            $stmtIns = $pdo->prepare("
                INSERT INTO contratos_hangar
                    (hangar_id, aeronave_id, cliente_nombre, fecha_inicio, fecha_fin,
                     tipo_periodo, tarifa_acordada_usd, condiciones_especiales, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo')
            ");
            $stmtIns->execute([
                $hangar_id, $aeronave_id, $cliente_nombre, $fecha_inicio, $fecha_fin,
                $tipo_periodo, $tarifa_acordada_usd, $condiciones_especiales,
            ]);
            $nuevo_id = (int)$pdo->lastInsertId();

            // Incrementar ocupacion_actual
            $pdo->prepare("UPDATE hangares SET ocupacion_actual = ocupacion_actual + 1 WHERE id = ?")->execute([$hangar_id]);
            // Poner aeronave en_hangar
            $pdo->prepare("UPDATE aeronaves SET estado = 'en_hangar' WHERE id = ?")->execute([$aeronave_id]);

            echo json_encode(['success' => true, 'id' => $nuevo_id]);
            exit;
        }

        // ---- finalizar_contrato ---------------------------------------------
        if ($action === 'finalizar_contrato') {
            $id = (int)($_POST['id'] ?? 0);

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmtRow = $pdo->prepare("SELECT hangar_id FROM contratos_hangar WHERE id = ?");
            $stmtRow->execute([$id]);
            $row = $stmtRow->fetch();

            $pdo->prepare("UPDATE contratos_hangar SET estado = 'finalizado' WHERE id = ?")->execute([$id]);

            if ($row) {
                $pdo->prepare("
                    UPDATE hangares SET ocupacion_actual = GREATEST(0, ocupacion_actual - 1) WHERE id = ?
                ")->execute([$row['hangar_id']]);
            }

            echo json_encode(['success' => true]);
            exit;
        }

        // ---- cancelar_contrato ----------------------------------------------
        if ($action === 'cancelar_contrato') {
            $id = (int)($_POST['id'] ?? 0);

            if (!$has_db) {
                echo json_encode(['success' => true, 'simulado' => true]);
                exit;
            }

            $stmtRow = $pdo->prepare("SELECT hangar_id, ocupacion_actual FROM contratos_hangar c JOIN hangares h ON h.id = c.hangar_id WHERE c.id = ?");
            $stmtRow->execute([$id]);
            $row = $stmtRow->fetch();

            $pdo->prepare("UPDATE contratos_hangar SET estado = 'cancelado' WHERE id = ?")->execute([$id]);

            if ($row && (int)$row['ocupacion_actual'] > 0) {
                $pdo->prepare("UPDATE hangares SET ocupacion_actual = GREATEST(0, ocupacion_actual - 1) WHERE id = ?")->execute([$row['hangar_id']]);
            }

            echo json_encode(['success' => true]);
            exit;
        }

        echo json_encode(['success' => false, 'error' => "Acción POST desconocida: $action"]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Método HTTP no soportado']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Error BD: ' . $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Error servidor: ' . $e->getMessage()]);
}
