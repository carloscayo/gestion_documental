<?php
// index.php
require_once 'config/conexion.php';
include 'includes/header.php';

// Asegurar que la sesión esté capturada correctamente para identificar al operador
$mi_id_usuario = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : 0;

try {
    // 1. CONTADORES RESTRENGIDOS POR USUARIO
    $stmt1 = $pdo->prepare("SELECT COUNT(*) FROM tramites WHERE estado = 'Pendiente' AND usuario_id = ?");
    $stmt1->execute([$mi_id_usuario]);
    $cantPendientes = $stmt1->fetchColumn();

    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tramites WHERE estado = 'Entregado' AND usuario_id = ?");
    $stmt2->execute([$mi_id_usuario]);
    $cantEntregados = $stmt2->fetchColumn();

    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM tramites WHERE estado = 'Prestado' AND usuario_id = ?");
    $stmt3->execute([$mi_id_usuario]);
    $cantPrestados  = $stmt3->fetchColumn();

    // Sumatoria de fojas solo de los documentos de trámites que pertenecen a este usuario
    $stmt4 = $pdo->prepare("SELECT SUM(d.cantidad) FROM documentos_entregados d 
                            JOIN tramites t ON d.tramite_id = t.id 
                            WHERE t.usuario_id = ?");
    $stmt4->execute([$mi_id_usuario]);
    $totalFojas = $stmt4->fetchColumn() ?? 0;

    // 2. ALERTAS DE RECURRENCIA FILTRADAS POR EL OPERADOR ACTIVO
    $stmtRec = $pdo->prepare("SELECT d.nombre_documento, COUNT(*) as repeticiones 
                              FROM documentos_entregados d 
                              JOIN tramites t ON d.tramite_id = t.id 
                              WHERE t.usuario_id = ?
                              GROUP BY d.nombre_documento 
                              HAVING repeticiones >= 3 
                              ORDER BY repeticiones DESC");
    $stmtRec->execute([$mi_id_usuario]);
    $recurrentes = $stmtRec->fetchAll();

    // 3. BANDEJA PENDIENTE: SOLO REGISTROS DEL USUARIO
    $stmtPend = $pdo->prepare("SELECT t.id, t.hoja_ruta, t.nota_ingreso, t.referencia_ingreso, t.fecha_ingreso, a.nombre_area as area, s.nombre_solicitante 
                               FROM tramites t 
                               JOIN solicitantes s ON t.solicitante_id = s.id 
                               JOIN areas a ON t.area_id = a.id 
                               WHERE t.estado = 'Pendiente' AND t.usuario_id = ? 
                               ORDER BY t.fecha_ingreso ASC");
    $stmtPend->execute([$mi_id_usuario]);
    $listaPendientes = $stmtPend->fetchAll();

    // 4. CONTROL DE PRESTADOS: SOLO EXPEDIENTES PRESTADOS POR ESTE USUARIO
    $stmtPrest = $pdo->prepare("SELECT t.id, t.hoja_ruta, t.nota_salida, t.fecha_salida, a.nombre_area as area, s.nombre_solicitante 
                                FROM tramites t 
                                JOIN solicitantes s ON t.solicitante_id = s.id 
                                JOIN areas a ON t.area_id = a.id 
                                WHERE t.estado = 'Prestado' AND t.usuario_id = ? 
                                ORDER BY t.fecha_salida ASC");
    $stmtPrest->execute([$mi_id_usuario]);
    $listaPrestados = $stmtPrest->fetchAll();

} catch (\PDOException $e) {
    die("Error en panel: " . $e->getMessage());
}
?>
<div class="container py-4">
    <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 p-3 d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill fs-5 me-3 text-success"></i>
            <div><strong>Trámite procesado:</strong> Los registros de salida se actualizaron de manera conforme.</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'returned'): ?>
        <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4 p-3 d-flex align-items-center" role="alert">
            <i class="bi bi-arrow-down-left-circle-fill fs-5 me-3 text-info"></i>
            <div><strong>¡Devolución Confirmada!</strong> El expediente original retornó al estante y el cargo ha sido liberado.</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 mb-1 text-dark fw-bold" style="letter-spacing: -0.5px;">Mi Panel Personal 2026</h1>
            <p class="text-muted small mb-0"><i class="bi bi-person-workspace me-1"></i> Mostrando únicamente tus hojas de ruta registradas</p>
        </div>
        <?php if ($_SESSION['usuario_rol'] !== 'Consulta'): ?>
            <a href="nuevo_tramite.php" class="btn btn-primary shadow-sm d-inline-flex align-items-center justify-content-center gap-2 px-4 py-2">
                <i class="bi bi-plus-lg fs-6"></i> <span>Registrar Nuevo Tránsito</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- TARJETAS DE MÉTRICAS PROPIAS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card card-interactive p-3 bg-white h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-warning-subtle text-warning rounded-4"><i class="bi bi-clock-history fs-4 d-block"></i></div>
                    <div>
                        <span class="text-muted small d-block fw-semibold text-uppercase" style="font-size:0.68rem; letter-spacing: 0.5px;">Mis Pendientes</span>
                        <h3 class="mb-0 fw-bold text-dark mt-1"><?= $cantPendientes ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-interactive p-3 bg-white h-100 border-start border-danger border-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-danger-subtle text-danger rounded-4"><i class="bi bi-folder-symlink-fill fs-4 d-block"></i></div>
                    <div>
                        <span class="text-muted small d-block fw-semibold text-uppercase" style="font-size:0.68rem; letter-spacing: 0.5px;">Mis Préstamos</span>
                        <h3 class="mb-0 fw-bold text-danger mt-1"><?= $cantPrestados ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-interactive p-3 bg-white h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-success-subtle text-success rounded-4"><i class="bi bi-check2-circle fs-4 d-block"></i></div>
                    <div>
                        <span class="text-muted small d-block fw-semibold text-uppercase" style="font-size:0.68rem; letter-spacing: 0.5px;">Mis Despachos</span>
                        <h3 class="mb-0 fw-bold text-dark mt-1"><?= $cantEntregados ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-interactive p-3 bg-white h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-primary-subtle text-primary rounded-4"><i class="bi bi-journal-text fs-4 d-block"></i></div>
                    <div>
                        <span class="text-muted small d-block fw-semibold text-uppercase" style="font-size:0.68rem; letter-spacing: 0.5px;">Mis Fojas</span>
                        <h3 class="mb-0 fw-bold text-dark mt-1"><?= $totalFojas ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CONTROL DE EXPEDIENTES PROPIOS PRESTADOS -->
    <?php if (!empty($listaPrestados)): ?>
        <div class="card bg-white mb-4 shadow-sm border-top border-danger border-3 overflow-hidden">
            <div class="card-header bg-white py-3 px-4 border-0 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 text-danger fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill animate__animated animate__flash animate__infinite"></i> 
                    Mis Expedientes Originales Prestados
                </h5>
                <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1.5 fw-bold small"><?= count($listaPrestados) ?> míos</span>
            </div>
            <div class="card-body p-0 border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-muted border-bottom">
                            <tr>
                                <th class="ps-4">Código / Hoja de Ruta</th>
                                <th>Servidor Responsable / Área Destino</th>
                                <th class="text-center">Fecha Salida</th>
                                <th class="text-center">Tiempo Transcurrido</th>
                                <th class="text-center pe-4">Acción de Control</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($listaPrestados as $lp): 
                                $fecha_p = new DateTime($lp['fecha_salida']);
                                $fecha_h = new DateTime(date('Y-m-d'));
                                $dias_afuera = $fecha_p->diff($fecha_h)->days;
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="fw-bold text-dark d-block fs-6"><?= htmlspecialchars($lp['hoja_ruta']) ?></span>
                                        <small class="text-muted d-block mt-0.5">Cargo: <?= htmlspecialchars($lp['nota_salida']) ?></small>
                                    </td>
                                    <td>
                                        <span class="text-dark fw-semibold d-block"><i class="bi bi-person me-1 text-muted"></i><?= htmlspecialchars($lp['nombre_solicitante']) ?></span>
                                        <span class="badge bg-secondary-subtle text-secondary rounded px-2 py-1 mt-1 font-monospace" style="font-size:0.7rem;"><?= htmlspecialchars($lp['area']) ?></span>
                                    </td>
                                    <td class="text-center font-monospace fw-medium text-secondary"><?= date('d/m/Y', strtotime($lp['fecha_salida'])) ?></td>
                                    <td class="text-center">
                                        <?php if($dias_afuera >= 3): ?>
                                            <span class="badge bg-danger text-white rounded-pill px-3 py-1.5 fw-bold"><i class="bi bi-alarm me-1"></i><?= $dias_afuera ?> días (Excedido)</span>
                                        <?php else: ?>
                                            <span class="badge bg-dark text-white rounded-pill px-3 py-1.5 fw-medium"><?= $dias_afuera ?> días fuera</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center pe-4">
                                        <?php if ($_SESSION['usuario_rol'] !== 'Consulta'): ?>
                                            <a href="modulos/devolver_expediente.php?id=<?= $lp['id'] ?>" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1 shadow-sm px-3 py-1.5" onclick="return confirm('¿Confirma que el expediente original ha retornado físicamente al estante?')">
                                                <i class="bi bi-arrow-counterclockwise"></i> Registrar Retorno
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small italic">Solo lectura</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- MIS ALERTAS DE RECURRENCIA -->
        <div class="col-lg-4">
            <div class="card bg-white h-100 shadow-sm">
                <div class="card-header bg-white py-3 px-4 border-0 border-bottom">
                    <h5 class="card-title mb-0 text-dark fw-bold d-flex align-items-center gap-2"><i class="bi bi-bell text-danger"></i> Mis Alertas de Recurrencia</h5>
                </div>
                <div class="card-body px-4 py-3">
                    <?php if (empty($recurrentes)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-shield-check text-muted display-6 opacity-25"></i>
                            <p class="text-muted small mt-2 mb-0">No tienes solicitudes repetitivas críticas en tus trámites.</p>
                        </div>
                    <?php else: foreach ($recurrentes as $rec): ?>
                        <div class="p-2.5 rounded-3 mb-2 bg-light text-dark small d-flex justify-content-between align-items-center border border-start border-danger border-3">
                            <span class="text-truncate fw-semibold ps-1" style="max-width: 75%;"><?= htmlspecialchars($rec['nombre_documento']) ?></span>
                            <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1 fw-bold"><?= $rec['repeticiones'] ?> veces</span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- MI BANDEJA PENDIENTE -->
        <div class="col-lg-8">
            <div class="card bg-white h-100 shadow-sm">
                <div class="card-header bg-white py-3 px-4 border-0 border-bottom d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0 text-dark fw-bold d-flex align-items-center gap-2"><i class="bi bi-inbox text-primary"></i> Mi Bandeja de Pendientes</h5>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1.5 fw-bold small"><?= count($listaPendientes) ?> propios</span>
                </div>
                <div class="card-body p-0 border-0">
                    <?php if (empty($listaPendientes)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-folder-check text-muted display-4 opacity-25"></i>
                            <p class="text-muted mt-3 mb-0 fw-medium">No te quedan trámites pendientes creados por ti.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted border-bottom">
                                    <tr>
                                        <th class="ps-4">Hoja Ruta / Trámite</th>
                                        <th>Remitente Solicitante</th>
                                        <th>Fecha Ingreso</th>
                                        <th class="text-center pe-4">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($listaPendientes as $p): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <span class="fw-bold text-dark d-block fs-6"><?= htmlspecialchars($p['hoja_ruta']) ?></span>
                                                <small class="text-secondary d-block mt-0.5">Nota: <?= htmlspecialchars($p['nota_ingreso']) ?></small>
                                                <?php if(!empty($p['referencia_ingreso'])): ?>
                                                    <small class="text-muted d-block mt-1 bg-light p-1 rounded border-start border-2 italic" style="font-size:0.75rem; max-width: 280px; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">Ref: <?= htmlspecialchars($p['referencia_ingreso']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="text-dark fw-semibold d-block"><i class="bi bi-person me-1 text-muted"></i><?= htmlspecialchars($p['nombre_solicitante']) ?></span>
                                                <span class="badge bg-primary-subtle text-primary rounded px-2 py-0.5 mt-1 small fw-medium" style="font-size: 0.7rem;"><?= htmlspecialchars($p['area']) ?></span>
                                            </td>
                                            <td class="text-secondary font-monospace fw-medium"><?= date('d/m/Y', strtotime($p['fecha_ingreso'])) ?></td>
                                            <td class="text-center pe-4">
                                                <a href="despachar_tramite.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning d-inline-flex align-items-center gap-1 shadow-sm px-3 py-1.5 text-dark">
                                                    <i class="bi bi-send-fill fs-7"></i> Despachar
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>