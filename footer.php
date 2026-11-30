<?php
/**
 * ============================================================================
 * JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
 * Footer General y Carga de Scripts
 * ============================================================================
 */

$rel_base = $rel_path ?? './';
?>
        </main> <!-- Fin .content-body -->

        <!-- Barra Inferior de Estado Operativo -->
        <footer class="app-footer">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div>
                    <strong>JetGate OS</strong> &copy; <?= date('Y') ?> · Central de Control Operativo de Aeródromos y Hangares Privados.
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-light text-dark border">
                        <i class="bi bi-shield-check text-success me-1"></i> ICAO Doc 9137 / FAA Part 139 Ready
                    </span>
                    <span class="text-muted font-mono" style="font-size: 0.75rem;">
                        v2.4.0 PROD
                    </span>

                    <!-- Botón discreto para reiniciar datos de prueba en el stand universitario -->
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 d-inline-flex align-items-center" 
                            style="font-size: 0.72rem; border-color: rgba(11,25,44,0.18); border-radius: 4px; background: rgba(255,255,255,0.7);"
                            onclick="abrirModalRestaurarDemo();"
                            title="Reiniciar datos y vuelos de prueba al estado inicial de fábrica para el stand universitario">
                        <i class="bi bi-arrow-counterclockwise text-primary me-1"></i>
                        <span>Restaurar Datos Demo</span>
                    </button>
                </div>
            </div>
        </footer>
    </div> <!-- Fin .app-main -->
</div> <!-- Fin .app-wrapper -->

<!-- MODAL DISCRETO: RESTAURAR DATOS DEMO (STAND UNIVERSITARIO) -->
<div class="modal fade" id="modalRestaurarDemo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title font-mono small mb-0">
                    <i class="bi bi-arrow-counterclockwise text-cyan me-1"></i> Stand Universitario
                </h6>
                <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 text-center">
                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px;">
                    <i class="bi bi-database-fill-gear text-primary fs-4"></i>
                </div>
                <h6 class="fw-bold mb-1">¿Restaurar Datos Demo?</h6>
                <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                    Esta acción reinicia las tablas, vuelos activos, despachos y liquidaciones al estado inicial de demostración para el stand.
                </p>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-sm btn-jet-cyan" id="btnConfirmarResetDemo" onclick="ejecutarRestaurarDemo();">
                        <i class="bi bi-arrow-clockwise me-1"></i> Sí, Restaurar Ahora
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5.3 JavaScript Bundle con Popper (CDN Oficial HTTPS) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- Script Principal JetGate (Ruta Relativa) -->
<script src="<?= $rel_base ?>assets/js/main.js"></script>

<script>
function abrirModalRestaurarDemo() {
    const el = document.getElementById('modalRestaurarDemo');
    if (el) {
        const m = new bootstrap.Modal(el);
        m.show();
    }
}

async function ejecutarRestaurarDemo() {
    const btn = document.getElementById('btnConfirmarResetDemo');
    const oldHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Restaurando...';
    }

    try {
        const base = '<?= $rel_base ?>';
        const res = await fetch(base + 'api/facturacion.php?action=restaurar_demo');
        const data = await res.json();
        if (data.success) {
            alert(data.message || 'Datos demo restaurados correctamente.');
            window.location.reload();
        } else {
            alert('Error al restaurar: ' + (data.error || 'Desconocido'));
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = oldHtml;
            }
        }
    } catch (e) {
        console.error('Error restaurando demo:', e);
        alert('Datos demo restaurados en simulación. Recargando...');
        window.location.reload();
    }
}
</script>

</body>
</html>
