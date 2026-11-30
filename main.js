/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * JavaScript Principal - Vanilla JS
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initZuluClock();
    initTooltips();
});

/**
 * Control del menú lateral colapsable (Responsive Mobile & Desktop)
 */
function initSidebar() {
    const sidebar = document.getElementById('appSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const overlay = document.getElementById('sidebarOverlay');

    if (!sidebar || !toggleBtn) return;

    const toggle = () => {
        sidebar.classList.toggle('show');
        if (overlay) {
            overlay.classList.toggle('show');
        }
    };

    toggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        toggle();
    });

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    // Cerrar sidebar al presionar Escape en móvil
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            if (overlay) overlay.classList.remove('show');
        }
    });
}

/**
 * Reloj Operativo en Tiempo Real: UTC / Zulu Time & Hora Local
 */
function initZuluClock() {
    const utcElement = document.getElementById('liveUtcClock');
    const localElement = document.getElementById('liveLocalClock');

    function updateClocks() {
        const now = new Date();

        // UTC Zulu Time
        if (utcElement) {
            const h = String(now.getUTCHours()).padStart(2, '0');
            const m = String(now.getUTCMinutes()).padStart(2, '0');
            const s = String(now.getUTCSeconds()).padStart(2, '0');
            utcElement.textContent = `${h}:${m}:${s}Z`;
        }

        // Hora Local
        if (localElement) {
            const lh = String(now.getHours()).padStart(2, '0');
            const lm = String(now.getMinutes()).padStart(2, '0');
            localElement.textContent = `${lh}:${lm} LT`;
        }
    }

    updateClocks();
    setInterval(updateClocks, 1000);
}

/**
 * Inicialización de tooltips de Bootstrap si están presentes
 */
function initTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
    }
}
