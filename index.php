<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * Dashboard Principal de Mando (Command Center)
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$page_title = 'JetGate | Centro de Control Operativo';
$current_page = 'dashboard';
$rel_path = './';

// Variables de datos (con fallback realista si la base de datos aún no se ha importado)
$kpi_vuelos_activos = 5;
$kpi_en_rampa = 2;
$kpi_hangar_ocupacion = 4;
$kpi_hangar_capacidad = 12;
$kpi_hangar_porcentaje = round(($kpi_hangar_ocupacion / $kpi_hangar_capacidad) * 100);
$kpi_combustible_litros = 162800;
$kpi_facturacion_hoy = 23755.93;

$vuelos = [];
$hangares = [];
$pases_recientes = [];
$alertas_sms = [];

if ($db_connected && $pdo) {
    try {
        // Consultar Vuelos con datos de aeronave y rampa
        $stmt_vuelos = $pdo->query("
            SELECT v.*, a.matricula, a.modelo, a.fabricante, a.categoria, a.mtow_kg, p.codigo_posicion 
            FROM vuelos v
            JOIN aeronaves a ON v.aeronave_id = a.id
            LEFT JOIN posiciones_rampa p ON v.posicion_rampa_id = p.id
            ORDER BY v.id DESC
            LIMIT 10
        ");
        $vuelos = $stmt_vuelos->fetchAll();

        // Consultar Hangares
        $stmt_hangares = $pdo->query("SELECT * FROM hangares ORDER BY id ASC");
        $hangares = $stmt_hangares->fetchAll();

        // Consultar Pases QR Recientes
        $stmt_pases = $pdo->query("SELECT * FROM pases_acceso_qr ORDER BY id DESC LIMIT 3");
        $pases_recientes = $stmt_pases->fetchAll();

        // Consultar Auditoría SMS
        $stmt_sms = $pdo->prepare("SELECT * FROM auditoria_sms ORDER BY fecha_reporte DESC, id DESC LIMIT :lim");
        $stmt_sms->bindValue(':lim', 4, PDO::PARAM_INT);
        $stmt_sms->execute();
        $alertas_sms = $stmt_sms->fetchAll();

        // Calcular KPIs reales si hay registros
        $stmt_contadores = $pdo->query("
            SELECT 
                (SELECT COUNT(*) FROM vuelos WHERE estado_vuelo IN ('PROGRAMADO','EN_VUELO','EN_RAMPA')) AS total_activos,
                (SELECT COUNT(*) FROM posiciones_rampa WHERE estado = 'ocupada') AS rampa_ocupada,
                (SELECT COALESCE(SUM(ocupacion_actual), 0) FROM hangares) AS hangares_ocupados,
                (SELECT COALESCE(SUM(capacidad_max_aeronaves), 0) FROM hangares) AS hangares_capacidad,
                (SELECT COALESCE(SUM(nivel_actual_litros), 0) FROM tanques_combustible WHERE tipo_combustible = 'JET A-1') AS fuel_jet,
                (SELECT COALESCE(SUM(total_usd), 0) FROM facturas) AS total_facturado
        ");
        $counts = $stmt_contadores->fetch();
        if ($counts) {
            $kpi_vuelos_activos = (int)$counts['total_activos'];
            $kpi_en_rampa = (int)$counts['rampa_ocupada'];
            $kpi_hangar_ocupacion = (int)$counts['hangares_ocupados'];
            $kpi_hangar_capacidad = (int)$counts['hangares_capacidad'] ?: 12;
            $kpi_hangar_porcentaje = round(($kpi_hangar_ocupacion / $kpi_hangar_capacidad) * 100);
            $kpi_combustible_litros = (float)$counts['fuel_jet'];
            $kpi_facturacion_hoy = (float)$counts['total_facturado'];
        }
    } catch (PDOException $e) {
        // En caso de que la conexión exista pero falte alguna tabla
        $db_connected = false;
        $db_error = $e->getMessage();
    }
}

// Datos de demostración en caso de que aún no se haya ejecutado database.sql
if (empty($vuelos)) {
    $vuelos = [
        [
            'ppr_numero' => 'PPR-2026-0881',
            'matricula' => 'N650GX',
            'modelo' => 'Gulfstream G650ER',
            'fabricante' => 'Gulfstream Aerospace',
            'tipo_operacion' => 'LLEGADA',
            'origen_icao' => 'KOPF',
            'destino_icao' => 'SVMI',
            'eta' => '2026-11-13 14:15:00',
            'estado_vuelo' => 'EN_RAMPA',
            'codigo_posicion' => 'RAMPA-01',
            'pasajeros_pax' => 6,
            'tripulacion_crew' => 3
        ],
        [
            'ppr_numero' => 'PPR-2026-0882',
            'matricula' => 'N750CX',
            'modelo' => 'Citation X+',
            'fabricante' => 'Cessna Textron',
            'tipo_operacion' => 'ESCALA_TECNICA',
            'origen_icao' => 'KMIA',
            'destino_icao' => 'SAEZ',
            'eta' => '2026-11-13 16:30:00',
            'estado_vuelo' => 'EN_RAMPA',
            'codigo_posicion' => 'RAMPA-02',
            'pasajeros_pax' => 4,
            'tripulacion_crew' => 2
        ],
        [
            'ppr_numero' => 'PPR-2026-0884',
            'matricula' => 'XA-FLY',
            'modelo' => 'Falcon 8X',
            'fabricante' => 'Dassault Aviation',
            'tipo_operacion' => 'LLEGADA',
            'origen_icao' => 'MMMX',
            'destino_icao' => 'TNCM',
            'eta' => '2026-11-13 20:10:00',
            'estado_vuelo' => 'EN_VUELO',
            'codigo_posicion' => 'RAMPA-03',
            'pasajeros_pax' => 8,
            'tripulacion_crew' => 3
        ],
        [
            'ppr_numero' => 'PPR-2026-0883',
            'matricula' => 'LV-BZD',
            'modelo' => 'Learjet 75',
            'fabricante' => 'Bombardier',
            'tipo_operacion' => 'TO_HANGAR',
            'origen_icao' => 'SABE',
            'destino_icao' => 'MDPC',
            'eta' => '2026-11-12 18:00:00',
            'estado_vuelo' => 'EN_HANGAR',
            'codigo_posicion' => 'HNG-CHARLIE',
            'pasajeros_pax' => 2,
            'tripulacion_crew' => 2
        ],
        [
            'ppr_numero' => 'PPR-2026-0885',
            'matricula' => 'HP-9901',
            'modelo' => 'Global 7500',
            'fabricante' => 'Bombardier',
            'tipo_operacion' => 'SALIDA',
            'origen_icao' => 'SVMI',
            'destino_icao' => 'EGGW',
            'eta' => '2026-11-14 07:00:00',
            'estado_vuelo' => 'PROGRAMADO',
            'codigo_posicion' => 'RAMPA-05',
            'pasajeros_pax' => 12,
            'tripulacion_crew' => 4
        ]
    ];
}

if (empty($hangares)) {
    $hangares = [
        ['codigo_hangar' => 'HNG-ALPHA', 'nombre' => 'Hangar Alpha (Presidencial Ultra-Long)', 'capacidad_max_aeronaves' => 3, 'ocupacion_actual' => 1, 'envergadura_max_m' => 48.0, 'tarifa_diaria_base' => 950.00],
        ['codigo_hangar' => 'HNG-BRAVO', 'nombre' => 'Hangar Bravo (Mantenimiento & Heavy)', 'capacidad_max_aeronaves' => 4, 'ocupacion_actual' => 1, 'envergadura_max_m' => 38.0, 'tarifa_diaria_base' => 750.00],
        ['codigo_hangar' => 'HNG-CHARLIE', 'nombre' => 'Hangar Charlie (Super Mid & Ligeros)', 'capacidad_max_aeronaves' => 5, 'ocupacion_actual' => 2, 'envergadura_max_m' => 26.0, 'tarifa_diaria_base' => 500.00],
    ];
}

if (empty($pases_recientes)) {
    $pases_recientes = [
        ['codigo_pase' => 'PASS-2026-0901', 'nombre_completo' => 'Héctor Daniel Zambrano', 'empresa' => 'Blackstone Chauffeurs', 'rol_acceso' => 'CHOFER_VIP', 'placa_vehiculo' => 'VIP-889-CD', 'estado' => 'ingresado'],
        ['codigo_pase' => 'PASS-2026-0902', 'nombre_completo' => 'Ing. Javier Arismendi', 'empresa' => 'Rolls-Royce Engines', 'rol_acceso' => 'MECANICO_EXTERNO', 'placa_vehiculo' => 'ENG-441-MX', 'estado' => 'valido'],
    ];
}

if (empty($alertas_sms)) {
    $alertas_sms = [
        ['codigo_sms' => 'SMS-2026-0035', 'tipo_evento' => 'FALLA_EQUIPO_GSE', 'gravedad' => 'BAJA', 'lugar_ocurrencia' => 'Sector Tanques de Combustible', 'descripcion_evento' => 'Manguera de drenaje secundario con microfuga estática sin derrame al suelo.', 'estado_resolucion' => 'MITIGADO', 'fecha_reporte' => '2026-11-13 11:30:00'],
        ['codigo_sms' => 'SMS-2026-0034', 'tipo_evento' => 'FOD_RAMPA', 'gravedad' => 'MEDIA', 'lugar_ocurrencia' => 'Calle de Rodaje Bravo frente a Rampa 2', 'descripcion_evento' => 'Se detectó tuerca metálica de 2 pulgadas sobre calle de rodaje antes del arribo del vuelo N750CX.', 'estado_resolucion' => 'CERRADO', 'fecha_reporte' => '2026-11-13 16:05:00'],
    ];
}

// ----------------------------------------------------------------------------
// DATOS DINÁMICOS PARA GRÁFICOS (Chart.js)
// ----------------------------------------------------------------------------
// Gráfico 1: litros JET A-1 despachados en la ventana de 24 h que termina en el
// último despacho registrado, agrupados en 8 intervalos de 3 horas.
$fuel_labels = [];
$fuel_data   = [];
$fuel_real   = false;

if ($db_connected && $pdo) {
    try {
        $stmt_fin = $pdo->prepare("SELECT MAX(fecha_hora) AS fin FROM despachos_combustible WHERE tipo_combustible = :tipo");
        $stmt_fin->execute([':tipo' => 'JET A-1']);
        $fin = $stmt_fin->fetchColumn();

        if ($fin) {
            $fin_ts   = (int)(ceil(strtotime((string)$fin) / 3600) * 3600); // redondea a la hora siguiente
            $ini_ts   = $fin_ts - 86400;
            $stmt_fuel = $pdo->prepare("
                SELECT fecha_hora, litros_despachados
                FROM despachos_combustible
                WHERE tipo_combustible = :tipo AND fecha_hora >= :ini AND fecha_hora <= :fin
                ORDER BY fecha_hora ASC
            ");
            $stmt_fuel->execute([
                ':tipo' => 'JET A-1',
                ':ini'  => date('Y-m-d H:i:s', $ini_ts),
                ':fin'  => date('Y-m-d H:i:s', $fin_ts),
            ]);

            $buckets = array_fill(0, 8, 0.0);
            foreach ($stmt_fuel->fetchAll() as $row) {
                $idx = (int)floor((strtotime((string)$row['fecha_hora']) - $ini_ts) / 10800);
                $idx = max(0, min(7, $idx));
                $buckets[$idx] += (float)$row['litros_despachados'];
            }
            for ($i = 0; $i < 8; $i++) {
                $fuel_labels[] = date('H:i', $ini_ts + $i * 10800);
                $fuel_data[]   = round($buckets[$i], 1);
            }
            $fuel_real = true;
        }
    } catch (PDOException $e) {
        $fuel_labels = [];
        $fuel_data   = [];
    }
}

if (!$fuel_real) {
    $fuel_labels = ['06:00', '08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00'];
    $fuel_data   = [1200, 3400, 2800, 5600, 7800, 4500, 6200, 8100];
}

// Gráfico 2: ocupación por hangar + espacio libre (a partir de $hangares)
$cap_palette = ['#00B4D8', '#FF9F1C', '#8B5CF6', '#10B981', '#EF4444', '#0EA5E9'];
$cap_labels  = [];
$cap_data    = [];
$cap_colors  = [];
$cap_total   = 0;
$cap_ocupado = 0;
foreach (array_values($hangares) as $i => $h) {
    $nombre_corto = trim(explode(' (', (string)$h['nombre'])[0]);
    $cap_labels[] = $nombre_corto;
    $cap_data[]   = (int)$h['ocupacion_actual'];
    $cap_colors[] = $cap_palette[$i % count($cap_palette)];
    $cap_total   += (int)$h['capacidad_max_aeronaves'];
    $cap_ocupado += (int)$h['ocupacion_actual'];
}
$cap_labels[] = 'Espacio Disponible';
$cap_data[]   = max(0, $cap_total - $cap_ocupado);
$cap_colors[] = '#E2E8F0';

$json_flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

require_once __DIR__ . '/includes/header.php';
?>

<!-- BANNER DE ESTADO DE BASE DE DATOS (Si está pendiente de importar) -->
<?php if (!$db_connected): ?>
<div class="alert alert-warning border-0 shadow-sm d-flex align-items-center justify-content-between p-3 mb-4 rounded-3" style="background: #FFF7ED; border-left: 5px solid #FF9F1C !important;">
    <div class="d-flex align-items-center gap-3">
        <div style="width: 40px; height: 40px; border-radius: 8px; background: rgba(255, 159, 28, 0.2); color: #B45309; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
            <i class="bi bi-database-fill-gear"></i>
        </div>
        <div>
            <h6 class="mb-0 fw-bold text-dark">Base de Datos en Espera de Inicialización</h6>
            <small class="text-secondary">
                Mostrando datos de telemetría en memoria simulada. Importa el archivo <code>database.sql</code> en tu gestor MySQL (phpMyAdmin) para activar persistencia en tiempo real.
            </small>
        </div>
    </div>
    <span class="badge bg-dark font-mono text-cyan px-3 py-2">
        database.sql listo
    </span>
</div>
<?php endif; ?>

<!-- COMMAND CENTER HERO / STATUS DE PISTA -->
<div class="card border-0 mb-4 text-white shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #0B192C 0%, #12243A 60%, #1E3E62 100%); border-radius: 14px;">
    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-lg-7 mb-3 mb-lg-0">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge font-mono" style="background: rgba(0, 180, 216, 0.2); color: #00B4D8; border: 1px solid rgba(0, 180, 216, 0.4);">
                        <i class="bi bi-radar me-1"></i> OPERACIONES ACTIVAS
                    </span>
                    <span class="badge font-mono" style="background: rgba(16, 185, 129, 0.2); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.4);">
                        <span class="pulse-dot emerald me-1"></span> VFR ABIERTO
                    </span>
                </div>
                <h2 class="h3 fw-bold mb-1" style="letter-spacing: -0.02em;">Centro de Control Operativo y Rampa Privada</h2>
                <p class="mb-0 text-light opacity-75" style="font-size: 0.92rem;">
                    Monitoreo en tiempo real de slots PPR, asignación de bahías en rampa, resguardo en hangares y logística VIP FBO.
                </p>
            </div>
            <div class="col-lg-5 text-lg-end">
                <div class="d-inline-flex flex-wrap gap-2 justify-content-lg-end">
                    <div class="bg-black bg-opacity-25 border border-white border-opacity-10 px-3 py-2 rounded-3 text-start">
                        <small class="text-secondary d-block" style="font-size: 0.7rem; text-transform: uppercase;">Pista Activa</small>
                        <span class="fw-bold font-mono text-cyan">RWY 10 / 28</span>
                    </div>
                    <div class="bg-black bg-opacity-25 border border-white border-opacity-10 px-3 py-2 rounded-3 text-start">
                        <small class="text-secondary d-block" style="font-size: 0.7rem; text-transform: uppercase;">Nivel AVSEC</small>
                        <span class="fw-bold font-mono text-success">DEFCON 5 / NORMAL</span>
                    </div>
                    <div class="bg-black bg-opacity-25 border border-white border-opacity-10 px-3 py-2 rounded-3 text-start">
                        <small class="text-secondary d-block" style="font-size: 0.7rem; text-transform: uppercase;">Lote JET A-1</small>
                        <span class="fw-bold font-mono text-warning">26B-09 (0.804)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TARJETAS KPI COLORIDAS -->
<div class="row g-3 mb-4">
    <!-- KPI 1: Vuelos Activos / Rampa -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card cyan">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="kpi-label">Vuelos & Slots PPR</div>
                    <div class="kpi-value"><?= $kpi_vuelos_activos ?></div>
                </div>
                <div class="kpi-icon-wrap">
                    <i class="bi bi-airplane-fill"></i>
                </div>
            </div>
            <div class="kpi-subtitle">
                <span class="pulse-dot cyan"></span>
                <strong><?= $kpi_en_rampa ?></strong> aeronaves en rampa activa
            </div>
        </div>
    </div>

    <!-- KPI 2: Hangares y Almacenamiento -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card emerald">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="kpi-label">Ocupación Hangares</div>
                    <div class="kpi-value"><?= $kpi_hangar_porcentaje ?>%</div>
                </div>
                <div class="kpi-icon-wrap">
                    <i class="bi bi-building-check"></i>
                </div>
            </div>
            <div class="kpi-subtitle">
                <span class="pulse-dot emerald"></span>
                <?= $kpi_hangar_ocupacion ?> de <?= $kpi_hangar_capacidad ?> bahías ocupadas
            </div>
        </div>
    </div>

    <!-- KPI 3: Reserva Combustible JET A-1 -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card amber">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="kpi-label">Stock JET A-1 / AVGAS</div>
                    <div class="kpi-value"><?= number_format($kpi_combustible_litros / 1000, 1) ?> <small style="font-size: 1rem;">kL</small></div>
                </div>
                <div class="kpi-icon-wrap">
                    <i class="bi bi-fuel-pump-fill"></i>
                </div>
            </div>
            <div class="kpi-subtitle">
                <span class="pulse-dot amber"></span>
                Densidad 0.804 kg/L · Calibrado
            </div>
        </div>
    </div>

    <!-- KPI 4: Liquidación / Facturación -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card purple">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="kpi-label">Facturación Operativa</div>
                    <div class="kpi-value">$<?= number_format($kpi_facturacion_hoy, 0) ?></div>
                </div>
                <div class="kpi-icon-wrap">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="kpi-subtitle">
                <i class="bi bi-arrow-up-right text-success fw-bold"></i>
                Tarifas MTOW & FBO Handling
            </div>
        </div>
    </div>
</div>

<!-- SECCIÓN PRINCIPAL: RADAR DE VUELOS Y RESUMEN OPERATIVO -->
<div class="row g-4 mb-4">
    <!-- TABLA DE VUELOS EN TIEMPO REAL (70% Ancho en escritorio) -->
    <div class="col-lg-8">
        <div class="jet-card h-100">
            <div class="jet-card-header">
                <h3 class="jet-card-title">
                    <i class="bi bi-radar text-primary"></i>
                    Operaciones de Vuelo y Posiciones de Rampa
                </h3>
                <div class="d-flex gap-2">
                    <span class="badge bg-light text-dark border font-mono">
                        <span class="pulse-dot emerald me-1"></span> Tiempo Real
                    </span>
                    <a href="modulos/operaciones.php" class="btn btn-sm btn-jet-cyan py-1 px-3">
                        <i class="bi bi-plus-circle me-1"></i> Nuevo PPR
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-aviation align-middle">
                    <thead>
                        <tr>
                            <th>PPR / Slot</th>
                            <th>Aeronave</th>
                            <th>Ruta</th>
                            <th>Operación</th>
                            <th>Posición / Hangar</th>
                            <th>Pax / Crew</th>
                            <th>Estado</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vuelos as $v): ?>
                        <tr>
                            <td>
                                <span class="ppr-badge fw-bold text-dark"><?= htmlspecialchars($v['ppr_numero']) ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="matricula-tag font-mono"><?= htmlspecialchars($v['matricula']) ?></span>
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.85rem;"><?= htmlspecialchars($v['modelo']) ?></div>
                                        <small class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($v['fabricante']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="font-mono fw-bold text-secondary">
                                    <?= htmlspecialchars($v['origen_icao']) ?>
                                    <i class="bi bi-arrow-right text-cyan mx-1"></i>
                                    <?= htmlspecialchars($v['destino_icao']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border font-mono" style="font-size: 0.72rem;">
                                    <?= htmlspecialchars($v['tipo_operacion']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-dark text-cyan font-mono px-2 py-1">
                                    <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($v['codigo_posicion'] ?? 'En Espera') ?>
                                </span>
                            </td>
                            <td>
                                <small class="font-mono text-dark fw-bold">
                                    <i class="bi bi-people-fill text-muted me-1"></i><?= $v['pasajeros_pax'] ?>P / <?= $v['tripulacion_crew'] ?>C
                                </small>
                            </td>
                            <td>
                                <?php
                                $estado = $v['estado_vuelo'];
                                $badge_class = 'pill-rampa';
                                $dot_class = 'cyan';
                                if ($estado === 'EN_VUELO') {
                                    $badge_class = 'pill-vuelo';
                                    $dot_class = 'cyan';
                                } elseif ($estado === 'EN_HANGAR') {
                                    $badge_class = 'pill-hangar';
                                    $dot_class = 'purple';
                                } elseif ($estado === 'PROGRAMADO') {
                                    $badge_class = 'pill-disponible';
                                    $dot_class = 'emerald';
                                }
                                ?>
                                <span class="status-pill <?= $badge_class ?>">
                                    <span class="pulse-dot <?= $dot_class ?>"></span>
                                    <?= str_replace('_', ' ', $estado) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border py-1 px-2" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 0.82rem;">
                                        <li><a class="dropdown-item" href="modulos/operaciones.php"><i class="bi bi-eye text-primary me-2"></i>Ver Ficha Vuelo</a></li>
                                        <li><a class="dropdown-item" href="modulos/combustible.php"><i class="bi bi-fuel-pump text-warning me-2"></i>Despachar JET A-1</a></li>
                                        <li><a class="dropdown-item" href="modulos/hangares.php"><i class="bi bi-arrow-left-right text-info me-2"></i>Orden de Towing</a></li>
                                        <li><a class="dropdown-item" href="modulos/fbo.php"><i class="bi bi-star-fill text-amber me-2"></i>Atención FBO VIP</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Mostrando operaciones en plataforma y radar activo</small>
                <a href="modulos/operaciones.php" class="text-decoration-none fw-bold" style="font-size: 0.85rem; color: #00B4D8;">
                    Ver Todas las Operaciones <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- COLUMNA DERECHA: ESTADO DE HANGARES Y PASES QR -->
    <div class="col-lg-4">
        <!-- WIDGET: ESTADO DE HANGARES -->
        <div class="jet-card mb-4">
            <div class="jet-card-header">
                <h3 class="jet-card-title">
                    <i class="bi bi-building text-success"></i>
                    Hangares & Bahías
                </h3>
                <a href="modulos/hangares.php" class="text-decoration-none fw-bold text-cyan" style="font-size: 0.8rem;">
                    Gestionar
                </a>
            </div>
            <div class="jet-card-body p-3">
                <?php foreach ($hangares as $h): 
                    $pct = round(($h['ocupacion_actual'] / $h['capacidad_max_aeronaves']) * 100);
                    $bar_color = ($pct >= 80) ? 'bg-danger' : (($pct >= 50) ? 'bg-warning' : 'bg-success');
                ?>
                <div class="mb-3 pb-3 border-bottom last-border-0">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="fw-bold" style="font-size: 0.88rem; color: #0B192C;">
                            <?= htmlspecialchars($h['nombre']) ?>
                        </div>
                        <span class="badge bg-light text-dark border font-mono">
                            <?= $h['ocupacion_actual'] ?> / <?= $h['capacidad_max_aeronaves'] ?> Jets
                        </span>
                    </div>
                    <div class="d-flex justify-content-between text-muted mb-2" style="font-size: 0.75rem;">
                        <span>Envergadura máx: <strong><?= $h['envergadura_max_m'] ?>m</strong></span>
                        <span class="fw-bold text-dark">$<?= number_format((float)$h['tarifa_diaria_base'], 0) ?>/día</span>
                    </div>
                    <div class="progress" style="height: 6px; border-radius: 4px;">
                        <div class="progress-bar <?= $bar_color ?>" role="progressbar" style="width: <?= $pct ?>%;" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="d-grid mt-2">
                    <a href="modulos/hangares.php" class="btn btn-sm btn-jet-outline py-2">
                        <i class="bi bi-truck me-1"></i> Programar Remolque (Towing)
                    </a>
                </div>
            </div>
        </div>

        <!-- WIDGET: CONTROL DE ACCESO CON QR -->
        <div class="jet-card">
            <div class="jet-card-header">
                <h3 class="jet-card-title">
                    <i class="bi bi-qr-code-scan text-warning"></i>
                    Accesos & Pases QR AVSEC
                </h3>
                <a href="modulos/seguridad.php" class="text-decoration-none fw-bold text-cyan" style="font-size: 0.8rem;">
                    Auditoría
                </a>
            </div>
            <div class="jet-card-body p-3">
                <?php foreach ($pases_recientes as $p): ?>
                <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 38px; height: 38px; border-radius: 8px; background: #0B192C; color: #00B4D8; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
                            <i class="bi bi-person-badge-fill"></i>
                        </div>
                        <div>
                            <div class="fw-bold" style="font-size: 0.85rem; color: #0B192C;">
                                <?= htmlspecialchars($p['nombre_completo']) ?>
                            </div>
                            <small class="text-muted d-block" style="font-size: 0.72rem;">
                                <?= htmlspecialchars($p['empresa']) ?> · Placa: <strong class="font-mono"><?= htmlspecialchars($p['placa_vehiculo'] ?? 'N/A') ?></strong>
                            </small>
                        </div>
                    </div>
                    <span class="badge <?= ($p['estado'] === 'ingresado') ? 'bg-success' : 'bg-primary' ?> font-mono" style="font-size: 0.7rem; text-transform: uppercase;">
                        <?= htmlspecialchars($p['estado']) ?>
                    </span>
                </div>
                <?php endforeach; ?>

                <div class="d-grid">
                    <a href="modulos/seguridad.php" class="btn btn-sm btn-jet-outline py-2">
                        <i class="bi bi-shield-plus me-1"></i> Emitir Nuevo Pase QR
                    </a>
                </div>
            </div>
        </div>

        <!-- WIDGET: ALERTAS SMS (SAFETY MANAGEMENT SYSTEM) -->
        <div class="jet-card mt-4">
            <div class="jet-card-header">
                <h3 class="jet-card-title">
                    <i class="bi bi-shield-exclamation text-danger"></i>
                    Alertas de Seguridad Operacional (SMS)
                </h3>
                <a href="modulos/seguridad.php" class="text-decoration-none fw-bold text-cyan" style="font-size: 0.8rem;">
                    Ver todo
                </a>
            </div>
            <div class="jet-card-body p-3">
                <?php foreach ($alertas_sms as $a):
                    $grav = strtoupper((string)($a['gravedad'] ?? 'MEDIA'));
                    $grav_color = match ($grav) {
                        'CRITICA' => '#DC2626',
                        'ALTA'    => '#FF9F1C',
                        'MEDIA'   => '#00B4D8',
                        default   => '#10B981',
                    };
                    $estado = strtoupper((string)($a['estado_resolucion'] ?? 'ABIERTO'));
                    $estado_cls = match ($estado) {
                        'CERRADO'     => 'bg-success',
                        'MITIGADO'    => 'bg-info text-dark',
                        'EN_ANALISIS' => 'bg-warning text-dark',
                        default       => 'bg-danger',
                    };
                    $es_abierto = in_array($estado, ['ABIERTO', 'EN_ANALISIS'], true);
                ?>
                <div class="d-flex gap-3 mb-3 pb-3 border-bottom">
                    <div style="width: 4px; border-radius: 4px; background: <?= $grav_color ?>; flex-shrink: 0;"></div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="font-mono fw-bold" style="font-size: 0.78rem; color: #0B192C;">
                                <?php if ($es_abierto): ?><span class="pulse-dot amber me-1"></span><?php endif; ?>
                                <?= htmlspecialchars((string)$a['codigo_sms']) ?>
                            </span>
                            <span class="badge <?= $estado_cls ?> font-mono" style="font-size: 0.65rem;">
                                <?= htmlspecialchars(str_replace('_', ' ', $estado)) ?>
                            </span>
                        </div>
                        <div class="fw-semibold" style="font-size: 0.8rem; color: #1E293B;">
                            <?= htmlspecialchars(str_replace('_', ' ', (string)$a['tipo_evento'])) ?>
                            <span class="badge font-mono ms-1" style="background: <?= $grav_color ?>1A; color: <?= $grav_color ?>; border: 1px solid <?= $grav_color ?>66; font-size: 0.62rem;">
                                <?= htmlspecialchars($grav) ?>
                            </span>
                        </div>
                        <small class="text-muted d-block" style="font-size: 0.72rem;">
                            <i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars((string)$a['lugar_ocurrencia']) ?>
                        </small>
                        <small class="text-secondary d-block mt-1" style="font-size: 0.72rem; line-height: 1.35;">
                            <?= htmlspecialchars(function_exists('mb_strimwidth') ? mb_strimwidth((string)$a['descripcion_evento'], 0, 110, '…') : (strlen((string)$a['descripcion_evento']) > 110 ? substr((string)$a['descripcion_evento'], 0, 107) . '...' : (string)$a['descripcion_evento'])) ?>
                        </small>
                        <small class="font-mono text-muted" style="font-size: 0.65rem;">
                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$a['fecha_reporte']))) ?>
                        </small>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="d-grid">
                    <a href="modulos/seguridad.php" class="btn btn-sm btn-jet-outline py-2">
                        <i class="bi bi-clipboard2-pulse me-1"></i> Reportar Incidente SMS
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SECCIÓN DE GRÁFICOS OPERATIVOS (CHART.JS) -->
<div class="row g-4 mb-4">
    <!-- Gráfico 1: Consumo y Suministro de Combustible -->
    <div class="col-lg-7">
        <div class="jet-card h-100">
            <div class="jet-card-header">
                <h3 class="jet-card-title">
                    <i class="bi bi-graph-up-arrow text-cyan"></i>
                    Despacho de Combustible JET A-1 (Últimas 24 Horas)
                </h3>
                <span class="badge bg-light text-muted border font-mono">Litros / Horas</span>
            </div>
            <div class="jet-card-body">
                <div style="height: 260px;">
                    <canvas id="chartCombustible"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfico 2: Ocupación de Plataforma vs Hangares -->
    <div class="col-lg-5">
        <div class="jet-card h-100">
            <div class="jet-card-header">
                <h3 class="jet-card-title">
                    <i class="bi bi-pie-chart-fill text-warning"></i>
                    Distribución de Capacidad de Hangares
                </h3>
                <span class="badge bg-light text-muted border font-mono">Bahías</span>
            </div>
            <div class="jet-card-body d-flex align-items-center justify-content-center">
                <div style="width: 100%; max-width: 280px; height: 260px;">
                    <canvas id="chartCapacidad"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- INICIALIZACIÓN DE GRÁFICOS CHART.JS -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Gráfico 1: Consumo de Combustible JET A-1 (Line Chart)
    const ctxFuel = document.getElementById('chartCombustible');
    if (ctxFuel) {
        new Chart(ctxFuel, {
            type: 'line',
            data: {
                labels: <?= json_encode($fuel_labels, $json_flags) ?>,
                datasets: [{
                    label: 'Litros JET A-1 Despachados',
                    data: <?= json_encode($fuel_data, $json_flags) ?>,
                    borderColor: '#00B4D8',
                    backgroundColor: 'rgba(0, 180, 216, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#0B192C',
                    pointBorderColor: '#00B4D8',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0B192C',
                        titleColor: '#00B4D8',
                        bodyColor: '#FFFFFF',
                        cornerRadius: 8,
                        padding: 10
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: '#F1F5F9'
                        },
                        ticks: {
                            font: { family: 'Inter', size: 11 },
                            color: '#64748B'
                        }
                    },
                    y: {
                        grid: {
                            color: '#F1F5F9'
                        },
                        ticks: {
                            font: { family: 'Inter', size: 11 },
                            color: '#64748B',
                            callback: value => value.toLocaleString() + ' L'
                        }
                    }
                }
            }
        });
    }

    // Gráfico 2: Distribución de Capacidad de Hangares (Doughnut)
    const ctxCap = document.getElementById('chartCapacidad');
    if (ctxCap) {
        new Chart(ctxCap, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($cap_labels, $json_flags) ?>,
                datasets: [{
                    data: <?= json_encode($cap_data, $json_flags) ?>,
                    backgroundColor: <?= json_encode($cap_colors, $json_flags) ?>,
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: { family: 'Inter', size: 11 },
                            padding: 12,
                            color: '#1E293B'
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
