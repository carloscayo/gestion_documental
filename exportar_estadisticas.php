<?php
// exportar_estadisticas.php
require_once 'config/conexion.php';
require_once 'librerias/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$fecha_desde   = $_GET['fecha_desde'] ?? '';
$fecha_hasta   = $_GET['fecha_hasta'] ?? '';
$area_filtro   = intval($_GET['area'] ?? 0);
$resp_filtro   = intval($_GET['responsable'] ?? 0);

$where_tramites = " WHERE 1=1";
$params = [];

if (!empty($fecha_desde)) { $where_tramites .= " AND t.fecha_ingreso >= :f_desde"; $params['f_desde'] = $fecha_desde; }
if (!empty($fecha_hasta)) { $where_tramites .= " AND t.fecha_ingreso <= :f_hasta"; $params['f_hasta'] = $fecha_hasta; }
if ($area_filtro > 0)     { $where_tramites .= " AND t.area_id = :area_f"; $params['area_f'] = $area_filtro; }
if ($resp_filtro > 0)     { $where_tramites .= " AND t.usuario_despacho_id = :resp_f"; $params['resp_f'] = $resp_filtro; }

try {
    // 1. MATRIZ MAESTRA CRUZADA CON FOJAS POR FORMATO (MODIFICADO A FECHA_SALIDA)
    $sqlUnificada = "
        SELECT 
            DATE_FORMAT(t.fecha_salida, '%Y-%m') as mes_anio,
            COUNT(DISTINCT CASE WHEN t.tipo_hoja = 'Externa' THEN t.id END) as ext_count,
            COUNT(DISTINCT CASE WHEN t.tipo_hoja = 'Interna' OR t.tipo_hoja IS NULL OR t.tipo_hoja = '' THEN t.id END) as int_count,
            
            SUM(CASE WHEN t.estado = 'Prestado' OR d.tipo_copia = '' THEN 1 ELSE 0 END) as req_prestamo,
            SUM(CASE WHEN t.estado = 'Prestado' OR d.tipo_copia = '' THEN d.cantidad ELSE 0 END) as fojas_prestamo,
            
            SUM(CASE WHEN d.tipo_copia = 'Digital' THEN 1 ELSE 0 END) as req_digital,
            SUM(CASE WHEN d.tipo_copia = 'Digital' THEN d.cantidad ELSE 0 END) as fojas_digital,
            
            SUM(CASE WHEN d.tipo_copia = 'Copia Simple' THEN 1 ELSE 0 END) as req_copia,
            SUM(CASE WHEN d.tipo_copia = 'Copia Simple' THEN d.cantidad ELSE 0 END) as fojas_copia,
            
            SUM(CASE WHEN d.tipo_copia = 'Legalizado' THEN 1 ELSE 0 END) as req_legal,
            SUM(CASE WHEN d.tipo_copia = 'Legalizado' THEN d.cantidad ELSE 0 END) as fojas_legal,
            
            SUM(CASE WHEN d.tipo_copia = 'No se custodia' THEN 1 ELSE 0 END) as req_nocustodia,
            SUM(CASE WHEN d.tipo_copia = 'No se custodia' THEN d.cantidad ELSE 0 END) as fojas_nocustodia,
            
            SUM(CASE WHEN d.tipo_copia IN ('INFORMACIÓN', 'INFORMACION') THEN 1 ELSE 0 END) as req_info,
            SUM(CASE WHEN d.tipo_copia IN ('INFORMACIÓN', 'INFORMACION') THEN d.cantidad ELSE 0 END) as fojas_info,
            
            COUNT(DISTINCT t.id) as total_solicitudes,
            SUM(d.cantidad) as total_fojas
        FROM tramites t 
        LEFT JOIN documentos_entregados d ON t.id = d.tramite_id 
        $where_tramites AND t.fecha_salida IS NOT NULL
        GROUP BY mes_anio 
        ORDER BY mes_anio ASC
    ";
    $stmtUnificada = $pdo->prepare($sqlUnificada); 
    $stmtUnificada->execute($params); 
    $matrizGeneral = $stmtUnificada->fetchAll();

    // 2. Ranking de personal 
    $sqlOps = "SELECT u.nombre_completo as nombre_responsable, COUNT(t.id) as total_despachos 
               FROM tramites t JOIN usuarios u ON t.usuario_despacho_id = u.id 
               $where_tramites AND t.usuario_despacho_id IS NOT NULL 
               GROUP BY t.usuario_despacho_id, u.nombre_completo ORDER BY total_despachos DESC LIMIT 5";
    $stmtOps = $pdo->prepare($sqlOps); $stmtOps->execute($params); $rankingOperadores = $stmtOps->fetchAll();
    
    // 3. Áreas/Empresas 
    $sqlAreas = "SELECT a.nombre_area as area, COUNT(t.id) as total_tramites 
                 FROM tramites t JOIN areas a ON t.area_id = a.id
                 $where_tramites GROUP BY t.area_id ORDER BY total_tramites DESC LIMIT 5";
    $stmtAreas = $pdo->prepare($sqlAreas); $stmtAreas->execute($params); $rankingAreas = $stmtAreas->fetchAll();

} catch (\Exception $e) { die("Error al exportar: " . $e->getMessage()); }

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        /* Estilos Generales */
        body { font-family: "Helvetica", Arial, sans-serif; font-size: 9px; color: #333333; margin: 0; padding: 0; }
        .header-container { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; }
        .title { font-size: 16px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; margin-bottom: 5px; }
        .subtitle { font-size: 11px; color: #475569; }
        h3 { color: #0f172a; border-left: 4px solid #1e3a8a; padding-left: 8px; margin-top: 20px; font-size: 11px; background-color: #f1f5f9; padding-top: 5px; padding-bottom: 5px;}
        
        /* Estilos de la Matriz Principal */
        table.matriz { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.matriz th, table.matriz td { border: 1px solid #94a3b8; padding: 5px 3px; text-align: center; }
        
        /* Encabezados de la matriz */
        table.matriz thead th { font-weight: bold; font-size: 8px; text-transform: uppercase; vertical-align: middle; }
        table.matriz thead tr.main-header th { background-color: #1e3a8a; color: #ffffff; border-color: #1e3a8a; }
        table.matriz thead tr.sub-header th { background-color: #3b82f6; color: #ffffff; border-color: #2563eb; }
        
        /* Cuerpo de la matriz */
        table.matriz tbody td { font-size: 9px; }
        table.matriz td.mes-col { text-align: left; font-weight: bold; color: #1e293b; white-space: nowrap; text-transform: capitalize; background-color: #f8fafc; }
        table.matriz .row-even { background-color: #f1f5f9; } /* Efecto cebra */
        
        /* Resaltar columnas de totales */
        table.matriz td.total-col { background-color: #e2e8f0; font-weight: bold; color: #0f172a; }
        
        /* Pie de tabla (Totales finales) */
        table.matriz .tfoot td { font-weight: bold; background-color: #cbd5e1; color: #0f172a; border-top: 2px solid #1e3a8a; font-size: 9.5px;}
        table.matriz .tfoot td:first-child { text-transform: uppercase; }

        /* Estilos para tablas secundarias */
        table.secundaria { width: 48%; border-collapse: collapse; float: left; margin-right: 2%; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        table.secundaria th, table.secundaria td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        table.secundaria thead th { background-color: #1e3a8a; color: #ffffff; text-align: center; font-size: 9px; text-transform: uppercase; }
        table.secundaria thead tr:nth-child(2) th { background-color: #e2e8f0; color: #1e293b; }
        table.secundaria tbody tr:nth-child(even) { background-color: #f8fafc; }
        
        .clearfix { clear: both; }
    </style>
</head>
<body>
    <div class="header-container">
        <div class="title">Reporte Estadístico de Rendimiento y Volumen</div>
        <div class="subtitle">Archivo Central - Matriz Consolidada de Control Automatizado</div>
    </div>

    <table class="matriz">
        <thead>
            <tr class="main-header">
                <th rowspan="2" style="width: 70px;">Mes y Año</th>
                <th colspan="2">Tipo de Trámite</th>
                <th colspan="2">Préstamo</th>
                <th colspan="2">Digital</th>
                <th colspan="2">Copia Simple</th>
                <th colspan="2">Legalizado</th>
                <th colspan="2">No se custodia</th>
                <th colspan="2">Información</th>
                <th rowspan="2" style="background-color: #0f172a;">Total<br>Solicitud</th>
                <th rowspan="2" style="background-color: #0f172a;">Total<br>Fojas</th>
            </tr>
            <tr class="sub-header">
                <th>Externa</th>
                <th>Interna</th>
                <th>Sol.</th><th>Fojas</th>
                <th>Sol.</th><th>Fojas</th>
                <th>Sol.</th><th>Fojas</th>
                <th>Sol.</th><th>Fojas</th>
                <th>Sol.</th><th>Fojas</th>
                <th>Sol.</th><th>Fojas</th>
            </tr>
        </thead>
        <tbody>';

if (empty($matrizGeneral)) {
    $html .= '<tr><td colspan="17" style="text-align:center; padding: 20px; font-weight: bold; color: #dc2626;">No hay registros en el periodo seleccionado</td></tr>';
} else {
    $meses_es = ['01'=>'Enero', '02'=>'Febrero', '03'=>'Marzo', '04'=>'Abril', '05'=>'Mayo', '06'=>'Junio', '07'=>'Julio', '08'=>'Agosto', '09'=>'Septiembre', '10'=>'Octubre', '11'=>'Noviembre', '12'=>'Diciembre'];
    
    // Array para los totales
    $totales = array_fill(0, 16, 0);
    $contador_filas = 0;

    foreach ($matrizGeneral as $fila) {
        $partes = explode('-', $fila['mes_anio']);
        $nombre_mes = (isset($partes[1]) && isset($meses_es[$partes[1]])) ? $meses_es[$partes[1]] . ' ' . $partes[0] : $fila['mes_anio'];
        
        $clase_fila = ($contador_filas % 2 == 0) ? 'row-even' : '';
        $contador_filas++;

        // Acumuladores
        $totales[0] += $fila['ext_count'];        $totales[1] += $fila['int_count'];
        $totales[2] += $fila['req_prestamo'];     $totales[3] += $fila['fojas_prestamo'];
        $totales[4] += $fila['req_digital'];      $totales[5] += $fila['fojas_digital'];
        $totales[6] += $fila['req_copia'];        $totales[7] += $fila['fojas_copia'];
        $totales[8] += $fila['req_legal'];        $totales[9] += $fila['fojas_legal'];
        $totales[10] += $fila['req_nocustodia'];  $totales[11] += $fila['fojas_nocustodia'];
        $totales[12] += $fila['req_info'];        $totales[13] += $fila['fojas_info'];
        $totales[14] += $fila['total_solicitudes'];$totales[15] += $fila['total_fojas'];

        $html .= '<tr class="' . $clase_fila . '">
                    <td class="mes-col">' . $nombre_mes . '</td>
                    <td>' . $fila['ext_count'] . '</td>
                    <td>' . $fila['int_count'] . '</td>
                    
                    <td>' . $fila['req_prestamo'] . '</td>
                    <td>' . ($fila['fojas_prestamo'] ?? 0) . '</td>
                    
                    <td>' . $fila['req_digital'] . '</td>
                    <td>' . ($fila['fojas_digital'] ?? 0) . '</td>
                    
                    <td>' . $fila['req_copia'] . '</td>
                    <td>' . ($fila['fojas_copia'] ?? 0) . '</td>
                    
                    <td>' . $fila['req_legal'] . '</td>
                    <td>' . ($fila['fojas_legal'] ?? 0) . '</td>
                    
                    <td>' . $fila['req_nocustodia'] . '</td>
                    <td>' . ($fila['fojas_nocustodia'] ?? 0) . '</td>
                    
                    <td>' . $fila['req_info'] . '</td>
                    <td>' . ($fila['fojas_info'] ?? 0) . '</td>
                    
                    <td class="total-col">' . $fila['total_solicitudes'] . '</td>
                    <td class="total-col">' . ($fila['total_fojas'] ?? 0) . '</td>
                  </tr>';
    }
    
    // Fila final de totales
    $html .= '<tr class="tfoot">
                <td style="text-align:right; padding-right: 5px;">TOTALES</td>
                <td>'.$totales[0].'</td><td>'.$totales[1].'</td>
                <td>'.$totales[2].'</td><td>'.$totales[3].'</td>
                <td>'.$totales[4].'</td><td>'.$totales[5].'</td>
                <td>'.$totales[6].'</td><td>'.$totales[7].'</td>
                <td>'.$totales[8].'</td><td>'.$totales[9].'</td>
                <td>'.$totales[10].'</td><td>'.$totales[11].'</td>
                <td>'.$totales[12].'</td><td>'.$totales[13].'</td>
                <td style="background-color: #94a3b8; color: #000;">'.$totales[14].'</td>
                <td style="background-color: #94a3b8; color: #000;">'.$totales[15].'</td>
              </tr>';
}
$html .= '</tbody></table>

    <div style="margin-top: 20px;">
        <table class="secundaria">
            <thead>
                <tr><th colspan="2">Top 5: Áreas Solicitantes</th></tr>
                <tr><th>Área / Empresa</th><th style="text-align:center; width:50px;">Trámites</th></tr>
            </thead>
            <tbody>';
            foreach ($rankingAreas as $ra) {
                $html .= '<tr><td>' . htmlspecialchars($ra['area']) . '</td><td style="text-align:center; font-weight: bold;">' . $ra['total_tramites'] . '</td></tr>';
            }
$html .= '  </tbody>
        </table>

        <table class="secundaria" style="margin-right: 0;">
            <thead>
                <tr><th colspan="2">Top 5: Rendimiento de Personal</th></tr>
                <tr><th>Servidor Público</th><th style="text-align:center; width:50px;">Trámites</th></tr>
            </thead>
            <tbody>';
            foreach ($rankingOperadores as $op) {
                $html .= '<tr><td>' . htmlspecialchars($op['nombre_responsable']) . '</td><td style="text-align:center; font-weight: bold;">' . $op['total_despachos'] . '</td></tr>';
            }
$html .= '  </tbody>
        </table>
        <div class="clearfix"></div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

// Formato apaisado (horizontal) 
$dompdf->setPaper('letter', 'landscape'); 
$dompdf->render();
$dompdf->stream("Reporte_Estadistico_Matriz_" . date('Ymd') . ".pdf", array("Attachment" => true));
exit;