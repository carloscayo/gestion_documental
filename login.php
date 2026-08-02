<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingreso al Sistema - Área de Referencia</title>
    <!-- Bootstrap 5 & Iconos -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        body { 
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        /* Contenedor principal de pantalla dividida */
        .login-wrapper {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            max-width: 960px;
            width: 100%;
            min-height: 580px;
            border: none;
        }

        /* Panel Izquierdo: Corporativo / Institucional */
        .brand-panel {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #2563eb 100%);
            padding: 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: #ffffff;
            position: relative;
        }

        .brand-panel::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('https://www.transparenttextures.com/patterns/cubes.png');
            opacity: 0.1;
            pointer-events: none;
        }

        .logo-container {                          
            margin-bottom: 5rem;
        }

        .logo-img {
            max-height: 120px;
            object-fit: contain;
        }

        /* Panel Derecho: Formulario */
        .form-panel {
            padding: 4rem 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-control {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            color: #1e293b;
            background-color: #f8fafc;
            transition: all 0.2s ease-in-out;
        }

        .form-control:focus {
            border-color: #2563eb;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }

        .form-floating > label {
            padding-left: 1rem;
            color: #64748b;
        }

        /* Contenedor del campo password y el ojo */
        .password-container {
            position: relative;
        }

        .password-container .form-control {
            padding-right: 3rem !important;
        }

        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            z-index: 5;
            padding: 0;
            font-size: 1.2rem;
            cursor: pointer;
            transition: color 0.2s;
            display: flex;
            align-items: center;
            height: 100%;
        }

        .toggle-password:hover {
            color: #2563eb;
        }

        /* Botón de ingreso premium */
        .btn-submit {
            background-color: #2563eb;
            border: none;
            border-radius: 12px;
            padding: 0.8rem;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.5px;
            transition: all 0.2s;
        }

        .btn-submit:hover {
            background-color: #1d4ed8;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.3);
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center px-2">
    <div class="row login-wrapper g-0 m-3 m-md-0">
        
        <!-- COLUMNA IZQUIERDA: DISEÑO DE MARCA E INSTITUCIÓN -->
        <div class="col-md-5 brand-panel d-none d-md-flex text-center">
            <div class="logo-container">
                <!-- Se hace referencia a la imagen del logo oficial de COMIBOL -->
                <img src="img/logocomibol.png" alt="Logo COMIBOL" class="img-flud logo-img">
            </div>
            <h4 class="fw-bold mb-2" style="letter-spacing: -0.5px;">SISTEMA DE ARCHIVO  COMIBOL</h4>
            <p class="small opacity-75 px-2">Área de Referencia y Control Documental.</p>
            
            <div class="mt-auto pt-4 border-top border-white border-opacity-10 w-100 opacity-50 small font-monospace" style="font-size:0.7rem;">
                SIAH • 2026
            </div>
        </div>

        <!-- COLUMNA DERECHA: FORMULARIO LIMPIO Y ENFOCADO -->
        <div class="col-md-7 form-panel">
            
            <!-- Logo alternativo visible solo en celulares -->
            <div class="text-center mb-4 d-md-none">
                <img src="img/logo_comibols.png" alt="Logo" class="img-fluid mb-2" style="max-height: 70px;">
                <h4 class="fw-bold text-dark mb-0">COMIBOL</h4>
                <small class="text-muted">Control Documental</small>
            </div>

            <div class="mb-4 text-start">
                <h2 class="h3 fw-bold text-dark mb-1" style="letter-spacing: -0.5px;">Autenticación de Usuario</h2>
                <p class="text-muted small">Ingrese sus credenciales de seguridad asignadas.</p>
            </div>

            <!-- Alerta de errores de validación -->
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger border-0 rounded-3 small p-3 d-flex align-items-center mb-4 shadow-sm" style="background-color: #fef2f2; color: #991b1b;" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
                    <div><strong>Acceso denegado:</strong> Las credenciales introducidas no son correctas.</div>
                </div>
            <?php endif; ?>

            <form action="modulos/procesar_login.php" method="POST" class="needs-validation" novalidate>
                
                <!-- Entrada: Usuario -->
                <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="usuario" name="usuario" placeholder="usuario" required autocomplete="off">
                    <label for="usuario"><i class="bi bi-person me-2"></i>Usuario</label>
                </div>
                
                <!-- Entrada: Contraseña con el Conmutador Ocular -->
                <div class="form-floating mb-4 password-container">
                    <input type="password" class="form-control" id="contrasena" name="contrasena" placeholder="Contraseña" required>
                    <label for="contrasena"><i class="bi bi-lock me-2"></i>Contraseña de Acceso</label>
                    
                    <!-- Botón interactivo invisible del ojo -->
                    <button type="button" class="toggle-password" id="btnTogglePassword" title="Mostrar/Ocultar Contraseña">
                        <i class="bi bi-eye" id="iconEye"></i>
                    </button>
                </div>

                <!-- Botón de Envío -->
                <button class="w-100 btn btn-primary btn-submit py-3 text-uppercase shadow-sm" type="submit">
                    <i class="bi bi-shield-shaded me-2"></i>Ingresar al Sistema
                </button>
            </form>
            
            <p class="mt-5 mb-0 text-muted text-center text-md-start small d-md-none">&copy; 2026 Área de Referencia</p>
        </div>

    </div>
</div>

<!-- LÓGICA INTERACTIVA JAVASCRIPT NATIVA -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnTogglePassword = document.getElementById('btnTogglePassword');
    const passwordInput = document.getElementById('contrasena');
    const iconEye = document.getElementById('iconEye');

    btnTogglePassword.addEventListener('click', function () {
        // Conmutar el tipo de atributo del input
        const isPassword = passwordInput.getAttribute('type') === 'password';
        passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
        
        // Intercambiar las clases del icono de Bootstrap
        if (isPassword) {
            iconEye.classList.remove('bi-eye');
            iconEye.classList.add('bi-eye-slash');
        } else {
            iconEye.classList.remove('bi-eye-slash');
            iconEye.classList.add('bi-eye');
        }
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>