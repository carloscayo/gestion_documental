<?php
session_start();
require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if (empty($usuario) || empty($contrasena)) {
        header("Location: ../login.php?error=1");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $userObj = $stmt->fetch();

        // VALIDACIÓN FLEXIBLE: Texto plano directo o encriptado
        if ($userObj && ($contrasena === $userObj['contrasena'] || password_verify($contrasena, $userObj['contrasena']))) {
            $_SESSION['usuario_id']       = $userObj['id'];
            $_SESSION['nombre_completo']   = $userObj['nombre_completo'];
            $_SESSION['usuario_rol']       = $userObj['rol'];

            header("Location: ../index.php");
            exit;
        } else {
            header("Location: ../login.php?error=1");
            exit;
        }
    } catch (\PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../login.php");
    exit;
}