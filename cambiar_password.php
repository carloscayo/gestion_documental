<?php
// cambiar_password.php
require_once 'config/conexion.php';
include 'includes/header.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario     = $_SESSION['usuario_id'];
    $pass_actual    = $_POST['pass_actual'] ?? '';
    $pass_nueva     = $_POST['pass_nueva'] ?? '';
    $pass_confirmar = $_POST['pass_confirmar'] ?? '';

    if (!empty($pass_actual) && !empty($pass_nueva) && !empty($pass_confirmar)) {
        if ($pass_nueva !== $pass_confirmar) {
            $mensaje = '<div class="alert alert-danger border-0 small shadow-sm"><i class="bi bi-x-circle-fill me-2"></i>La nueva contraseña y su confirmación no coinciden.</div>';
        } else {
            try {
                // 1. Traer la contraseña actual desde la Base de Datos
                $stmt = $pdo->prepare("SELECT contrasena FROM usuarios WHERE id = ?");
                $stmt->execute([$id_usuario]);
                $user = $stmt->fetch();

                if ($user) {
                    // 2. Verificar correspondencia (soporta el texto plano 'admin123' o Hash encriptado)
                    $pass_valida = ($pass_actual === $user['contrasena'] || password_verify($pass_actual, $user['contrasena']));

                    if ($pass_valida) {
                        // 3. Encriptar la nueva clave con el estándar bcrypt de PHP
                        $nuevo_hash = password_hash($pass_nueva, PASSWORD_BCRYPT);

                        // 4. Actualizar en MySQL
                        $update = $pdo->prepare("UPDATE usuarios SET contrasena = ? WHERE id = ?");
                        $update->execute([$nuevo_hash, $id_usuario]);

                        $mensaje = '<div class="alert alert-success border-0 small shadow-sm"><i class="bi bi-check-circle-fill me-2"></i>Contraseña actualizada con éxito. Se aplicará en tu próximo inicio de sesión.</div>';
                    } else {
                        $mensaje = '<div class="alert alert-danger border-0 small shadow-sm"><i class="bi bi-x-circle-fill me-2"></i>La contraseña actual introducida es incorrecta.</div>';
                    }
                }
            } catch (\PDOException $e) {
                $mensaje = '<div class="alert alert-danger border-0 small">Error técnico: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    } else {
        $mensaje = '<div class="alert alert-danger border-0 small shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i>Por favor, rellena todos los campos obligatorios.</div>';
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            
            <div class="d-flex align-items-center mb-4">
                <a href="index.php" class="btn btn-outline-secondary me-3 btn-sm">
                    <i class="bi bi-arrow-left"></i> Panel
                </a>
                <h2 class="h3 mb-0 text-dark fw-bold"><i class="bi bi-shield-lock me-2 text-primary"></i>Seguridad de la Cuenta</h2>
            </div>

            <?= $mensaje ?>

            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="card-title mb-0 text-secondary fw-semibold">
                        <i class="bi bi-key-fill me-2 text-warning"></i>Modificar Contraseña
                    </h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <form action="cambiar_password.php" method="POST" class="needs-validation" novalidate>
                        
                        <div class="mb-3">
                            <label for="pass_actual" class="form-label small fw-bold">Contraseña Actual</label>
                            <input type="password" class="form-control" id="pass_actual" name="pass_actual" placeholder="Ingresa tu contraseña vigente" required>
                            <div class="invalid-feedback">Debes verificar tu clave actual.</div>
                        </div>

                        <hr class="text-muted my-3">

                        <div class="mb-3">
                            <label for="pass_nueva" class="form-label small fw-bold">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="pass_nueva" name="pass_nueva" placeholder="Mínimo 6 caracteres sugerido" required>
                            <div class="invalid-feedback">Escribe una nueva contraseña de acceso.</div>
                        </div>

                        <div class="mb-4">
                            <label for="pass_confirmar" class="form-label small fw-bold">Confirmar Nueva Contraseña</label>
                            <input type="password" class="form-control" id="pass_confirmar" name="pass_confirmar" placeholder="Repite la nueva contraseña" required>
                            <div class="invalid-feedback">Confirma la contraseña ingresada arriba.</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold shadow-sm text-uppercase py-2">
                            <i class="bi bi-shield-check me-1"></i> Actualizar Credenciales
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
// Validación visual nativa de Bootstrap 5
document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
            form.classList.add('was-validated');
        }, false);
    });
});
</script>

<?php include 'includes/footer.php'; ?>