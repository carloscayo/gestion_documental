<?php
// modulos/ajax_adicionar_area.php
require_once '../config/conexion.php';
session_start();

if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] === 'Consulta') { 
    die("Acceso denegado"); 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_area = trim($_POST['nombre_area'] ?? '');
    
    // 1. RECUPERAR LOS DATOS ESPEJO (Incluyendo el nuevo Tipo de Hoja)
    $m_tipo = urlencode($_POST['mirror_tipo'] ?? 'Interna');
    $m_hr   = urlencode($_POST['mirror_hr'] ?? '');
    $m_ni   = urlencode($_POST['mirror_ni'] ?? '');
    $m_ref  = urlencode($_POST['mirror_ref'] ?? '');
    $m_sol  = urlencode($_POST['mirror_sol'] ?? '');

    // 2. CONSTRUIR LA URL BASE DE RETORNO PARA PRESERVAR LOS DATOS ESCRITOS
    $url_retorno = "../nuevo_tramite.php?status=area_success&pre_tipo={$m_tipo}&pre_hr={$m_hr}&pre_ni={$m_ni}&pre_ref={$m_ref}&pre_sol={$m_sol}";
    $url_error   = "../nuevo_tramite.php?pre_tipo={$m_tipo}&pre_hr={$m_hr}&pre_ni={$m_ni}&pre_ref={$m_ref}&pre_sol={$m_sol}&error_area=";

    if (empty($nombre_area)) {
        header("Location: " . $url_error . urlencode("El nombre de la oficina/área es obligatorio."));
        exit;
    }

    try {
        // Verificar si el área ya existe para evitar duplicados
        $stmt_check = $pdo->prepare("SELECT id FROM areas WHERE nombre_area = ?");
        $stmt_check->execute([$nombre_area]);
        if ($stmt_check->fetch()) {
            header("Location: " . $url_error . urlencode("Esta área u oficina ya se encuentra registrada."));
            exit;
        }

        // Registrar la nueva área
        $stmt_insert = $pdo->prepare("INSERT INTO areas (nombre_area) VALUES (?)");
        $stmt_insert->execute([$nombre_area]);
        $nuevo_id = $pdo->lastInsertId();

        // Retornar añadiendo el ID de la nueva área para que se autoseleccione
        header("Location: " . $url_retorno . "&area_nueva_id=" . $nuevo_id);
        exit;

    } catch (PDOException $e) {
        die("Error de base de datos al registrar el área: " . $e->getMessage());
    }
}
?>