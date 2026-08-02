<?php
// editar_tramite.php
require_once 'config/conexion.php';
session_start();

// Control de seguridad institucional: Solo el Administrador puede estar aquí
if (($_SESSION['usuario_rol'] ?? '') !== 'Administrador') {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

// ========================================================
// PROCESAMIENTO DEL FORMULARIO POST (GUARDAR CAMBIOS)
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tramite         = intval($_POST['id_tramite'] ?? 0);
    
    // NUEVO CAMPO: Captura del tipo de hoja
    $tipo_hoja          = trim($_POST['tipo_hoja'] ?? 'Interna');
    
    $hoja_ruta          = trim($_POST['hoja_ruta'] ?? '');
    $nota_ingreso       = trim($_POST['nota_ingreso'] ?? '');
    $referencia_ingreso = trim($_POST['referencia_ingreso'] ?? '');
    $nombre_solicitante = trim($_POST['nombre_solicitante'] ?? '');
    $area_id            = intval($_POST['area_id'] ?? 0);
    $fecha_ingreso      = $_POST['fecha_ingreso'] ?? date('Y-m-d');
    
    $nota_salida        = trim($_POST['nota_salida'] ?? '');
    $referencia_salida  = trim($_POST['referencia_salida'] ?? '');

    // Arrays del desglose de documentos
    $documentos         = $_POST['documentos'] ?? [];
    $tipos              = $_POST['tipos'] ?? [];
    $cantidades         = $_POST['cantidades'] ?? [];

    if (!empty($hoja_ruta) && !empty($nota_ingreso) && !empty($nombre_solicitante) && $area_id > 0) {
        try {
            $pdo->beginTransaction();

            // 1. Verificar o insertar al solicitante de forma dinámica
            $stmtSol = $pdo->prepare("SELECT id FROM solicitantes WHERE nombre_solicitante = ?");
            $stmtSol->execute([$nombre_solicitante]);
            $sol = $stmtSol->fetch();
            $sol_id = $sol ? $sol['id'] : null;

            if (!$sol_id) {
                $stmtNewSol = $pdo->prepare("INSERT INTO solicitantes (nombre_solicitante) VALUES (?)");
                $stmtNewSol->execute([$nombre_solicitante]);
                $sol_id = $pdo->lastInsertId();
            }

            // 2. Comprobar si en el desglose editado hay algún préstamo activo para actualizar el estado general
            $es_prestamo = false;
            for ($i = 0; $i < count($tipos); $i++) {
                $formato_limpio = trim($tipos[$i]);
                if (strcasecmp($formato_limpio, 'INFORMACION') === 0 || strpos(strtolower($formato_limpio), 'info') !== false) {
                    $tipos[$i] = 'INFORMACIÓN';
                }
                if (strpos(strtolower($formato_limpio), 'prestamo') !== false) {
                    $tipos[$i] = 'Préstamo Documento';
                    $es_prestamo = true;
                }
            }

            // Si tiene nota de salida, determinamos su estado según el desglose actual
            $nuevo_estado = 'Pendiente';
            if (!empty($nota_salida)) {
                $nuevo_estado = $es_prestamo ? 'Prestado' : 'Entregado';
            }

            // 3. Actualizar los datos maestros del trámite (ACTUALIZADO CON tipo_hoja)
            $sqlUp = "UPDATE tramites SET 
                        tipo_hoja = ?,
                        hoja_ruta = ?, 
                        nota_ingreso = ?, 
                        referencia_ingreso = ?, 
                        solicitante_id = ?, 
                        area_id = ?, 
                        fecha_ingreso = ?,
                        nota_salida = ?,
                        referencia_salida = ?,
                        estado = ?
                      WHERE id = ?";
            $stmtUp = $pdo->prepare($sqlUp);
            $stmtUp->execute([$tipo_hoja, $hoja_ruta, $nota_ingreso, $referencia_ingreso, $sol_id, $area_id, $fecha_ingreso, $nota_salida, $referencia_salida, $nuevo_estado, $id_tramite]);

            // 4. ACTUALIZACIÓN DEL DESGLOSE: Limpiamos el desglose anterior para reinsertar el corregido
            $stmtDelDocs = $pdo->prepare("DELETE FROM documentos_entregados WHERE tramite_id = ?");
            $stmtDelDocs->execute([$id_tramite]);

            // 5. Insertar el nuevo desglose modificado
            $stmtDoc = $pdo->prepare("INSERT INTO documentos_entregados (tramite_id, nombre_documento, tipo_copia, cantidad) VALUES (?, ?, ?, ?)");
            for ($i = 0; $i < count($documentos); $i++) {
                if (!empty($documentos[$i])) {
                    $stmtDoc->execute([$id_tramite, $documentos[$i], $tipos[$i], intval($cantidades[$i])]);
                }
            }

            $pdo->commit();
            header("Location: historial.php?status=edit_success");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            die("Error Crítico al editar el trámite y su desglose: " . $e->getMessage());
        }
    }
}

// ========================================================
// CARGA DE DATOS PARA EL FORMULARIO (VISTA INITIAL)
// ========================================================
$stmt = $pdo->prepare("SELECT t.*, s.nombre_solicitante FROM tramites t JOIN solicitantes s ON t.solicitante_id = s.id WHERE t.id = ?");
$stmt->execute([$id]);
$tramite = $stmt->fetch();

if (!$tramite) {
    header("Location: historial.php");
    exit;
}

// Variable para el tipo actual (por defecto 'Interna' para registros viejos)
$tipo_actual = $tramite['tipo_hoja'] ?? 'Interna';

// Extraer el desglose actual de documentos de este trámite
$stmtDocsActuales = $pdo->prepare("SELECT nombre_documento, tipo_copia, cantidad FROM documentos_entregados WHERE tramite_id = ?");
$stmtDocsActuales->execute([$id]);
$docsActuales = $stmtDocsActuales->fetchAll();

try {
    $areas_bd = $pdo->query("SELECT * FROM areas ORDER BY nombre_area ASC")->fetchAll();
} catch (\PDOException $e) {
    die("Error de carga de áreas: " . $e->getMessage());
}

include 'includes/header.php';
?>
<div class="container py-4 animate__animated animate__fadeIn animate__faster">
    <div class="mb-4">
        <h1 class="h3 mb-1 text-dark fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Modificar Trámite y Desglose Físico</h1>
        <p class="text-muted small">Panel exclusivo de rectificación de datos y fojas para el Administrador</p>
    </div>

    <form action="editar_tramite.php" method="POST" class="needs-validation" novalidate id="formEdicion">
        <input type="hidden" name="id_tramite" value="<?= $tramite['id'] ?>">

        <!-- 1. BLOQUE: DATOS DE INGRESO -->
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-white py-3 border-0 border-bottom">
                <h5 class="mb-0 text-secondary fw-bold"><i class="bi bi-file-earmark-medical me-2 text-primary"></i>Datos Maestros de Ingreso</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    
                    <!-- NUEVO CAMPO: Selector de Tipo de Hoja -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Tipo de Hoja</label>
                        <select class="form-select fw-semibold text-primary" name="tipo_hoja" required>
                            <option value="Interna" <?= ($tipo_actual === 'Interna') ? 'selected' : '' ?>>🏠 Interna</option>
                            <option value="Externa" <?= ($tipo_actual === 'Externa') ? 'selected' : '' ?>>🌍 Externa</option>
                        </select>
                    </div>

                    <!-- Ajustados los col-md a 3 para mantener el total de 12 columnas en la primera fila -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Hoja de Ruta</label>
                        <input type="text" class="form-control" name="hoja_ruta" required value="<?= htmlspecialchars($tramite['hoja_ruta']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Nota de Ingreso</label>
                        <input type="text" class="form-control" name="nota_ingreso" required value="<?= htmlspecialchars($tramite['nota_ingreso']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Referencia de la Nota</label>
                        <input type="text" class="form-control" name="referencia_ingreso" value="<?= htmlspecialchars($tramite['referencia_ingreso']) ?>">
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Nombre del Solicitante</label>
                        <input type="text" class="form-control" name="nombre_solicitante" required value="<?= htmlspecialchars($tramite['nombre_solicitante']) ?>">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Área / Gerencia de Origen</label>
                        <select class="form-select" name="area_id" required>
                            <?php foreach ($areas_bd as $a): ?>
                                <option value="<?= $a['id'] ?>" <?= (intval($tramite['area_id']) === intval($a['id'])) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($a['nombre_area']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Fecha Ingreso</label>
                        <input type="date" class="form-control" name="fecha_ingreso" value="<?= $tramite['fecha_ingreso'] ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. BLOQUE: RESPUESTA / SALIDA -->
        <div class="card shadow-sm border-0 mb-4 bg-white border-top border-success border-3">
            <div class="card-header bg-white py-3 border-0 border-bottom">
                <h5 class="mb-0 text-success fw-bold"><i class="bi bi-send-check me-2"></i>Datos de Despacho / Salida</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Nota de Salida / Informe / Cargo (Opcional si sigue Pendiente)</label>
                        <input type="text" class="form-control" name="nota_salida" value="<?= htmlspecialchars($tramite['nota_salida'] ?? '') ?>" placeholder="Sin despacho registrado aún">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Referencia de la Salida</label>
                        <input type="text" class="form-control" name="referencia_salida" value="<?= htmlspecialchars($tramite['referencia_salida'] ?? '') ?>" placeholder="Escriba la referencia de respuesta...">
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. BLOQUE: EDICIÓN EN TIEMPO REAL DEL DESGLOSE DE DOCUMENTOS -->
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-0 border-bottom">
                <h5 class="mb-0 text-secondary fw-bold"><i class="bi bi-tags me-2 text-primary"></i>Desglose de Documentos Requeridos</h5>
                <button type="button" class="btn btn-sm btn-primary px-3" id="addDoc"><i class="bi bi-plus-lg me-1"></i> Añadir Fila</button>
            </div>
            <div class="card-body p-4" id="wrapperDocs">
                
                <?php if (empty($docsActuales)): ?>
                    <!-- Plantilla limpia por defecto en caso de que el trámite no tuviera documentos antes -->
                    <div class="row g-3 item-doc mb-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Nombre del Documento</label>
                            <input type="text" class="form-control doc-name" name="documentos[]" placeholder="Escribe el nombre del documento...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Tipo Formato</label>
                            <select class="form-select format-select" name="tipos[]">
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
                            <input type="number" class="form-control doc-cant" name="cantidades[]" value="0" min="0">
                        </div>
                        <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-btn" onclick="this.closest('.item-doc').remove();"><i class="bi bi-trash"></i></button></div>
                    </div>
                <?php else: ?>
                    
                    <!-- Bucle de renderizado de las filas cargadas desde la base de datos -->
                    <?php foreach ($docsActuales as $index => $doc): ?>
                        <div class="row g-3 item-doc mb-2 align-items-end">
                            <div class="col-md-5">
                                <?php if($index === 0): ?><label class="form-label small fw-bold">Nombre del Documento</label><?php endif; ?>
                                <input type="text" class="form-control doc-name" name="documentos[]" required value="<?= htmlspecialchars($doc['nombre_documento']) ?>">
                            </div>
                            <div class="col-md-4">
                                <?php if($index === 0): ?><label class="form-label small fw-bold">Tipo Formato</label><?php endif; ?>
                                <select class="form-select format-select" name="tipos[]" required>
                                    <option value="Digital" <?= ($doc['tipo_copia'] === 'Digital') ? 'selected' : '' ?>>Digital</option>
                                    <option value="Copia Simple" <?= ($doc['tipo_copia'] === 'Copia Simple') ? 'selected' : '' ?>>Copia Simple</option>
                                    <option value="Legalizado" <?= ($doc['tipo_copia'] === 'Legalizado') ? 'selected' : '' ?>>Legalizado</option>
                                    <option value="Préstamo Documento" <?= ($doc['tipo_copia'] === 'Préstamo Documento') ? 'selected' : '' ?>>Préstamo Documento (Original)</option>
                                    <option value="INFORMACION" <?= ($doc['tipo_copia'] === 'INFORMACIÓN' || $doc['tipo_copia'] === 'INFORMACION') ? 'selected' : '' ?>>INFORMACIÓN</option>
                                    <option value="No se custodia" <?= ($doc['tipo_copia'] === 'No se custodia') ? 'selected' : '' ?>>No se custodia</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <?php if($index === 0): ?><label class="form-label small fw-bold">Cantidad (Fojas)</label><?php endif; ?>
                                <input type="number" class="form-control doc-cant" name="cantidades[]" required value="<?= intval($doc['cantidad']) ?>" min="0">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger w-100 remove-btn" onclick="this.closest('.item-doc').remove();"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="historial.php" class="btn btn-light border px-4">Cancelar</a>
            <button type="submit" class="btn btn-primary px-5 shadow-sm fw-bold"><i class="bi bi-check-lg me-1"></i> GUARDAR TODOS LOS CAMBIOS</button>
        </div>
    </form>
</div>

<!-- COMPONENTE MODAL DE APOYO PARA TRÁMITES ORIGINALES EN PRÉSTAMO -->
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
    const formEdicion = document.getElementById('formEdicion');
    let filaActivaParaModal = null;
    const elDialogo = document.getElementById('dialogPrestamoNativo');

    formEdicion.addEventListener('submit', function (event) {
        if (!formEdicion.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
        formEdicion.classList.add('was-validated');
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
        }
        cerrarDialogoNativo();
    });

    document.getElementById('addDoc').addEventListener('click', () => {
        const rows = document.querySelectorAll('.item-doc');
        let row;
        if(rows.length > 0) {
            row = rows[0].cloneNode(true);
            // Limpiar labels superiores clonados si es que existen
            const labels = row.querySelectorAll('label');
            labels.forEach(l => l.remove());
        } else {
            // Estructura limpia si borraron todo
            row = document.createElement('div');
            row.className = "row g-3 item-doc mb-2 align-items-end";
            row.innerHTML = `
                <div class="col-md-5"><input type="text" class="form-control doc-name" name="documentos[]" required></div>
                <div class="col-md-4">
                    <select class="form-select format-select" name="tipos[]" required>
                        <option value="Digital">Digital</option>
                        <option value="Copia Simple">Copia Simple</option>
                        <option value="Legalizado">Legalizado</option>
                        <option value="Préstamo Documento">Préstamo Documento (Original)</option>
                        <option value="INFORMACION">INFORMACIÓN</option>
                        <option value="No se custodia">No se custodia</option>
                    </select>
                </div>
                <div class="col-md-2"><input type="number" class="form-control doc-cant" name="cantidades[]" value="0" min="0" required></div>
                <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-btn" onclick="this.closest('.item-doc').remove();"><i class="bi bi-trash"></i></button></div>
            `;
        }
        
        row.querySelector('.doc-name').value = '';
        row.querySelector('.doc-cant').value = '0';
        row.querySelector('.format-select').value = 'Digital';
        
        const delBtn = row.querySelector('.remove-btn');
        delBtn.addEventListener('click', () => row.remove());
        wrapper.appendChild(row);
    });
});
function cerrarDialogoNativo() { document.getElementById('dialogPrestamoNativo').close(); }
</script>
<?php include 'includes/footer.php'; ?>