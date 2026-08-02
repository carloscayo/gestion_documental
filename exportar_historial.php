<?php
// exportar_historial.php
require_once 'config/conexion.php';
// Incluye aquí la ruta física a tu autoloader de dompdf
require_once 'librerias/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

session_start();

$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

try {
    // Replicamos la consulta exacta del historial
    $sql = "SELECT DISTINCT t.*, s.nombre_solicitante, a.nombre_area,
            u1.nombre_completo as operador_registro,
            u2.nombre_completo as operador_salida
            FROM tramites t
            JOIN solicitantes s ON t.solicitante_id = s.id
            JOIN areas a ON t.area_id = a.id
            LEFT JOIN usuarios u1 ON t.usuario_id = u1.id
            LEFT JOIN usuarios u2 ON t.usuario_despacho_id = u2.id
            LEFT JOIN documentos_entregados d ON t.id = d.tramite_id";

    if (!empty($buscar)) {
        $sql .= " WHERE t.hoja_ruta LIKE :b1 
                     OR t.nota_ingreso LIKE :b2 
                     OR t.referencia_ingreso LIKE :b3 
                     OR t.nota_salida LIKE :b4 
                     OR t.referencia_salida LIKE :b5 
                     OR s.nombre_solicitante LIKE :b6
                     OR a.nombre_area LIKE :b7
                     OR d.nombre_documento LIKE :b8
                     OR d.tipo_copia LIKE :b9";
    }
    $sql .= " ORDER BY t.id DESC";

    $stmt = $pdo->prepare($sql);
    if (!empty($buscar)) {
        $term = "%" . $buscar . "%";
        for ($i = 1; $i <= 9; $i++) { $stmt->bindValue(":b$i", $term); }
    }
    $stmt->execute();
    $tramites = $stmt->fetchAll();

} catch (\PDOException $e) {
    die("Error al compilar reporte PDF: " . $e->getMessage());
}

// CONSTRUCCIÓN DEL MAQUETADO HTML EN MEMORIA
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: "Helvetica", Arial, sans-serif; font-size: 10px; color: #333; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; }
        .title { font-size: 16px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .subtitle { font-size: 10px; color: #666; margin: 3px 0 0 0; }
        .meta-info { text-align: right; font-size: 9px; color: #555; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; table-layout: fixed; }
        th { background-color: #f1f5f9; color: #1e293b; font-weight: bold; padding: 7px; border: 1px solid #cbd5e1; font-size: 9px; text-align: left; }
        td { padding: 6px; border: 1px solid #e2e8f0; vertical-align: top; word-wrap: break-word; }
        .font-mono { font-family: "Courier New", Courier, monospace; font-weight: bold; }
        .badge { display: inline-block; padding: 2px 5px; font-size: 8px; border-radius: 4px; font-weight: bold; }
        .bg-pending { background-color: #fef3c7; color: #d97706; }
        .bg-success { background-color: #dcfce7; color: #15803d; }
        .bg-borrowed { background-color: #fee2e2; color: #b91c1c; }
        .doc-list { margin: 3px 0 0 0; padding-left: 12px; font-size: 8.5px; color: #475569; list-style-type: square; }
    </style>
</head>
<body>

    <div class="header">
        <div class="title">REPORTE INSTITUCIONAL DE HOJAS DE RUTA</div>
        <div class="subtitle">Área de Referencia y Gestión de Archivo Central</div>
    </div>

    <div class="meta-info">
        <strong>Filtro aplicado:</strong> ' . (!empty($buscar) ? htmlspecialchars($buscar) : 'Todos los registros') . ' | 
        <strong>Fecha de Impresión:</strong> ' . date('d/m/Y H:i') . '
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Hoja Ruta</th>
                <th style="width: 25%;">Datos de Ingreso</th>
                <th style="width: 25%;">Solicitante / Origen</th>
                <th style="width: 25%;">Datos de Salida / Despacho</th>
                <th style="width: 10%; text-align:center;">Estado</th>
            </tr>
        </thead>
        <tbody>';

foreach ($tramites as $t) {
    // Carga de sub-documentos agregados en fojas
    $stmtDocs = $pdo->prepare("SELECT nombre_documento, tipo_copia, cantidad FROM documentos_entregados WHERE tramite_id = ?");
    $stmtDocs->execute([$t['id']]);
    $subDocs = $stmtDocs->fetchAll();
    
    $listaDocsHtml = '';
    if (count($subDocs) > 0) {
        $listaDocsHtml .= '<ul class="doc-list">';
        foreach ($subDocs as $sd) {
            $listaDocsHtml .= '<li>' . htmlspecialchars($sd['nombre_documento']) . ' (' . htmlspecialchars($sd['tipo_copia']) . ' - ' . $sd['cantidad'] . ' f.)</li>';
        }
        $listaDocsHtml .= '</ul>';
    }

    $classEstado = ($t['estado'] === 'Pendiente') ? 'bg-pending' : (($t['estado'] === 'Prestado') ? 'bg-borrowed' : 'bg-success');
    
    $salidaHtml = '<em>Sin despacho</em>';
    if (!empty($t['nota_salida'])) {
        $salidaHtml = '<strong>' . htmlspecialchars($t['nota_salida']) . '</strong><br><span style="color:#555;">Ref: ' . htmlspecialchars($t['referencia_salida']) . '</span>';
        if (!empty($t['operador_salida'])) {
            $salidaHtml .= '<br><span style="font-size:7.5px; color:#16a34a;">Resp: ' . htmlspecialchars($t['operador_salida']) . '</span>';
        }
    }

    $regBy = !empty($t['operador_registro']) ? '<br><span style="font-size:7.5px; color:#475569;">Reg: ' . htmlspecialchars($t['operador_registro']) . '</span>' : '';

    $html .= '
            <tr>
                <td class="font-mono">' . htmlspecialchars($t['hoja_ruta']) . '</td>
                <td>
                    <strong>' . htmlspecialchars($t['nota_ingreso']) . '</strong><br>
                    <span style="color:#555;">Ref: ' . htmlspecialchars($t['referencia_ingreso']) . '</span>
                </td>
                <td>
                    <strong>' . htmlspecialchars($t['nombre_solicitante']) . '</strong><br>
                    <span style="color:#2563eb;">' . htmlspecialchars($t['nombre_area']) . '</span>' . $regBy . '
                </td>
                <td>' . $salidaHtml . $listaDocsHtml . '</td>
                <td style="text-align:center;"><span class="badge ' . $classEstado . '">' . $t['estado'] . '</span></td>
            </tr>';
}

$html .= '
        </tbody>
    </table>
</body>
</html>';

// INICIALIZACIÓN DE DOMPDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('letter', 'landscape'); // Formato Carta Horizontal para albergar las referencias extendidas de forma holgada
$dompdf->render();

// Forzar descarga del navegador con nombre limpio
$dompdf->stream("Reporte_General_Hojas_Ruta_" . date('Ymd') . ".pdf", array("Attachment" => true));
exit;