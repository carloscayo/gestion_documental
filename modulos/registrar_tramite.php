<?php
// modulos/registrar_tramite.php
require_once '../config/conexion.php';
session_start();

if ($_SESSION['usuario_rol'] === 'Consulta') { die("No autorizado"); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CAPTURA DEL NUEVO CAMPO
    $tipo_hoja          = trim($_POST['tipo_hoja'] ?? 'Interna'); 
    
    $hoja_ruta          = trim($_POST['hoja_ruta'] ?? '');
    $nota_ingreso       = trim($_POST['nota_ingreso'] ?? '');
    $referencia_ingreso = trim($_POST['referencia_ingreso'] ?? '');
    $nombre_solicitante = trim($_POST['nombre_solicitante'] ?? '');
    $area_id            = trim($_POST['area_id'] ?? '');
    $fecha_ingreso      = $_POST['fecha_ingreso'] ?? date('Y-m-d');

    $id_usuario_activo  = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : null;

    if (empty($hoja_ruta) || empty($nota_ingreso) || empty($nombre_solicitante) || empty($area_id)) {
        header("Location: ../nuevo_tramite.php?status=error&msg=campos_vacios");
        exit;
    }

    try {
        $checkHR = $pdo->prepare("SELECT id FROM tramites WHERE hoja_ruta = ?");
        $checkHR->execute([$hoja_ruta]);
        $existe_repetida = $checkHR->fetch();

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id FROM solicitantes WHERE nombre_solicitante = ?");
        $stmt->execute([$nombre_solicitante]);
        $sol = $stmt->fetch();
        $sol_id = $sol ? $sol['id'] : null;

        if (!$sol_id) {
            $stmt = $pdo->prepare("INSERT INTO solicitantes (nombre_solicitante) VALUES (?)");
            $stmt->execute([$nombre_solicitante]);
            $sol_id = $pdo->lastInsertId();
        }

        // INSERCIÓN ACTUALIZADA INCLUYENDO TIPO DE HOJA
        $stmt = $pdo->prepare("INSERT INTO tramites (hoja_ruta, tipo_hoja, nota_ingreso, referencia_ingreso, solicitante_id, area_id, fecha_ingreso, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$hoja_ruta, $tipo_hoja, $nota_ingreso, $referencia_ingreso, $sol_id, $area_id, $fecha_ingreso, $id_usuario_activo]);

        $pdo->commit();
        
        if ($existe_repetida) {
            header("Location: ../index.php?status=warning_duplicate&hr=" . urlencode($hoja_ruta));
        } else {
            header("Location: ../index.php?status=success");
        }
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        die("Error Crítico al procesar el trámite: " . $e->getMessage());
    }
}