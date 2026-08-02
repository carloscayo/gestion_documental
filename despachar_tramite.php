<?php
// despachar_tramite.php
require_once 'config/conexion.php';
session_start();

if (!isset($_SESSION['usuario_role']) && !isset($_SESSION['usuario_rol']) || ($_SESSION['usuario_rol'] ?? $_SESSION['usuario_role']) === 'Consulta') { 
    header("Location: index.php"); 
    exit; 
}

// ========================================================
// PROCESAMIENTO DEL FORMULARIO POST
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tramite = intval($_POST['id_tramite'] ?? 0);
    $nota_salida = trim($_POST['nota_salida'] ?? '');
    $referencia_salida = trim($_POST['referencia_salida'] ?? '');
    $fecha_salida = $_POST['fecha_salida'] ?? date('Y-m-d');

    $documentos = $_POST['documentos'] ?? [];
    $tipos = $_POST['tipos'] ?? [];
    $cantidades = $_POST['cantidades'] ?? [];

    // AUDITORÍA DE SALIDA: Guardar ID de usuario que responde el trámite
    $id_usuario_despacho = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : null;

    if ($id_tramite > 0 && !empty($nota_salida)) {
        try {
            $pdo->beginTransaction();

            $es_prestamo = false;
            for ($i = 0; $i < count($tipos); $i++) {
                $formato_limpio = trim($tipos[$i]);
                if (strpos(strtolower($formato_limpio), 'prestamo') !== false || (strpos($formato_limpio, 'Pr') !== false && strpos($formato_limpio, 'stamo') !== false)) {
                    $tipos[$i] = 'Préstamo Documento';
                    $es_prestamo = true;
                }
            }

            $nuevo_estado = $es_prestamo ? 'Prestado' : 'Entregado';

            // Guardar datos y vincular el usuario responsable que responde
            $stmt = $pdo->prepare("UPDATE tramites SET nota_salida = ?, referencia_salida = ?, fecha_salida = ?, estado = ?, usuario_despacho_id = ? WHERE id = ?");
            $stmt->execute([$nota_salida, $referencia_salida, $fecha_salida, $nuevo_estado, $id_usuario_despacho, $id_tramite]);

            $stmtDoc = $pdo->prepare("INSERT INTO documentos_entregados (tramite_id, nombre_documento, tipo_copia, cantidad) VALUES (?, ?, ?, ?)");
            for ($i = 0; $i < count($documentos); $i++) {
                if (!empty($documentos[$i])) {
                    $formato_fila = trim($tipos[$i]);
                    
                    if (strcasecmp($formato_fila, 'INFORMACION') === 0 || strpos(strtolower($formato_fila), 'info') !== false) {
                        $formato_fila = 'INFORMACIÓN';
                    }
                    if (strpos(strtolower($formato_fila), 'prestamo') !== false) {
                        $formato_fila = 'Préstamo Documento';
                    }
                    $stmtDoc->execute([$id_tramite, $documentos[$i], $formato_fila, intval($cantidades[$i])]);
                }
            }

            $pdo->commit();
            header("Location: index.php?status=success");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            die("Error en Despacho: " . $e->getMessage());
        }
    }
}

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT t.*, s.nombre_solicitante FROM tramites t JOIN solicitantes s ON t.solicitante_id = s.id WHERE t.id = ? AND t.estado = 'Pendiente'");
$stmt->execute([$id]);
$tramite = $stmt->fetch();
if (!$tramite) { header("Location: index.php"); exit; }

include 'includes/header.php';
?>
<div class="container animate__animated animate__fadeIn animate__faster">
    <form action="despachar_tramite.php" method="POST" class="needs-validation" novalidate id="formDespacho">
        <input type="hidden" name="id_tramite" value="<?= $tramite['id'] ?>">
        
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-warning-subtle py-3 border-0">
                <h5 class="mb-0 text-dark fw-bold"><i class="bi bi-pencil-square me-2"></i>Registrar Datos de Respuesta</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nota de Salida / Informe / Cargo</label>
                        <input type="text" class="form-control" name="nota_salida" required placeholder="Ej: PRÉSTAMO-SIAH N°04/2026">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Referencia de la Salida</label>
                        <input type="text" class="form-control" name="referencia_salida" required placeholder="Ej: ENTREGA EN CALIDAD DE PRÉSTAMO TEMPORAL">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Fecha de Salida / Préstamo</label>
                        <input type="date" class="form-control" name="fecha_salida" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-0">
                <h5 class="mb-0 text-secondary fw-bold"><i class="bi bi-tags me-2 text-primary"></i>Desglose de Documentos Requeridos</h5>
                <button type="button" class="btn btn-sm btn-primary px-3" id="addDoc"><i class="bi bi-plus-lg me-1"></i> Añadir Fila</button>
            </div>
            <div class="card-body p-4 pt-0" id="wrapperDocs">
                <div class="row g-3 item-doc mb-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Nombre del Documento</label>
                        <input type="text" class="form-control doc-name" name="documentos[]" required placeholder="Ej: Escribe el nombre del documento aquí...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Tipo Formato</label>
                        <select class="form-select format-select" name="tipos[]" required>
                            <option value="Digital">Digital</option>
                            <option value="Copia Simple">Copia Simple</option>
                            <option value="Legalizado">Legalizado</option>
                            <option value="Préstamo Documento">Préstamo Documento (Original)</option>
                            <option value="INFORMACION">INFORMACIÓN</option>
                            <option value="No se custodia">No se custodia</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Cantidad (Fojas)</label>
                        <input type="number" class="form-control doc-cant" name="cantidades[]" value="0" min="0" required>
                    </div>
                    <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-btn" disabled><i class="bi bi-trash"></i></button></div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-light border px-4">Cancelar</a>
            <button type="submit" class="btn btn-warning px-5 shadow-sm fw-bold text-dark" style="background-color: #f59e0b; border: none;">FINALIZAR Y REGISTRAR</button>
        </div>
    </form>
</div>

<dialog id="dialogPrestamoNativo" style="border: none; border-radius: 16px; padding: 0; width: 100%; max-width: 500px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3);">
    <div style="background: #1e3a8a; color:#ffffff; padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
        <h5 style="margin: 0; font-weight: 700;"><i class="bi bi-folder-symlink me-2" style="color: #f59e0b;"></i>Especificaciones del Préstamo Original</h5>
        <button type="button" onclick="cerrarDialogoNativo();" style="background: none; border: none; font-size: 1.5rem; color: #ffffff; cursor: pointer; line-height:1;">&times;</button>
    </div>
    <div style="padding: 1.5rem;">
        <div class="mb-3">
            <label class="form-label small fw-bold text-secondary">Tipo de Soporte Físico</label>
            <select class="form-select" id="modalSoporte">
                <option value="Folder/ carpetilla">Folder/ carpetilla</option>
                <option value="Legajo">Legajo</option>
                <option value="Anillado">Anillado</option>
                <option value="Empastado">Empastado</option>
                <option value="Archivador de palanca">Archivador de palanca</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-bold text-secondary">Estado del Documento</label>
            <select class="form-select" id="modalEstadoDoc">
                <option value="Buen estado">Buen estado (Completo)</option>
                <option value="Regular">Regular</option>
                <option value="Deteriorado">Deteriorado</option>
            </select>
        </div>
        <div class="mb-1">
            <label class="form-label small fw-bold text-secondary">Descripción Adicional</label>
            <textarea class="form-control small" id="modalDescripcion" rows="2" placeholder="Ej: Consta de 45 fojas..."></textarea>
        </div>
    </div>
    <div style="background: #f8fafc; padding: 1rem 1.5rem; display: flex; justify-content: flex-end; border-top: 1px solid #e2e8f0;">
        <button type="button" class="btn btn-primary w-100 fw-bold py-2 shadow-sm" id="btnGuardarDialogNativo" style="background-color: #2563eb; border: none;">VINCULAR DATOS AL TRÁMITE</button>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.getElementById('wrapperDocs');
    const formDespacho = document.getElementById('formDespacho');
    let filaActivaParaModal = null;
    const elDialogo = document.getElementById('dialogPrestamoNativo');

    formDespacho.addEventListener('submit', function (event) {
        if (!formDespacho.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
        formDespacho.classList.add('was-validated');
    }, false);

    wrapper.addEventListener('change', function(e) {
        if(e.target && e.target.classList.contains('format-select')) {
            const fila = e.target.closest('.item-doc');
            if(e.target.value === 'Préstamo Documento') {
                filaActivaParaModal = fila;
                document.getElementById('modalSoporte').value = 'Folder/ carpetilla';
                document.getElementById('modalEstadoDoc').value = 'Buen estado';
                document.getElementById('modalDescripcion').value = '';
                elDialogo.showModal();
            }
        }
    });

    document.getElementById('btnGuardarDialogNativo').addEventListener('click', function() {
        if(filaActivaParaModal) {
            const inputNombre = filaActivaParaModal.querySelector('.doc-name');
            const soporte = document.getElementById('modalSoporte').value;
            const estado = document.getElementById('modalEstadoDoc').value;
            const descripcion = document.getElementById('modalDescripcion').value.trim();
            
            let nombreUsuario = inputNombre.value.split(' [Soporte:')[0].trim();
            if(nombreUsuario === "") { nombreUsuario = "Expediente Original"; }
            
            let textoFinal = `${nombreUsuario} [Soporte: ${soporte} / Estado: ${estado}`;
            if(descripcion !== "") { textoFinal += ` / Obs: ${descripcion}`; }
            textoFinal += `]`;
            
            inputNombre.value = textoFinal;
            inputNombre.classList.add('is-valid');
        }
        cerrarDialogoNativo();
    });

    document.getElementById('addDoc').addEventListener('click', () => {
        const rows = document.querySelectorAll('.item-doc');
        const row = rows[0].cloneNode(true);
        row.querySelector('.doc-name').value = '';
        row.querySelector('.doc-name').classList.remove('is-valid', 'is-invalid');
        row.querySelector('.doc-cant').value = '0';
        row.querySelector('.format-select').value = 'Digital';
        
        const delBtn = row.querySelector('.remove-btn');
        delBtn.removeAttribute('disabled');
        delBtn.addEventListener('click', () => row.remove());
        wrapper.appendChild(row);
    });
});
function cerrarDialogoNativo() { document.getElementById('dialogPrestamoNativo').close(); }
</script>
<?php include 'includes/footer.php'; ?>