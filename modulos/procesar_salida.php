<?php
require_once '../config/conexion.php';
session_start();
if ($_SESSION['usuario_rol'] === 'Consulta') { die("No autorizado"); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id_tramite'] ?? 0);
    $nota_salida = trim($_POST['nota_salida'] ?? '');
    $fecha_salida = $_POST['fecha_salida'] ?? date('Y-m-d');

    try {
        $stmt = $pdo->prepare("UPDATE tramites SET nota_salida = ?, fecha_salida = ?, estado = 'Entregado' WHERE id = ?");
        $stmt->execute([$nota_salida, $fecha_salida, $id]);
        header("Location: ../index.php?status=success");
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
}