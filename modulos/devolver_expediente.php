<?php
// modulos/devolver_expediente.php
require_once '../config/conexion.php';
session_start();
if ($_SESSION['usuario_rol'] === 'Consulta') { die("No autorizado"); }

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("UPDATE tramites SET estado = 'Entregado', fecha_devolucion = ? WHERE id = ?");
        $stmt->execute([date('Y-m-d'), $id]);
        header("Location: ../index.php?status=returned");
        exit;
    } catch (\PDOException $e) {
        die("Error al registrar devolución: " . $e->getMessage());
    }
}
header("Location: ../index.php");
exit;