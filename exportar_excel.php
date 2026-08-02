<?php
// exportar_excel.php
require_once 'config/conexion.php';

// 1. Recibir los filtros enviados desde historial.php
$fecha_desde        = $_GET['fecha_desde'] ?? '';
$fecha_hasta        = $_GET['fecha_hasta'] ?? '';
$tipo_hoja          = $_GET['tipo_hoja'] ?? '';
$area_filtro        = intval($_GET['area'] ?? 0);
$responsable_filtro = intval($_GET['responsable'] ?? 0); // <-- NUEVO FILTRO

// 2. Construir la consulta con los filtros
$where = " WHERE 1=1";
$params = [];

if (!empty($fecha_desde)) {
    $where .= " AND t.fecha_ingreso >= :f_desde";
    $params['f_desde'] = $fecha_desde;
}
if (!empty($fecha_hasta)) {
    $where .= " AND t.fecha_ingreso <= :f_hasta";
    $params['f_hasta'] = $fecha_hasta;
}
if (!empty($tipo_hoja)) {
    $where .= " AND t.tipo_hoja = :tipo";
    $params['tipo'] = $tipo_hoja;
}
if ($area_filtro > 0) {
    $where .= " AND t.area_id = :area_f";
    $params['area_f'] = $area_filtro;
}
if ($responsable_filtro > 0) {
    $where .= " AND t.usuario_despacho_id = :responsable_f";
    $params['responsable_f'] = $responsable_filtro;
}

try {
    // 3. Consulta SQL completa
    $sql = "SELECT 
                t.id as id_tramite,
                t.hoja_ruta, 
                t.fecha_ingreso, 
                t.tipo_hoja,
                t.nota_ingreso,
                t.referencia_ingreso,
                t.nota_salida,
                t.referencia_salida,
                a.nombre_area, 
                u.nombre_completo as responsable, 
                t.estado,
                d.nombre_documento,
                d.tipo_copia as formato_evaluado,
                d.cantidad as total_fojas
            FROM tramites t 
            LEFT JOIN areas a ON t.area_id = a.id
            LEFT JOIN usuarios u ON t.usuario_despacho_id = u.id
            LEFT JOIN documentos_entregados d ON t.id = d.tramite_id
            $where 
            ORDER BY t.fecha_ingreso DESC, t.id DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tramites = $stmt->fetchAll();
    
} catch (\Exception $e) {
    die("Error al consultar datos: " . $e->getMessage());
}

// 4. Configurar las cabeceras para forzar la descarga como Excel
$nombre_archivo = "Reporte_Completo_Tramites_" . date('Y-m-d_H-i') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$nombre_archivo");
header("Pragma: no-cache");
header("Expires: 0");

?>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<table border="1">
    <thead>
        <tr>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 60px;">ID</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 120px;">Hoja de Ruta</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 100px;">Fecha Ingreso</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 90px;">Tipo de Trámite</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 120px;">Nota Ingreso</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 250px;">Referencia Ingreso</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 120px;">Nota Salida</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 250px;">Referencia Salida</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 250px;">Área / Empresa Solicitante</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 200px;">Servidor Público (Responsable)</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 100px;">Estado</th>
            <th style="background-color: #047857; color: #ffffff; font-weight: bold; width: 300px;">Nombre del Documento</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 150px;">Formato Evaluado</th>
            <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 80px;">Total Fojas</th>
        </tr>
    </thead>
    <tbody>
        <?php if(empty($tramites)): ?>
            <tr>
                <td colspan="14" style="text-align: center;">No hay registros para los filtros seleccionados</td>
            </tr>
        <?php else: ?>
            <?php foreach ($tramites as $t): 
                $formato_mostrar = !empty($t['formato_evaluado']) ? $t['formato_evaluado'] : ($t['estado'] == 'Prestado' ? 'Préstamo' : 'No especificado');
            ?>
                <tr>
                    <td style="text-align: center;"><?= htmlspecialchars($t['id_tramite'] ?? '') ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($t['hoja_ruta'] ?? '') ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($t['fecha_ingreso'] ?? '') ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($t['tipo_hoja'] ?? 'Interna') ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($t['nota_ingreso'] ?? '') ?></td>
                    <td><?= htmlspecialchars($t['referencia_ingreso'] ?? '') ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($t['nota_salida'] ?? '') ?></td>
                    <td><?= htmlspecialchars($t['referencia_salida'] ?? '') ?></td>
                    <td><?= htmlspecialchars($t['nombre_area'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($t['responsable'] ?? 'Sin Asignar') ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($t['estado'] ?? '') ?></td>
                    <td><?= htmlspecialchars($t['nombre_documento'] ?? 'N/A') ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($formato_mostrar) ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($t['total_fojas'] ?? '0') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>