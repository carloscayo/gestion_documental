<?php
// eliminar_tramite.php
require_once 'config/conexion.php';
session_start();

// Control de seguridad institucional: Solo el Administrador puede eliminar
if (($_SESSION['usuario_rol'] ?? '') !== 'Administrador') {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $pdo->beginTransaction();

        // 1. Eliminar primero los desgloses de fojas asociados (Evita fallas de llaves foráneas)
        $stmt1 = $pdo->prepare("DELETE FROM documentos_entregados WHERE tramite_id = ?");
        $stmt1->execute([$id]);

        // 2. Eliminar el trámite maestro
        $stmt2 = $pdo->prepare("DELETE FROM tramites WHERE id = ?");
        $stmt2->execute([$id]);

        $pdo->commit();
        header("Location: historial.php?status=delete_success");
        exit;
    } catch (\PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        die("Error al eliminar el trámite de forma permanente: " . $e->getMessage());
    }
}

header("Location: historial.php");
exit;