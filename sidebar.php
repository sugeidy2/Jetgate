<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * Sidebar de Navegación Lateral (Responsive)
 * ============================================================================
 */

// Asegurar prefijo de ruta relativa si no está definido
$rel_base = $rel_path ?? './';
$current_page = $current_page ?? 'dashboard';
?>

<!-- Menú Lateral Colapsable -->
<aside class="app-sidebar" id="appSidebar">
    <!-- Logotipo y Nombre del Aeródromo -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-airplane-engines-fill"></i>
        </div>
        <div class="brand-text">
            <h1>JETGATE</h1>
            <span>Command Center</span>
        </div>
    </div>

    <!-- Navegación de Módulos Operativos -->
    <div class="sidebar-nav-container">
        <!-- SECCIÓN: CONTROL CENTRAL -->
        <div class="nav-category">Centro de Control</div>
        <a href="<?= $rel_base ?>index.php" class="sidebar-link <?= ($current_page === 'dashboard') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard Principal</span>
        </a>

        <!-- SECCIÓN: OPERACIONES AÉREAS -->
        <div class="nav-category">Operaciones Aéreas</div>
        <a href="<?= $rel_base ?>modulos/operaciones.php" class="sidebar-link <?= ($current_page === 'operaciones') ? 'active' : '' ?>">
            <i class="bi bi-broadcast"></i>
            <span>Vuelos & Rampa (PPR)</span>
        </a>
        <a href="<?= $rel_base ?>modulos/hangares.php" class="sidebar-link <?= ($current_page === 'hangares') ? 'active' : '' ?>">
            <i class="bi bi-building"></i>
            <span>Hangares & Towing</span>
        </a>

        <!-- SECCIÓN: SERVICIOS EN TIERRA -->
        <div class="nav-category">Servicios Terrestres</div>
        <a href="<?= $rel_base ?>modulos/handling.php" class="sidebar-link <?= ($current_page === 'handling' || $current_page === 'combustible') ? 'active' : '' ?>">
            <i class="bi bi-fuel-pump-fill"></i>
            <span>Combustible &amp; GSE (Handling)</span>
        </a>
        <a href="<?= $rel_base ?>modulos/vip.php" class="sidebar-link <?= ($current_page === 'vip' || $current_page === 'fbo') ? 'active' : '' ?>">
            <i class="bi bi-cup-hot-fill"></i>
            <span>FBO &amp; VIP Lounge (CIQ)</span>
        </a>

        <!-- SECCIÓN: SEGURIDAD & ADMINISTRACIÓN -->
        <div class="nav-category">Seguridad & Finanzas</div>
        <a href="<?= $rel_base ?>modulos/seguridad.php" class="sidebar-link <?= ($current_page === 'seguridad') ? 'active' : '' ?>">
            <i class="bi bi-shield-lock-fill"></i>
            <span>Seguridad & Pases QR</span>
        </a>
        <a href="<?= $rel_base ?>modulos/facturacion.php" class="sidebar-link <?= ($current_page === 'facturacion') ? 'active' : '' ?>">
            <i class="bi bi-receipt-cutoff"></i>
            <span>Tarifas & Facturación</span>
        </a>
    </div>

    <!-- Estado del Radar y Enlace en Vivo -->
    <div class="sidebar-footer">
        <div class="radar-status-box">
            <span class="pulse-dot emerald"></span>
            <div style="flex: 1; overflow: hidden;">
                <div style="font-size: 0.76rem; font-weight: 700; color: #FFFFFF; text-transform: uppercase;">
                    Radar ADS-B Online
                </div>
                <div style="font-size: 0.70rem; color: #00B4D8; white-space: nowrap; text-overflow: ellipsis; overflow: hidden;">
                    Aeródromo SVMI / Base 100%
                </div>
            </div>
            <i class="bi bi-radar" style="color: #00B4D8; font-size: 1.3rem;"></i>
        </div>
    </div>
</aside>

<!-- Fondo oscurecido para móviles -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
