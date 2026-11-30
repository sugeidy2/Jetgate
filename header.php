<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * Header General y Navbar Superior
 * ============================================================================
 */

// Asegurar prefijo de ruta relativa si no está definido
$rel_base = $rel_path ?? './';
$page_title = $page_title ?? 'JetGate | Command Center Operativo';
$active_icao = $active_icao ?? 'SVMI';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Google Fonts: Inter & JetBrains Mono (Aviónica y Telemetría) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS (CDN Oficial HTTPS) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons (CDN Oficial HTTPS) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Chart.js para Gráficos Operativos (CDN Oficial HTTPS) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Estilos JetGate Personalizados (Ruta Relativa) -->
    <link rel="stylesheet" href="<?= $rel_base ?>assets/css/style.css">
</head>
<body>

<div class="app-wrapper">
    <!-- Menú Lateral -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Contenedor Principal -->
    <div class="app-main">
        <!-- Barra de Navegación Superior (Command Navbar) -->
        <header class="app-navbar">
            <div class="navbar-left">
                <!-- Botón Toggle para Móvil -->
                <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="Abrir Menú">
                    <i class="bi bi-list"></i>
                </button>

                <!-- Indicador de Aeródromo Base -->
                <div class="telemetry-chip">
                    <i class="bi bi-geo-alt-fill text-danger"></i>
                    <span>Base: <strong class="font-mono text-primary"><?= htmlspecialchars($active_icao) ?></strong></span>
                    <span class="badge bg-dark font-mono text-cyan" style="font-size: 0.7rem; color: #00B4D8;">RWY 10/28</span>
                </div>

                <!-- METAR Meteorología Rápida -->
                <div class="telemetry-chip metar-chip d-none d-md-flex">
                    <i class="bi bi-cloud-sun-fill text-warning"></i>
                    <span>METAR: <strong>CAVOK 28°C</strong> QNH 1013 hPa · Viento 090/08KT</span>
                </div>
            </div>

            <div class="navbar-right">
                <!-- Reloj Zulu UTC / Hora Local -->
                <div class="telemetry-chip utc-clock font-mono">
                    <i class="bi bi-clock-fill"></i>
                    <span id="liveUtcClock">00:00:00Z</span>
                    <span class="text-secondary opacity-75">|</span>
                    <span id="liveLocalClock" class="text-light">00:00 LT</span>
                </div>

                <!-- Alertas Rápidas AVSEC / Operaciones -->
                <div class="dropdown">
                    <button class="btn btn-jet-outline position-relative px-2 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Alertas de Operaciones">
                        <i class="bi bi-bell-fill text-warning fs-6"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            2
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 280px; font-size: 0.85rem;">
                        <li class="dropdown-header fw-bold text-uppercase" style="font-size: 0.72rem; color: #64748B;">
                            Alertas Operativas Activas
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#">
                                <span class="pulse-dot amber"></span>
                                <div>
                                    <div class="fw-bold">Combustible Nivel Lote 26B-09</div>
                                    <small class="text-muted">Despacho en curso N750CX</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#">
                                <span class="pulse-dot cyan"></span>
                                <div>
                                    <div class="fw-bold">Pase Chofer VIP Ingresado</div>
                                    <small class="text-muted">Placa VIP-889-CD en Puerta R2</small>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Perfil del Operador / Despachador -->
                <div class="d-flex align-items-center gap-2">
                    <div style="width: 38px; height: 38px; border-radius: 50%; background: #0B192C; color: #00B4D8; display: flex; align-items: center; justify-content: center; font-weight: 700; border: 2px solid #00B4D8;">
                        FM
                    </div>
                    <div class="d-none d-lg-block text-start">
                        <div style="font-size: 0.82rem; font-weight: 700; color: #0B192C; line-height: 1.1;">Cap. Fernando Morales</div>
                        <small style="font-size: 0.7rem; color: #64748B;">Superintendente de Rampa</small>
                    </div>
                </div>
            </div>
        </header>

        <!-- Contenedor del Cuerpo de la Vista -->
        <main class="content-body">
