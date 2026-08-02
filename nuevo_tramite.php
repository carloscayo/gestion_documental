<?php
// nuevo_tramite.php
require_once 'config/conexion.php';
include 'includes/header.php'; 

if ($_SESSION['usuario_rol'] === 'Consulta') { 
    header("Location: index.php"); 
    exit; 
}

try {
    $solicitantes = $pdo->query("SELECT * FROM solicitantes ORDER BY nombre_solicitante ASC")->fetchAll();
    $areas_bd = $pdo->query("SELECT * FROM areas ORDER BY nombre_area ASC")->fetchAll();
} catch (\PDOException $e) {
    die("Error de carga: " . $e->getMessage());
}

$area_seleccionada = isset($_GET['area_nueva_id']) ? intval($_GET['area_nueva_id']) : 0;
?>
<div class="container animate__animated animate__fadeIn animate__faster">
    
    <?php if (isset($_GET['status']) && $_GET['status'] === 'duplicate'): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2"></i> 
            <strong>¡Error de Registro!</strong> La Hoja de Ruta <span class="badge bg-danger px-2 py-1">"<?= htmlspecialchars($_GET['hr'] ?? '') ?>"</span> ya fue ingresada previamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'area_success'): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2 text-success"></i> 
            <strong>¡Área Registrada!</strong> Nueva oficina añadida correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error_area'])): ?>
        <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i> 
            <?= htmlspecialchars($_GET['error_area']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="modulos/registrar_tramite.php" method="POST" class="needs-validation" novalidate>
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="mb-0 text-secondary fw-bold">
                    <i class="bi bi-file-earmark-medical me-2 text-primary"></i>Registrar Ingreso de Documentación
                </h5>
            </div>
            <div class="card-body p-4 pt-0">
                <div class="row g-3">
                    
                    <!-- NUEVO CAMPO: TIPO DE HOJA DE RUTA -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Tipo de Hoja</label>
                        <select class="form-select fw-semibold text-primary" name="tipo_hoja" required>
                            <option value="Interna" <?= (($_GET['pre_tipo'] ?? '') === 'Interna') ? 'selected' : '' ?>>🏠 Interna</option>
                            <option value="Externa" <?= (($_GET['pre_tipo'] ?? '') === 'Externa') ? 'selected' : '' ?>>🌍 Externa</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Hoja de Ruta</label>
                        <input type="text" class="form-control" name="hoja_ruta" required placeholder="Ej: HR-0158/2026" value="<?= htmlspecialchars($_GET['pre_hr'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Nota de Ingreso</label>
                        <input type="text" class="form-control" name="nota_ingreso" required placeholder="Ej: N°002/2026" value="<?= htmlspecialchars($_GET['pre_ni'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Referencia</label>
                        <input type="text" class="form-control" name="referencia_ingreso" placeholder="Ej: SOLICITUD DE..." value="<?= htmlspecialchars($_GET['pre_ref'] ?? '') ?>">
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nombre del Solicitante</label>
                        <input type="text" class="form-control" name="nombre_solicitante" list="lista-sol" required placeholder="Ej: Ing. Juan Pérez" value="<?= htmlspecialchars($_GET['pre_sol'] ?? '') ?>">
                        <datalist id="lista-sol">
                            <?php foreach ($solicitantes as $s): ?><option value="<?= htmlspecialchars($s['nombre_solicitante']) ?>"><?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Área / Gerencia de Origen</label>
                        <div class="input-group">
                            <select class="form-select" name="area_id" id="select-area" required>
                                <option value="">-- Seleccione el Área u Oficina --</option>
                                <?php foreach ($areas_bd as $a): ?>
                                    <option value="<?= $a['id'] ?>" <?= ($area_seleccionada === intval($a['id'])) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($a['nombre_area']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-outline-primary" type="button" onclick="abrirVentanaArea();" title="Adicionar nueva área">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Fecha Ingreso</label>
                        <input type="date" class="form-control" name="fecha_ingreso" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-light border px-4">Cancelar</a>
            <button type="submit" class="btn btn-success px-5 shadow-sm fw-semibold"><i class="bi bi-save me-1"></i> Guardar Trámite</button>
        </div>
    </form>
</div>

<!-- MODAL NATIVO PARA NUEVA ÁREA -->
<dialog id="customDialogArea" style="border: none; border-radius: 16px; padding: 0; width: 100%; max-width: 500px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
    <div style="background: #f8fafc; padding: 1rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
        <h5 style="margin: 0; font-weight: 700; color: #1e293b;"><i class="bi bi-building-add text-primary me-2"></i>Nueva Área / Gerencia</h5>
        <button type="button" onclick="cerrarVentanaArea();" style="background: none; border: none; font-size: 1.25rem; color: #64748b; cursor: pointer;">&times;</button>
    </div>
    
    <form action="modulos/ajax_adicionar_area.php" method="POST" id="form-directo-area">
        <!-- ESPEJO DE DATOS ACTUALIZADO CON TIPO DE HOJA -->
        <input type="hidden" name="mirror_tipo" id="mirror_tipo">
        <input type="hidden" name="mirror_hr" id="mirror_hr">
        <input type="hidden" name="mirror_ni" id="mirror_ni">
        <input type="hidden" name="mirror_ref" id="mirror_ref">
        <input type="hidden" name="mirror_sol" id="mirror_sol">

        <div style="padding: 1.5rem;">
            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.85rem; font-weight: 600; color: #475569;">Nombre Oficial de la Oficina o Departamento</label>
            <input type="text" class="form-control" name="nombre_area" required autocomplete="off" style="border-radius: 10px;" placeholder="Ej: UNIDAD DE LOGÍSTICA">
        </div>
        
        <div style="background: #f8fafc; padding: 1rem 1.5rem; display: flex; justify-content: flex-end; gap: 0.5rem; border-top: 1px solid #e2e8f0;">
            <button type="button" class="btn btn-sm btn-light border" onclick="cerrarVentanaArea();">Cancelar</button>
            <button type="submit" class="btn btn-sm btn-primary fw-bold px-3 text-white" style="background-color: #2563eb; border: none;">
                <i class="bi bi-check-lg me-1"></i> Registrar Área
            </button>
        </div>
    </form>
</dialog>

<script>
const miDialogo = document.getElementById('customDialogArea');

function abrirVentanaArea() {
    // Espejar datos antes de abrir (incluyendo el nuevo tipo)
    document.getElementById('mirror_tipo').value = document.querySelector('select[name="tipo_hoja"]').value;
    document.getElementById('mirror_hr').value = document.querySelector('input[name="hoja_ruta"]').value;
    document.getElementById('mirror_ni').value = document.querySelector('input[name="nota_ingreso"]').value;
    document.getElementById('mirror_ref').value = document.querySelector('input[name="referencia_ingreso"]').value;
    document.getElementById('mirror_sol').value = document.querySelector('input[name="nombre_solicitante"]').value;
    
    miDialogo.showModal();
}

function cerrarVentanaArea() {
    miDialogo.close();
}

miDialogo.addEventListener('click', e => {
    const dialogDimensions = miDialogo.getBoundingClientRect();
    if (e.clientX < dialogDimensions.left || e.clientX > dialogDimensions.right || e.clientY < dialogDimensions.top || e.clientY > dialogDimensions.bottom) {
        miDialogo.close();
    }
});
</script>

<style>
    dialog::backdrop {
        background: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(4px);
    }
</style>

<?php include 'includes/footer.php'; ?>