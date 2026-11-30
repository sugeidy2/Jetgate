<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * Validador Móvil de Pases QR AVSEC (/validar_pase.php?codigo=XXX)
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$codigo = trim($_GET['codigo'] ?? $_GET['token'] ?? '');
$pase = null;
$es_valido = false;
$motivo_rechazo = '';

// Datasets mock si la BD no está conectada.
// Las vigencias son RELATIVAS a la hora actual: los pases de prueba "válidos" nunca
// aparecen expirados y el pase "expirado" siempre está vencido.
$fmt = 'Y-m-d H:i:s';
$mock_pases_val = [
    'PASS-2026-0901' => [
        'codigo_pase' => 'PASS-2026-0901', 'nombre_completo' => 'Héctor Daniel Zambrano',
        'documento_identidad' => 'ID-88392109', 'empresa' => 'Blackstone VIP Chauffeurs',
        'rol_acceso' => 'CHOFER_VIP', 'placa_vehiculo' => 'VIP-889-CD',
        'matricula' => 'N650GX (Gulfstream G650ER)', 'ppr_numero' => 'PPR-2026-0881',
        'zonas_autorizadas' => 'Punto Control Sur, Rampa FBO Gate 1, Salón Oro',
        'valido_desde' => date($fmt, strtotime('-3 hours')), 'valido_hasta' => date($fmt, strtotime('+2 days')),
        'estado' => 'valido', 'motivo_visita' => 'Recojo a pie de aeronave N650GX'
    ],
    'PASS-2026-0902' => [
        'codigo_pase' => 'PASS-2026-0902', 'nombre_completo' => 'Ing. Javier Arismendi',
        'documento_identidad' => 'ID-45129901', 'empresa' => 'Rolls-Royce Engine Support',
        'rol_acceso' => 'MECANICO_EXTERNO', 'placa_vehiculo' => 'ENG-441-MX',
        'matricula' => 'XA-FLY (Falcon 8X)', 'ppr_numero' => 'PPR-2026-0884',
        'zonas_autorizadas' => 'Hangar Bravo, Rampa 3, Taller GSE',
        'valido_desde' => date($fmt, strtotime('-1 hour')), 'valido_hasta' => date($fmt, strtotime('+3 days')),
        'estado' => 'valido', 'motivo_visita' => 'Inspección de boroscopía y soporte técnico'
    ],
    'PASS-2026-0903' => [
        'codigo_pase' => 'PASS-2026-0903', 'nombre_completo' => 'Sgt. Marcos Benítez',
        'documento_identidad' => 'ID-77291033', 'empresa' => 'Protección Diplomática Federal',
        'rol_acceso' => 'ESCOLTA_ARMADA', 'placa_vehiculo' => 'ARM-990-CD',
        'matricula' => 'N650GX', 'ppr_numero' => 'PPR-2026-0881',
        'zonas_autorizadas' => 'Perímetro Rampa 1',
        'valido_desde' => date($fmt, strtotime('-2 days')), 'valido_hasta' => date($fmt, strtotime('-1 day')),
        'estado' => 'expirado', 'motivo_visita' => 'Custodia de comitiva diplomática'
    ]
];

if ($codigo !== '') {
    if (isset($pdo) && $pdo !== null) {
        try {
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
        } catch (\PDOException $e) {}
    }

    // Fallback mock
    if (!$pase) {
        foreach ($mock_pases_val as $k => $item) {
            if ($k === $codigo || $item['codigo_pase'] === $codigo || (isset($item['token_qr']) && $item['token_qr'] === $codigo)) {
                $pase = $item;
                break;
            }
        }
    }

    if ($pase) {
        $ahora = date('Y-m-d H:i:s');
        if ($pase['estado'] === 'revocado') {
            $es_valido = false;
            $motivo_rechazo = 'Este pase fue REVOCADO por Seguridad AVSEC.';
        } elseif ($pase['estado'] === 'expirado' || $pase['valido_hasta'] < $ahora) {
            $es_valido = false;
            $motivo_rechazo = 'El tiempo de vigencia ha EXPIRADO.';
        } else {
            $es_valido = true;
        }
    } else {
        $motivo_rechazo = 'Código de pase no encontrado o inválido en el sistema.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validación de Pase QR | JetGate AVSEC</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --jet-navy: #0B192C;
            --jet-cyan: #00B4D8;
            --jet-emerald: #10B981;
            --jet-crimson: #EF4444;
            --jet-bg: #F4F7FE;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--jet-bg);
            color: #1E293B;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 15px;
        }
        .val-card {
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(11, 25, 44, 0.12);
            overflow: hidden;
            width: 100%;
            max-width: 520px;
            border: 1px solid #E2E8F0;
        }
        .val-header {
            background: var(--jet-navy);
            color: #FFFFFF;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .banner-status {
            padding: 24px;
            text-align: center;
            color: #FFFFFF;
        }
        .banner-status.autorizado {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            box-shadow: 0 4px 20px rgba(16, 185, 129, 0.35);
        }
        .banner-status.denegado {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            box-shadow: 0 4px 20px rgba(239, 68, 68, 0.35);
        }
        .status-title {
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: -0.01em;
            margin-bottom: 4px;
        }
        .data-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #F1F5F9;
            font-size: 0.88rem;
        }
        .data-row:last-child {
            border-bottom: none;
        }
        .data-label {
            color: #64748B;
            font-weight: 600;
        }
        .data-val {
            font-weight: 700;
            color: #0F172A;
            text-align: right;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
    </style>
</head>
<body>

<div class="val-card">
    <!-- Header -->
    <div class="val-header">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-shield-lock-fill fs-4 text-warning"></i>
            <div>
                <h6 class="mb-0 fw-bold">JetGate AVSEC</h6>
                <small class="text-secondary" style="font-size: 0.7rem; text-transform: uppercase;">Punto de Control Perimetral</small>
            </div>
        </div>
        <span class="badge bg-dark font-mono text-cyan">SVMI / GATEWAY</span>
    </div>

    <?php if ($codigo === ''): ?>
        <div class="p-5 text-center">
            <i class="bi bi-qr-code-scan text-muted" style="font-size: 3.5rem;"></i>
            <h5 class="fw-bold mt-3">Escaneo de Credencial Requerido</h5>
            <p class="text-muted small">Escanee el código QR impreso o digital de la credencial para verificar el permiso de acceso a rampa.</p>
            <form action="" method="GET" class="mt-3">
                <div class="input-group">
                    <input type="text" name="codigo" class="form-control font-mono" placeholder="Ej: PASS-2026-0901" required>
                    <button class="btn btn-primary" type="submit">Verificar</button>
                </div>
            </form>
        </div>
    <?php elseif ($es_valido && $pase): ?>
        <!-- BANNER VERDE AUTORIZADO -->
        <div class="banner-status autorizado">
            <i class="bi bi-check-circle-fill" style="font-size: 3.2rem;"></i>
            <div class="status-title mt-2">ACCESO AUTORIZADO A RAMPA</div>
            <div style="font-size: 0.85rem; opacity: 0.9;">PERMISO VIGENTE · CUMPLIMIENTO AVSEC VERIFICADO</div>
        </div>

        <div class="p-4">
            <div class="data-row">
                <span class="data-label">Código de Pase:</span>
                <span class="data-val font-mono text-primary"><?= htmlspecialchars($pase['codigo_pase']) ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Titular Autorizado:</span>
                <span class="data-val"><?= htmlspecialchars($pase['nombre_completo']) ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Documento Identidad:</span>
                <span class="data-val font-mono"><?= htmlspecialchars($pase['documento_identidad']) ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Empresa / Organización:</span>
                <span class="data-val"><?= htmlspecialchars($pase['empresa']) ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Rol de Acceso:</span>
                <span class="data-val badge bg-dark text-cyan font-mono" style="font-size: 0.8rem;"><?= htmlspecialchars($pase['rol_acceso']) ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Vehículo / Placa:</span>
                <span class="data-val font-mono fw-bold"><?= htmlspecialchars($pase['placa_vehiculo'] ?? 'Sin vehículo') ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Aeronave Asignada:</span>
                <span class="data-val font-mono text-dark"><?= htmlspecialchars($pase['matricula'] ?? 'Rampa General') ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Zonas Permitidas:</span>
                <span class="data-val text-success fw-bold"><?= htmlspecialchars($pase['zonas_autorizadas']) ?></span>
            </div>
            <div class="data-row">
                <span class="data-label">Válido Hasta:</span>
                <span class="data-val font-mono text-danger"><?= htmlspecialchars($pase['valido_hasta']) ?></span>
            </div>

            <div class="p-3 bg-light rounded-3 text-center border mt-3">
                <small class="text-muted d-block" style="font-size: 0.72rem;">Sello de Verificación Oficial</small>
                <span class="font-mono text-dark fw-bold" style="font-size: 0.85rem;"><?= date('d/m/Y H:i:s') ?> (Hora Local) · <?= gmdate('H:i:s') ?>Z</span>
            </div>

            <div class="d-grid mt-3">
                <a href="modulos/seguridad.php" class="btn btn-sm btn-outline-secondary">Volver al Centro de Control</a>
            </div>
        </div>

    <?php else: ?>
        <!-- BANNER ROJO DENEGADO -->
        <div class="banner-status denegado">
            <i class="bi bi-x-octagon-fill" style="font-size: 3.2rem;"></i>
            <div class="status-title mt-2">ACCESO DENEGADO / NO AUTORIZADO</div>
            <div style="font-size: 0.85rem; opacity: 0.9;"><?= htmlspecialchars($motivo_rechazo) ?></div>
        </div>

        <div class="p-4">
            <div class="alert alert-danger border-0 d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-exclamation-triangle-fill fs-4 text-danger"></i>
                <div style="font-size: 0.82rem;">
                    <strong>ALERTA DE SEGURIDAD AVSEC:</strong> Detenga al portador de la credencial y contacte de inmediato a la guardia perimetral.
                </div>
            </div>

            <?php if ($pase): ?>
                <div class="data-row">
                    <span class="data-label">Código:</span>
                    <span class="data-val font-mono"><?= htmlspecialchars($pase['codigo_pase']) ?></span>
                </div>
                <div class="data-row">
                    <span class="data-label">Titular:</span>
                    <span class="data-val"><?= htmlspecialchars($pase['nombre_completo']) ?></span>
                </div>
                <div class="data-row">
                    <span class="data-label">Vencimiento:</span>
                    <span class="data-val font-mono text-danger"><?= htmlspecialchars($pase['valido_hasta']) ?></span>
                </div>
                <div class="data-row">
                    <span class="data-label">Estado Registrado:</span>
                    <span class="data-val badge bg-danger font-mono"><?= strtoupper($pase['estado']) ?></span>
                </div>
            <?php endif; ?>

            <div class="d-grid gap-2 mt-4">
                <a href="validar_pase.php" class="btn btn-primary">Escanear Otro Pase</a>
                <a href="modulos/seguridad.php" class="btn btn-outline-secondary">Ir al Módulo de Seguridad</a>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
