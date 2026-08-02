<?php
// usuarios.php
require_once 'config/conexion.php';
include 'includes/header.php';

// Seguridad estricta: Solo Administrador
if ($_SESSION['usuario_rol'] !== 'Administrador') {
    header("Location: index.php");
    exit;
}

$mensaje = '';
$usuario_edit = null;

// --- ACCIÓN: CAPTURAR DATOS PARA EDITAR (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id_edit = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT id, nombre_completo, usuario, rol FROM usuarios WHERE id = ?");
    $stmt->execute([$id_edit]);
    $usuario_edit = $stmt->fetch();
}

// --- ACCIÓN: BORRAR USUARIO (GET) ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_delete = intval($_GET['id']);
    
    // Evitar que el administrador se borre a sí mismo accidentalmente
    if ($id_delete === intval($_SESSION['usuario_id'])) {
        $mensaje = '<div class="alert alert-danger border-0 small shadow-sm"><i class="bi bi-x-circle-fill me-2"></i>No puedes eliminar tu propia cuenta activa.</div>';
    } else {
        try {
            $del = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $del->execute([$id_delete]);
            $mensaje = '<div class="alert alert-success border-0 small shadow-sm"><i class="bi bi-check-circle-fill me-2"></i>Usuario eliminado correctamente del sistema.</div>';
        } catch (\PDOException $e) {
            $mensaje = '<div class="alert alert-danger border-0 small">Error al eliminar: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// --- ACCIÓN: PROCESAR FORMULARIO (POST - REGISTRAR O ACTUALIZAR) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user         = intval($_POST['id_usuario'] ?? 0);
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $usuario         = trim($_POST['usuario'] ?? '');
    $contrasena      = $_POST['contrasena'] ?? '';
    $rol             = $_POST['rol'] ?? 'Consulta';

    if (!empty($nombre_completo) && !empty($usuario)) {
        try {
            if ($id_user > 0) {
                // --- MODO ACTUALIZACIÓN (EDITAR) ---
                // Validar si el username ya lo tiene otro usuario
                $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ? AND id != ?");
                $check->execute([$usuario, $id_user]);
                
                if ($check->fetch()) {
                    $mensaje = '<div class="alert alert-danger border-0 small shadow-sm"><i class="bi bi-x-circle-fill me-2"></i>El nombre de usuario ya está en uso por otro operador.</div>';
                } else {
                    if (!empty($contrasena)) {
                        // Si escribió una nueva contraseña, se encripta y se actualiza todo
                        $passHash = password_hash($contrasena, PASSWORD_BCRYPT);
                        $upd = $pdo->prepare("UPDATE usuarios SET nombre_completo = ?, usuario = ?, contrasena = ?, rol = ? WHERE id = ?");
                        $upd->execute([$nombre_completo, $usuario, $passHash, $rol, $id_user]);
                    } else {
                        // Si dejó la contraseña en blanco, se conservará la que ya tiene guardada
                        $upd = $pdo->prepare("UPDATE usuarios SET nombre_completo = ?, usuario = ?, rol = ? WHERE id = ?");
                        $upd->execute([$nombre_completo, $usuario, $rol, $id_user]);
                    }
                    $mensaje = '<div class="alert alert-success border-0 small shadow-sm"><i class="bi bi-check-circle-fill me-2"></i>Datos de usuario actualizados con éxito.</div>';
                }
            } else {
                // --- MODO REGISTRO (NUEVO) ---
                $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ?");
                $check->execute([$usuario]);
                
                if ($check->fetch()) {
                    $mensaje = '<div class="alert alert-danger border-0 small shadow-sm"><i class="bi bi-x-circle-fill me-2"></i>El nombre de usuario ya está registrado.</div>';
                } else {
                    $passHash = password_hash($contrasena, PASSWORD_BCRYPT);
                    $ins = $pdo->prepare("INSERT INTO usuarios (nombre_completo, usuario, contrasena, rol) VALUES (?, ?, ?, ?)");
                    $ins->execute([$nombre_completo, $usuario, $passHash, $rol]);
                    $mensaje = '<div class="alert alert-success border-0 small shadow-sm"><i class="bi bi-check-circle-fill me-2"></i>Usuario operador registrado con éxito.</div>';
                }
            }
        } catch (\PDOException $e) {
            $mensaje = '<div class="alert alert-danger border-0 small">Error operativo: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Obtener la lista actualizada de usuarios existentes
$listaUsuarios = $pdo->query("SELECT id, nombre_completo, usuario, rol, creado_el FROM usuarios ORDER BY id DESC")->fetchAll();
?>

<div class="container">
    <div class="mb-4">
        <h1 class="h3 mb-0 text-dark fw-bold"><i class="bi bi-gear-fill me-2 text-primary"></i>Gestión de Personal y Usuarios</h1>
        <p class="text-muted small">Registra, modifica o da de baja cuentas de acceso al sistema</p>
    </div>

    <?= $mensaje ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="card-title mb-0 text-secondary fw-semibold">
                        <?php if ($usuario_edit): ?>
                            <i class="bi bi-pencil-square me-2 text-warning"></i>Modificar Operador
                        <?php else: ?>
                            <i class="bi bi-person-plus-fill me-2 text-primary"></i>Nuevo Operador
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body p-4 pt-2">
                    <form action="usuarios.php" method="POST" class="needs-validation" novalidate>
                        
                        <input type="hidden" name="id_usuario" value="<?= $usuario_edit ? $usuario_edit['id'] : 0 ?>">
                        
                        <div class="mb-3">
                            <label for="nombre_completo" class="form-label small fw-bold">Nombre Completo</label>
                            <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" value="<?= $usuario_edit ? htmlspecialchars($usuario_edit['nombre_completo']) : '' ?>" placeholder="Ej: Juan Pérez" required>
                        </div>

                        <div class="mb-3">
                            <label for="usuario" class="form-label small fw-bold">Nombre de Usuario (Login)</label>
                            <input type="text" class="form-control" id="usuario" name="usuario" value="<?= $usuario_edit ? htmlspecialchars($usuario_edit['usuario']) : '' ?>" placeholder="Ej: jperez" required autocomplete="off">
                        </div>

                        <div class="mb-3">
                            <label for="contrasena" class="form-label small fw-bold">
                                Contraseña <?= $usuario_edit ? '<span class="text-muted fw-normal">(Dejar en blanco para no cambiar)</span>' : '' ?>
                            </label>
                            <input type="password" class="form-control" id="contrasena" name="contrasena" placeholder="<?= $usuario_edit ? 'Nueva clave opcional' : 'Mínimo 6 caracteres' ?>" <?= $usuario_edit ? '' : 'required' ?>>
                        </div>

                        <div class="mb-4">
                            <label for="rol" class="form-label small fw-bold">Rol / Nivel de Acceso</label>
                            <select class="form-select" id="rol" name="rol" required>
                                <option value="Consulta" <?= ($usuario_edit && $usuario_edit['rol'] === 'Consulta') ? 'selected' : '' ?>>Consulta (Solo Lectura)</option>
                                <option value="Responsable" <?= ($usuario_edit && $usuario_edit['rol'] === 'Responsable') ? 'selected' : '' ?>>Responsable (Operativo)</option>
                                <option value="Administrador" <?= ($usuario_edit && $usuario_edit['rol'] === 'Administrador') ? 'selected' : '' ?>>Administrador (Total)</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn <?= $usuario_edit ? 'btn-warning' : 'btn-primary' ?> fw-semibold shadow-sm text-uppercase py-2">
                                <i class="bi bi-save me-1"></i> <?= $usuario_edit ? 'Actualizar Cambios' : 'Registrar Acceso' ?>
                            </button>
                            <?php if ($usuario_edit): ?>
                                <a href="usuarios.php" class="btn btn-light border fw-semibold py-2">Cancelar Edición</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-secondary fw-semibold"><i class="bi bi-people me-2 text-success"></i>Cuentas Activas</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Nombre Completo</th>
                                    <th>Usuario</th>
                                    <th>Rol</th>
                                    <th class="text-center" style="width: 140px;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listaUsuarios as $user): 
                                    $colorRol = $user['rol'] === 'Administrador' ? 'bg-danger' : ($user['rol'] === 'Responsable' ? 'bg-primary' : 'bg-secondary');
                                ?>
                                    <tr>
                                        <td class="fw-bold text-dark ps-4">
                                            <i class="bi bi-person-circle text-muted me-2"></i><?= htmlspecialchars($user['nombre_completo']) ?>
                                        </td>
                                        <td class="text-secondary fw-medium">@<?= htmlspecialchars($user['usuario']) ?></td>
                                        <td><span class="badge <?= $colorRol ?> px-2 py-1.5 rounded fw-semibold"><?= $user['rol'] ?></span></td>
                                        <td class="text-center pe-3">
                                            <div class="btn-group shadow-sm">
                                                <a href="usuarios.php?action=edit&id=<?= $user['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar Parámetros">
                                                    <i class="bi bi-pencil-fill"></i>
                                                </a>
                                                <a href="usuarios.php?action=delete&id=<?= $user['id'] ?>" class="btn btn-sm btn-outline-danger" title="Eliminar Acceso" onclick="return confirm('¿Seguro que deseas dar de baja de forma permanente a este usuario?');">
                                                    <i class="bi bi-trash-fill"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
