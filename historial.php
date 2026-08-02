<?php
// historial.php
require_once 'config/conexion.php';
include 'includes/header.php';

// Asegurar que la sesión esté capturada correctamente para validar el rol administrativo
$mi_rol = $_SESSION['usuario_rol'] ?? ''; 

// 1. CONFIGURACIÓN DE PAGINACIÓN Y BÚSQUEDA
$registros_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$responsable_filtro = isset($_GET['responsable']) ? intval($_GET['responsable']) : 0; // NUEVO FILTRO

// Consultar lista de usuarios activos para el select
try {
    $stmt_usuarios = $pdo->query("SELECT id, nombre_completo FROM usuarios WHERE estado_cuenta = 'Activo' ORDER BY nombre_completo ASC");
    $lista_usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {
    die("Error al cargar responsables: " . $e->getMessage());
}

try {
    // 2. CONSTRUIR CLÁUSULAS WHERE DINÁMICAS
    $where_parts = [];
    if (!empty($buscar)) {
        $where_parts[] = "(t.hoja_ruta LIKE :b1 
                           OR t.nota_ingreso LIKE :b2 
                           OR t.referencia_ingreso LIKE :b3 
                           OR t.nota_salida LIKE :b4 
                           OR t.referencia_salida LIKE :b5 
                           OR s.nombre_solicitante LIKE :b6
                           OR a.nombre_area LIKE :b7
                           OR d.nombre_documento LIKE :b8
                           OR d.tipo_copia LIKE :b9
                           OR u1.nombre_completo LIKE :b10
                           OR u2.nombre_completo LIKE :b11)";
    }
    if ($responsable_filtro > 0) {
        $where_parts[] = "t.usuario_despacho_id = :responsable_f";
    }

    $where_sql = "";
    if (count($where_parts) > 0) {
        $where_sql = " WHERE " . implode(" AND ", $where_parts);
    }

    // 3. CONTAR EL TOTAL DE REGISTROS
    $sql_count = "SELECT COUNT(DISTINCT t.id) 
                  FROM tramites t 
                  JOIN solicitantes s ON t.solicitante_id = s.id
                  JOIN areas a ON t.area_id = a.id
                  LEFT JOIN usuarios u1 ON t.usuario_id = u1.id
                  LEFT JOIN usuarios u2 ON t.usuario_despacho_id = u2.id
                  LEFT JOIN documentos_entregados d ON t.id = d.tramite_id";
    
    $sql_count .= $where_sql;

    $stmt_count = $pdo->prepare($sql_count);

    if (!empty($buscar)) {
        $term = "%" . $buscar . "%";
        $stmt_count->bindValue(':b1', $term);
        $stmt_count->bindValue(':b2', $term);
        $stmt_count->bindValue(':b3', $term);
        $stmt_count->bindValue(':b4', $term);
        $stmt_count->bindValue(':b5', $term);
        $stmt_count->bindValue(':b6', $term);
        $stmt_count->bindValue(':b7', $term);
        $stmt_count->bindValue(':b8', $term);
        $stmt_count->bindValue(':b9', $term);
        $stmt_count->bindValue(':b10', $term);
        $stmt_count->bindValue(':b11', $term);
    }
    if ($responsable_filtro > 0) {
        $stmt_count->bindValue(':responsable_f', $responsable_filtro, PDO::PARAM_INT);
    }
    
    $stmt_count->execute();
    $total_registros = $stmt_count->fetchColumn();
    $total_paginas = ceil($total_registros / $registros_por_pagina);

    // 4. CONSULTA PRINCIPAL
    $sql = "SELECT DISTINCT t.*, s.nombre_solicitante, a.nombre_area,
            u1.nombre_completo as operador_registro,
            u2.nombre_completo as operador_salida
            FROM tramites t
            JOIN solicitantes s ON t.solicitante_id = s.id
            JOIN areas a ON t.area_id = a.id
            LEFT JOIN usuarios u1 ON t.usuario_id = u1.id              
            LEFT JOIN usuarios u2 ON t.usuario_despacho_id = u2.id     
            LEFT JOIN documentos_entregados d ON t.id = d.tramite_id";

    $sql .= $where_sql;
    $sql .= " ORDER BY t.id DESC LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);

    if (!empty($buscar)) {
        $stmt->bindValue(':b1', $term);
        $stmt->bindValue(':b2', $term);
        $stmt->bindValue(':b3', $term);
        $stmt->bindValue(':b4', $term);
        $stmt->bindValue(':b5', $term);
        $stmt->bindValue(':b6', $term);
        $stmt->bindValue(':b7', $term);
        $stmt->bindValue(':b8', $term);
        $stmt->bindValue(':b9', $term);
        $stmt->bindValue(':b10', $term);
        $stmt->bindValue(':b11', $term);
    }
    if ($responsable_filtro > 0) {
        $stmt->bindValue(':responsable_f', $responsable_filtro, PDO::PARAM_INT);
    }

    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $tramites = $stmt->fetchAll();

} catch (\PDOException $e) {
    die("Error crítico en el historial analítico: " . $e->getMessage());
}
?>

<div class="container-fluid px-4">
    <div class="mb-4">
        <h1 class="h3 mb-0 text-dark fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Historial General de Hojas de Ruta</h1>
        <p class="text-muted small">Mapeo completo con referencias expandidas y marcas de auditoría institucional</p>
    </div>

    <div class="card border-0 shadow-sm mb-4 bg-white">
        <div class="card-body p-3">
            <form method="GET" action="historial.php" class="row g-2 align-items-center">
                <!-- Buscador de texto libre (modificado a col-md-5) -->
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control form-control-sm" name="buscar" value="<?= htmlspecialchars($buscar) ?>" placeholder="Buscar correspondencia, formatos...">
                    </div>
                </div>
                
                <!-- Nuevo filtro de Responsable -->
                <div class="col-md-3">
                    <select name="responsable" id="responsable" class="form-select form-select-sm">
                        <option value="">Todos los responsables</option>
                        <?php foreach ($lista_usuarios as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $responsable_filtro == $u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nombre_completo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Botones de Acción (modificado a col-md-4) -->
                <div class="col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold flex-grow-1 shadow-sm">
                        <i class="bi bi-funnel"></i> Filtrar
                    </button>
                    <!-- BOTÓN EXPORTAR PDF -->
                    <a href="exportar_historial.php?buscar=<?= urlencode($buscar) ?>&responsable=<?= $responsable_filtro ?>" target="_blank" class="btn btn-sm btn-danger fw-semibold px-3 shadow-sm" title="Exportar a PDF">
                        <i class="bi bi-file-pdf-fill"></i> PDF
                    </a>
                    <!-- BOTÓN EXPORTAR EXCEL (Incluye responsable) -->
                    <a href="exportar_excel.php?fecha_desde=<?= urlencode($_GET['fecha_desde'] ?? '') ?>&fecha_hasta=<?= urlencode($_GET['fecha_hasta'] ?? '') ?>&tipo_hoja=<?= urlencode($_GET['tipo_hoja'] ?? '') ?>&area=<?= urlencode($_GET['area'] ?? '') ?>&responsable=<?= $responsable_filtro ?>" class="btn btn-sm btn-success fw-semibold shadow-sm" style="background-color: #10b981; border-color: #10b981;">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </a>
                    <?php if (!empty($buscar) || $responsable_filtro > 0): ?>
                        <a href="historial.php" class="btn btn-sm btn-light border text-muted" title="Restablecer">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th class="ps-3" style="width: 150px;">Hoja Ruta / Fecha</th>
                            <th style="width: 270px;">Referencias de Ingreso</th>
                            <th>Solicitante / Origen</th>
                            <th style="width: 270px;">Referencias de Salida</th>
                            <th class="text-center" style="width: 110px;">Estado</th>
                            <th class="text-center" style="width: 100px;">Documentos</th>
                            <?php if ($mi_rol === 'Administrador'): ?>
                                <th class="text-center pe-3" style="width: 110px;">Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tramites as $t): ?>
                            <tr class="border-bottom">
                                <!-- MOSTRAR CÓDIGO + FECHA DE INGRESO -->
                                <td class="ps-3">
                                    <span class="d-block fw-bold font-monospace text-dark fs-6"><?= htmlspecialchars($t['hoja_ruta']) ?></span>
                                    <small class="text-muted font-monospace d-block mt-0.5" style="font-size: 0.72rem;" title="Fecha de Ingreso">
                                        <i class="bi bi-calendar-event me-1 text-primary"></i><?= !empty($t['fecha_ingreso']) ? date('d/m/Y', strtotime($t['fecha_ingreso'])) : 's/f' ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="d-block fw-semibold text-secondary"><?= htmlspecialchars($t['nota_ingreso']) ?></span>
                                    <small class="text-muted d-block mt-1 bg-light p-1 rounded border-start border-secondary" style="word-break: break-word;">
                                        <strong>Ref:</strong> <?= htmlspecialchars($t['referencia_ingreso']) ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="d-block fw-bold text-dark"><i class="bi bi-person text-muted me-1"></i><?= htmlspecialchars($t['nombre_solicitante']) ?></span>
                                    <small class="text-primary fw-medium mb-1 d-block"><i class="bi bi-building me-1"></i><?= htmlspecialchars($t['nombre_area']) ?></small>
                                    
                                    <!-- CREADOR -->
                                    <?php if (!empty($t['operador_registro'])): ?>
                                        <span class="badge bg-light text-secondary border fw-normal py-0.5 px-2" style="font-size: 0.70rem; border-radius: 6px;">
                                            <i class="bi bi-person-badge text-muted me-1"></i>Reg: <?= htmlspecialchars($t['operador_registro']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted italic" style="font-size: 0.70rem;">Histórico s/u</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($t['nota_salida'])): ?>
                                        <span class="d-block fw-semibold text-success"><?= htmlspecialchars($t['nota_salida']) ?> 
                                            <i class="bi bi-calendar-event me-1 text-primary"></i><?= !empty($t['fecha_salida']) ? date('d/m/Y', strtotime($t['fecha_salida'])) : 's/f' ?>
                                        </span>
                                        <small class="text-muted d-block mt-1 bg-light p-1 rounded border-start border-success" style="word-break: break-word;">
                                            <strong>Ref:</strong> <?= htmlspecialchars($t['referencia_salida']) ?>
                                        </small>
                                        
                                        <!-- RESPONSABLE -->
                                        <?php if (!empty($t['operador_salida'])): ?>
                                            <span class="badge bg-success-subtle text-success border fw-normal py-0.5 px-2 mt-1 d-inline-block" style="font-size: 0.70rem; border-radius: 6px;">
                                                <i class="bi bi-person-check-fill me-1"></i>Resp: <?= htmlspecialchars($t['operador_salida']) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted italic small">Sin despacho aún</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-2.5 py-1 <?= ($t['estado']==='Pendiente')?'bg-warning-subtle text-warning border border-warning-subtle':(($t['estado']==='Prestado')?'bg-danger-subtle text-danger border border-danger-subtle':'bg-success-subtle text-success border border-success-subtle') ?>">
                                        <?= $t['estado'] ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $stmtDocs = $pdo->prepare("SELECT nombre_documento, tipo_copia, cantidad FROM documentos_entregados WHERE tramite_id = ?");
                                    $stmtDocs->execute([$t['id']]);
                                    $docsEntregados = $stmtDocs->fetchAll();
                                    $totalDocs = count($docsEntregados);
                                    ?>
                                    <?php if ($totalDocs > 0): ?>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0.5 px-2 font-monospace" data-bs-toggle="collapse" data-bs-target="#collapseDocs<?= $t['id'] ?>">Ver (<?= $totalDocs ?>)</button>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- CONTENEDOR EXCLUSIVO PARA ACCIONES ADMINISTRATIVAS -->
                                <?php if ($mi_rol === 'Administrador'): ?>
                                    <td class="text-center pe-3">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <a href="editar_tramite.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2" title="Editar Trámite">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="eliminar_tramite.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger py-1 px-2" title="Eliminar Trámite" onclick="return confirm('¿Está completamente seguro de eliminar permanentemente esta hoja de ruta del sistema?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            
                            <?php if ($totalDocs > 0): ?>
                                <tr id="collapseDocs<?= $t['id'] ?>" class="collapse">
                                    <td colspan="<?= ($mi_rol === 'Administrador') ? '7' : '6' ?>" class="p-3 bg-light border-start border-primary border-4">
                                        <ul class="list-group list-group-flush shadow-sm rounded-3 border">
                                            <?php foreach ($docsEntregados as $doc): ?>
                                                <?php $badgeC = (trim($doc['tipo_copia'])==='INFORMACIÓN')?'bg-info-subtle text-info border border-info-subtle':'bg-secondary-subtle text-secondary'; ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center bg-white py-2 small">
                                                    <span class="text-dark fw-medium"><i class="bi bi-file-earmark-text text-muted me-2"></i><?= htmlspecialchars($doc['nombre_documento']) ?></span>
                                                    <div class="d-flex gap-2">
                                                        <span class="badge <?= $badgeC ?> rounded-pill px-2 py-1" style="font-size:0.72rem;"><?= htmlspecialchars($doc['tipo_copia']) ?></span>
                                                        <span class="badge bg-dark rounded-pill px-2 py-1 font-monospace" style="font-size:0.72rem;"><?= intval($doc['cantidad']) ?> fojas</span>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
<?php if($total_paginas > 1): ?>

<nav class="mt-3">
<ul class="pagination justify-content-center">

    <!-- Anterior -->
    <?php if($pagina_actual > 1): ?>
    <li class="page-item">
        <a class="page-link"
           href="?pagina=<?= $pagina_actual-1 ?>&buscar=<?= urlencode($buscar) ?>&responsable=<?= $responsable_filtro ?>">
            &laquo; Anterior
        </a>
    </li>
    <?php endif; ?>

    <?php
    for($i=1;$i<=$total_paginas;$i++):
    ?>

    <li class="page-item <?= ($i==$pagina_actual)?'active':'' ?>">
        <a class="page-link"
           href="?pagina=<?= $i ?>&buscar=<?= urlencode($buscar) ?>&responsable=<?= $responsable_filtro ?>">
            <?= $i ?>
        </a>
    </li>

    <?php endfor; ?>

    <!-- Siguiente -->
    <?php if($pagina_actual < $total_paginas): ?>
    <li class="page-item">
        <a class="page-link"
           href="?pagina=<?= $pagina_actual+1 ?>&buscar=<?= urlencode($buscar) ?>&responsable=<?= $responsable_filtro ?>">
            Siguiente &raquo;
        </a>
    </li>
    <?php endif; ?>

</ul>
</nav>

<?php endif; ?>