<?php
// includes/header.php

// 1. CONTROL DE SESIONES SEGURO
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirección forzada al login si intenta navegar sin haber iniciado sesión
if (!isset($_SESSION['usuario_id']) && basename($_SERVER['PHP_SELF']) !== 'login.php') {
    header("Location: login.php");
    exit;
}

// Capturar el rol actual para la inyección de permisos en las vistas
$userRol = $_SESSION['usuario_rol'] ?? 'Consulta';
$url_actual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Referencia</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        :root {
            --comibol-blue-dark: #0f172a;   /* Azul obscuro profundo */
            --comibol-blue-light: #1e3a8a;  /* Azul institucional */
            --comibol-gold: #f59e0b;        /* Oro Minero COMIBOL */
            --comibol-gold-hover: #d97706;  /* Oro Minero Oscuro */
            --bg-light: #f1f5f9;            /* Fondo gris claro moderno */
            --text-dark: #1e293b;
        }

        body { 
            display: flex; 
            flex-direction: column; 
            min-height: 100vh; 
            background-color: var(--bg-light);
            color: var(--text-dark);
            font-family: 'Inter', sans-serif;
        }

        main { 
            flex: 1; 
        }
        
        .navbar-custom {
            background: linear-gradient(135deg, var(--comibol-blue-dark) 0%, var(--comibol-blue-light) 100%) !important;
            border-bottom: 3px solid var(--comibol-gold); /* Línea dorada divisoria */
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
            padding: 0.65rem 1.5rem;
        }

        .navbar-brand-custom {
            font-weight: 700;
            color: #ffffff !important;
            letter-spacing: -0.3px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ENLACES DEL MENÚ CON EFECTO DE COLOR DINÁMICO */
        .nav-link-custom {
            color: rgba(255, 255, 255, 0.75) !important;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.6rem 1.1rem !important;
            border-radius: 10px;
            transition: all 0.25s ease-in-out;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Al pasar el mouse: Iluminación sutil */
        .nav-link-custom:hover {
            color: #ffffff !important;
            background-color: rgba(255, 255, 255, 0.08);
        }

        /* Pestaña activa: Toma el color Oro Minero de COMIBOL */
        .nav-link-custom.active {
            color: var(--comibol-blue-dark) !important;
            background-color: var(--comibol-gold) !important;
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.3);
        }

        /* RECUADRO DE USUARIO ADAPTADO AL COLOR GENERAL */
        .user-dropdown-toggle {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: #ffffff !important;
            border-radius: 100px !important;
            padding: 0.5rem 1.2rem !important;
            transition: all 0.2s;
        }

        .user-dropdown-toggle:hover {
            background-color: rgba(255, 255, 255, 0.18) !important;
            border-color: var(--comibol-gold) !important;
        }

        /* ESTILOS DE COMPONENTES INTERNOS PARA UNIFICAR EL DISEÑO */
        .card {
            border-radius: 16px !important;
            border: none !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03) !important;
        }

        .btn-primary {
            background-color: var(--comibol-blue-light) !important;
            border-color: var(--comibol-blue-light) !important;
            border-radius: 10px !important;
        }
        .btn-primary:hover {
            background-color: var(--comibol-blue-dark) !important;
            box-shadow: 0 4px 12px rgba(30, 58, 138, 0.25);
        }

        .dropdown-menu-custom {
            border-radius: 14px !important;
            padding: 0.6rem;
            min-width: 210px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1) !important;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            
            <a class="navbar-brand navbar-brand-custom" href="index.php">
                <div class="text-white p-2 rounded-3 d-inline-flex align-items-center justify-content-center" style="background-color: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.15);">
                    <i class="bi bi-archive-fill fs-5" style="color: var(--comibol-gold);"></i>
                </div>
                <span class="fs-5 fw-bold tracking-wider">Referencia <span class="fw-light opacity-50" style="font-size:0.85rem;"> - SIAH</span></span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                    
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom <?= $url_actual === 'index.php' ? 'active' : '' ?>" href="index.php">
                            <i class="bi bi-speedometer2"></i> Panel
                        </a>
                    </li>
                    
                    <?php if ($userRol !== 'Consulta'): ?>
                        <li class="nav-item">
                            <a class="nav-link nav-link-custom <?= $url_actual === 'nuevo_tramite.php' ? 'active' : '' ?>" href="nuevo_tramite.php">
                                <i class="bi bi-plus-circle"></i> Nuevo Trámite
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom <?= strpos($url_actual, 'historial.php') !== false ? 'active' : '' ?>" href="historial.php?pagina=1">
                            <i class="bi bi-journal-text"></i> Historial
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom <?= $url_actual === 'estadisticas.php' ? 'active' : '' ?>" href="estadisticas.php">
                            <i class="bi bi-bar-chart-line"></i> Estadísticas
                        </a>
                    </li>

                    <?php if ($userRol === 'Administrador'): ?>
                        <li class="nav-item">
                            <a class="nav-link nav-link-custom <?= $url_actual === 'usuarios.php' ? 'active' : '' ?>" href="usuarios.php">
                                <i class="bi bi-people-fill"></i> Usuarios
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="nav-item dropdown ms-lg-2 mt-2 mt-lg-0">
                        <a class="nav-link dropdown-toggle btn btn-sm user-dropdown-toggle px-3 align-items-center d-flex gap-2" href="#" id="userDrop" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5" style="color: var(--comibol-gold);"></i> 
                            <span class="small fw-semibold"><?= isset($_SESSION['nombre_completo']) ? htmlspecialchars($_SESSION['nombre_completo']) : 'Usuario'; ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 mt-2 dropdown-menu-custom shadow-lg animate__animated animate__fadeIn animate__faster" aria-labelledby="userDrop">
                            <li>
                                <div class="px-3 py-2 rounded-3 mb-2 text-start" style="background-color: #f8fafc; border-left: 3px solid var(--comibol-blue-light);">
                                    <span class="text-muted d-block" style="font-size: 0.68rem; font-weight: 600; text-uppercase: true; letter-spacing: 0.5px;">Nivel de Cuenta</span>
                                    <strong class="text-dark small"><i class="bi bi-shield-lock-fill text-primary me-1"></i><?= $userRol ?></strong>
                                </div>
                            </li>
                            
                            <li>
                                <a class="dropdown-item small py-2 rounded-2" href="cambiar_password.php">
                                    <i class="bi bi-key-fill text-warning me-2"></i>Cambiar Contraseña
                                </a>
                            </li>
                            
                            <li><hr class="dropdown-divider my-1"></li>
                            
                            <li>
                                <a class="dropdown-item text-danger fw-semibold py-2 rounded-2" href="logout.php" onclick="return confirm('¿Confirma que desea cerrar su sesión actual?')">
                                    <i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión
                                </a>
                            </li>
                        </ul>
                    </li>

                </ul>
            </div>
        </div>
    </nav>
    
    <main class="py-4 animate__animated animate__fadeIn animate__faster">