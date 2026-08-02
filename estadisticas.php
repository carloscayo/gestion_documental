<?php
// estadisticas.php
require_once 'config/conexion.php';
include 'includes/header.php';

// 1. CAPTURAR VARIABLES DE FILTRADO
$fecha_desde   = $_GET['fecha_desde'] ?? '';
$fecha_hasta   = $_GET['fecha_hasta'] ?? '';
$area_filtro   = intval($_GET['area'] ?? 0);
$resp_filtro   = intval($_GET['responsable'] ?? 0);

// 2. CONSTRUIR CONDICIONALES SQL DINÁMICOS
$where_tramites   = " WHERE 1=1";
$where_documentos = " WHERE 1=1";
$params = [];

if (!empty($fecha_desde)) {
    $where_tramites   .= " AND t.fecha_ingreso >= :f_desde";
    $where_documentos .= " AND t.fecha_ingreso >= :f_desde";
    $params['f_desde'] = $fecha_desde;
}
if (!empty($fecha_hasta)) {
    $where_tramites   .= " AND t.fecha_ingreso <= :f_hasta";
    $where_documentos .= " AND t.fecha_ingreso <= :f_hasta";
    $params['f_hasta'] = $fecha_hasta;
}
if ($area_filtro > 0) {
    $where_tramites   .= " AND t.area_id = :area_f";
    $where_documentos .= " AND t.area_id = :area_f";
    $params['area_f']  = $area_filtro;
}
if ($resp_filtro > 0) {
    $where_tramites   .= " AND t.usuario_despacho_id = :resp_f";
    $where_documentos .= " AND t.usuario_despacho_id = :resp_f";
    $params['resp_f']  = $resp_filtro;
}

try {
    $todasLasAreas = $pdo->query("SELECT * FROM areas ORDER BY nombre_area ASC")->fetchAll();
    $todosLosResponsables = $pdo->query("SELECT id, nombre_completo FROM usuarios ORDER BY nombre_completo ASC")->fetchAll();

    // REPORTE 1: Top 5 Áreas y Solicitantes
    $sqlSol = "SELECT a.nombre_area as area, COUNT(t.id) as total_tramites 
               FROM tramites t 
               JOIN areas a ON t.area_id = a.id
               $where_tramites 
               GROUP BY t.area_id 
               ORDER BY total_tramites DESC LIMIT 5";
    $stmtSol = $pdo->prepare($sqlSol);
    $stmtSol->execute($params);
    $rankingAreas = $stmtSol->fetchAll();

    // REPORTE 2: Top Documentos
    $sqlDocs = "SELECT d.nombre_documento, COUNT(*) as total_pedidos, SUM(d.cantidad) as total_fojas 
                FROM documentos_entregados d
                JOIN tramites t ON d.tramite_id = t.id
                $where_documentos 
                GROUP BY d.nombre_documento 
                ORDER BY total_pedidos DESC LIMIT 5";
    $stmtDocs = $pdo->prepare($sqlDocs);
    $stmtDocs->execute($params);
    $rankingDocs = $stmtDocs->fetchAll();

    // REPORTE 3: Formatos de copia
    $sqlForm = "SELECT d.tipo_copia, SUM(d.cantidad) as total_fojas, COUNT(*) as veces_registrado 
                FROM documentos_entregados d
                JOIN tramites t ON d.tramite_id = t.id
                $where_documentos 
                GROUP BY d.tipo_copia";
    $stmtForm = $pdo->prepare($sqlForm);
    $stmtForm->execute($params);
    $formatos = $stmtForm->fetchAll();

    // REPORTE 4: Operadores
    $sqlOps = "SELECT u.nombre_completo as nombre_responsable, COUNT(t.id) as total_despachos 
               FROM tramites t 
               JOIN usuarios u ON t.usuario_despacho_id = u.id
               $where_tramites AND t.usuario_despacho_id IS NOT NULL
               GROUP BY t.usuario_despacho_id, u.nombre_completo
               ORDER BY total_despachos DESC LIMIT 5";
    $stmtOps = $pdo->prepare($sqlOps);
    $stmtOps->execute($params);
    $rankingOperadores = $stmtOps->fetchAll();

    // REPORTE 5: TRABAJOS REALIZADOS POR MESES (MODIFICADO A FECHA_SALIDA)
    $sqlMeses = "SELECT DATE_FORMAT(t.fecha_salida, '%Y-%m') as mes_anio, COUNT(t.id) as total_tramites 
                 FROM tramites t 
                 $where_tramites AND t.fecha_salida IS NOT NULL
                 GROUP BY mes_anio 
                 ORDER BY mes_anio ASC LIMIT 12"; // Ascendente para que el gráfico vaya de izquierda (viejo) a derecha (nuevo)
    $stmtMeses = $pdo->prepare($sqlMeses);
    $stmtMeses->execute($params);
    $rankingMeses = $stmtMeses->fetchAll();

    $total_eventos_formatos = 0;
    $granTotalFojas = 0; 
    foreach ($formatos as $f) { 
        $total_eventos_formatos += $f['veces_registrado']; 
        $granTotalFojas += $f['total_fojas']; 
    }

    // PREPARAR DATOS JSON PARA LOS GRÁFICOS INTERACTIVOS
    $labels_meses = [];
    $datos_meses = [];
    $meses_es = ['01'=>'Ene', '02'=>'Feb', '03'=>'Mar', '04'=>'Abr', '05'=>'May', '06'=>'Jun', '07'=>'Jul', '08'=>'Ago', '09'=>'Sep', '10'=>'Oct', '11'=>'Nov', '12'=>'Dic'];
    foreach ($rankingMeses as $rm) {
        $partes = explode('-', $rm['mes_anio']);
        // Validar que la fecha sea correcta antes de procesar el mes
        if (count($partes) == 2 && isset($meses_es[$partes[1]])) {
            $labels_meses[] = $meses_es[$partes[1]] . ' ' . $partes[0];
            $datos_meses[] = intval($rm['total_tramites']);
        }
    }

    $labels_areas = [];
    $datos_areas = [];
    foreach ($rankingAreas as $ra) {
        $labels_areas[] = $ra['area'];
        $datos_areas[] = intval($ra['total_tramites']);
    }

} catch (\PDOException $e) {
    die("Error analítico crítico: " . $e->getMessage());
}
?>

<!-- IMPORTAR LIBRERÍA CHART.JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    .bg-purple { background-color: #8b5cf6 !important; }
    .text-purple { color: #8b5cf6 !important; }
    .progress { background-color: #e2e8f0 !important; }
</style>

<div class="container-fluid px-4">
    <div class="mb-4">
        <h1 class="h3 mb-0 text-dark fw-bold"><i class="bi bi-bar-chart-line-fill me-2 text-primary"></i>Datos Estadísticos y Reportes</h1>
        <p class="text-muted small">Filtra y analiza la recurrencia, formatos, volúmenes de fojas y rendimiento del personal de Referencia</p>
    </div>

    <!-- PANEL DE FILTROS AVANZADO -->
    <div class="card border-0 shadow-sm bg-white mb-4">
        <div class="card-body p-3">
            <form method="GET" action="estadisticas.php" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label style-label small fw-bold text-secondary"><i class="bi bi-calendar-range me-1"></i>Fecha Desde</label>
                    <input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?= htmlspecialchars($fecha_desde) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label style-label small fw-bold text-secondary"><i class="bi bi-calendar-range me-1"></i>Fecha Hasta</label>
                    <input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?= htmlspecialchars($fecha_hasta) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label style-label small fw-bold text-secondary"><i class="bi bi-building me-1"></i>Filtrar por Área</label>
                    <select class="form-select form-select-sm" name="area">
                        <option value="0">-- Todas las Áreas --</option>
                        <?php foreach ($todasLasAreas as $ar): ?>
                            <option value="<?= $ar['id'] ?>" <?= $area_filtro === intval($ar['id']) ? 'selected' : '' ?>><?= htmlspecialchars($ar['nombre_area']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label style-label small fw-bold text-secondary"><i class="bi bi-person-badge me-1"></i>Filtrar por Responsable</label>
                    <select class="form-select form-select-sm" name="responsable">
                        <option value="0">-- Todos los Responsables --</option>
                        <?php foreach ($todosLosResponsables as $us): ?>
                            <option value="<?= $us['id'] ?>" <?= $resp_filtro === intval($us['id']) ? 'selected' : '' ?>><?= htmlspecialchars($us['nombre_completo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold flex-grow-1 shadow-sm"><i class="bi bi-funnel-fill me-1"></i> Filtrar</button>
                    <a href="exportar_estadisticas.php?fecha_desde=<?= urlencode($fecha_desde) ?>&fecha_hasta=<?= urlencode($fecha_hasta) ?>&area=<?= $area_filtro ?>&responsable=<?= $resp_filtro ?>" target="_blank" class="btn btn-sm btn-danger px-2.5 shadow-sm" title="Descargar Reporte en PDF"><i class="bi bi-file-pdf-fill"></i></a>
                    <?php if (!empty($fecha_desde) || !empty($fecha_hasta) || $area_filtro > 0 || $resp_filtro > 0): ?>
                        <a href="estadisticas.php" class="btn btn-sm btn-light border text-muted" title="Limpiar Filtros"><i class="bi bi-arrow-counterclockwise"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- SECCIÓN DE GRÁFICOS DINÁMICOS -->
    <div class="row g-4 mb-4">
        <!-- GRÁFICO 1: DISTRIBUCIÓN POR MESES -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="card-title mb-0 text-secondary fw-semibold"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Trabajos Realizados por Mes</h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <?php if (empty($rankingMeses)): ?>
                        <div class="text-center py-4 text-muted small">No hay registros mensuales procesados.</div>
                    <?php else: ?>
                        <canvas id="graficoMeses" style="max-height: 300px;"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- GRÁFICO 2: DISTRIBUCIÓN POR EMPRESA / ÁREA (ESTILO IMAGEN) -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="card-title mb-0 text-secondary fw-semibold"><i class="bi bi-buildings me-2 text-primary"></i>Distribución por Área / Empresa</h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <?php if (empty($rankingAreas)): ?>
                        <div class="text-center py-4 text-muted small">Sin datos en este rango.</div>
                    <?php else: ?>
                        <canvas id="graficoAreas" style="max-height: 300px;"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- RESUMEN POR FORMATO -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="card-title mb-0 text-secondary fw-semibold"><i class="bi bi-pie-chart me-2"></i>Resumen por Formato de Respuesta</h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <?php if ($total_eventos_formatos == 0): ?>
                        <div class="text-center py-4 text-muted small"><i class="bi bi-graph-down display-4 d-block mb-2 opacity-50"></i>No hay documentos registrados bajo los criterios seleccionados.</div>
                    <?php else: ?>
                        <p class="small text-muted mb-4">Total fojas procesadas en este rango: <strong><?= $granTotalFojas ?></strong></p>
                        
                        <?php 
                        $colores = [
                            'Digital' => 'bg-success', 'Copia Simple' => 'bg-secondary', 'Legalizado' => 'bg-warning',
                            'Préstamo Documento' => 'bg-purple', 'INFORMACIÓN' => 'bg-info', 'No se custodia' => 'bg-danger'
                        ];

                        foreach ($formatos as $f): 
                            $tipo_formato = trim($f['tipo_copia']);
                            if (empty($tipo_formato)) $tipo_formato = 'Préstamo Documento';
                            if (strpos(strtolower($tipo_formato), 'informacion') !== false || strpos(strtolower($tipo_formato), 'información') !== false) {
                                $tipo_formato = 'INFORMACIÓN';
                            }
                            $divisor = ($total_eventos_formatos > 0) ? $total_eventos_formatos : 1;
                            $pct = round(($f['veces_registrado'] / $divisor) * 100);
                            $colorBarra = $colores[$tipo_formato] ?? 'bg-dark';
                            $texto_metrica = ($tipo_formato === 'No se custodia') ? "<strong>" . $f['veces_registrado'] . " veces</strong>" : $f['total_fojas'] . " fojas (" . $f['veces_registrado'] . " solicitudes)";
                        ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                   <span class="fw-semibold text-dark">
                                        <?php if($tipo_formato === 'No se custodia'): ?><i class="bi bi-exclamation-circle-fill text-danger me-2"></i>
                                        <?php elseif($tipo_formato === 'Préstamo Documento'): ?><i class="bi bi-folder-symlink-fill text-purple me-2"></i>
                                        <?php elseif($tipo_formato === 'Digital'): ?><i class="bi bi-cloud-check-fill text-success me-2"></i>
                                        <?php elseif($tipo_formato === 'Legalizado'): ?><i class="bi bi-patch-check-fill text-warning me-2"></i>
                                        <?php elseif($tipo_formato === 'INFORMACIÓN'): ?><i class="bi bi-info-circle-fill text-info me-2"></i>
                                        <?php else: ?><i class="bi bi-file-earmark-text-fill text-secondary me-2"></i><?php endif; ?>
                                        <?= htmlspecialchars($tipo_formato) ?>
                                    </span>
                                    <span class="text-muted" style="font-size: 0.85rem;"><?= $texto_metrica ?></span>
                                </div>
                                <div class="progress" style="height: 12px; border-radius: 100px;">
                                    <div class="progress-bar <?= $colorBarra ?> rounded-pill" role="progressbar" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- RENDIMIENTO DE RESPONSABLES -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="card-title mb-0 text-secondary fw-semibold"><i class="bi bi-person-check-fill me-2 text-success"></i>Responsables con Mayor Nivel de Respuesta</h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <?php if (empty($rankingOperadores)): ?>
                        <p class="text-muted small text-center py-3">No se detectaron despachos registrados en este filtro.</p>
                    <?php else: foreach ($rankingOperadores as $opRow): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-bold text-dark"><i class="bi bi-person-badge text-secondary me-2"></i><?= htmlspecialchars($opRow['nombre_responsable']) ?></span>
                                <span class="text-muted fw-semibold"><?= $opRow['total_despachos'] ?> trámites cerrados</span>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 100px;">
                                <div class="progress-bar bg-success rounded-pill" role="progressbar" style="width: 100%"></div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- TOP 5 DOCUMENTOS -->
        <div class="col-12 mt-4">
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="card-title mb-0 text-secondary fw-semibold"><i class="bi bi-file-earmark-bar-graph me-2"></i>Top 5 Documentos Más Despachados</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($rankingDocs)): ?>
                        <p class="text-muted small text-center py-4">No se detectaron ítems entregados bajo estos filtros.</p>
                    <?php else: ?>
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light"><tr><th>Nombre del Documento</th><th class="text-center">Veces Solicitado</th><th class="text-center">Volumen Acumulado</th></tr></thead>
                            <tbody>
                                <?php foreach ($rankingDocs as $rd): ?>
                                    <tr>
                                        <td class="fw-bold text-secondary"><i class="bi bi-file-earmark-text-fill text-primary me-2"></i><?= htmlspecialchars($rd['nombre_documento']) ?></td>
                                        <td class="text-center"><span class="badge bg-warning text-dark px-3 py-1.5 rounded-pill fw-bold"><?= $rd['total_pedidos'] ?> veces</span></td>
                                        <td class="text-center fw-semibold text-dark"><?= $rd['total_fojas'] ?> fojas totales</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS DE INICIALIZACIÓN DE GRÁFICOS (CHART.JS) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Configuración global para estilo limpio como en la imagen
    Chart.defaults.font.family = '"Helvetica Neue", "Helvetica", "Arial", sans-serif';
    Chart.defaults.color = '#64748b'; // Color texto gris sutil

    // 1. INICIALIZAR GRÁFICO DE MESES
    <?php if (!empty($rankingMeses)): ?>
    const ctxMeses = document.getElementById('graficoMeses').getContext('2d');
    new Chart(ctxMeses, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels_meses) ?>,
            datasets: [{
                label: 'Trámites Resueltos',
                data: <?= json_encode($datos_meses) ?>,
                backgroundColor: '#60a5fa', // Azul idéntico a tu imagen
                borderRadius: 4, // Bordes ligeramente redondeados
                barPercentage: 0.6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }, // Ocultar leyenda superior
                tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)' }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } } // Sin líneas de cuadrícula verticales (como en tu imagen)
            }
        }
    });
    <?php endif; ?>

    // 2. INICIALIZAR GRÁFICO DE ÁREAS / EMPRESAS
    <?php if (!empty($rankingAreas)): ?>
    const ctxAreas = document.getElementById('graficoAreas').getContext('2d');
    new Chart(ctxAreas, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels_areas) ?>,
            datasets: [{
                label: 'Trámites',
                data: <?= json_encode($datos_areas) ?>,
                backgroundColor: '#60a5fa', // Azul idéntico a tu imagen
                borderRadius: 4,
                barPercentage: 0.6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)' }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false }, ticks: { maxRotation: 45, minRotation: 0 } }
            }
        }
    });
    <?php endif; ?>

});
</script>

<?php include 'includes/footer.php'; ?>