<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Usuario.php';
require_once '../models/Membresia.php';
require_once '../models/Asistencia.php';
require_once '../models/Reserva.php';

// Solo miembros pueden acceder a esta página
requireAuth(['miembro']);

$database = new Database();
$db = $database->getConnection();

$usuario = new Usuario($db);
$membresia = new Membresia($db);
$asistencia = new Asistencia($db);
$reserva = new Reserva($db);

$mensaje = '';
$error = '';

// Obtener datos del usuario actual CON VALIDACIÓN
$usuario_actual = $usuario->obtenerPorId($_SESSION['id_usuario']);

// VERIFICAR SI SE ENCONTRÓ EL USUARIO
if (!$usuario_actual) {
    // Si no se encuentra el usuario, cerrar sesión y redirigir
    session_destroy();
    header("Location: ../index.php?error=usuario_no_encontrado");
    exit();
}

// Obtener membresía actual
$membresia_actual = $membresia->obtenerPorMiembro($_SESSION['id_usuario']);

// Obtener estadísticas de asistencia
$estadisticas_asistencia = $asistencia->obtenerEstadisticas($_SESSION['id_usuario']);
if (!$estadisticas_asistencia) {
    $estadisticas_asistencia = [
        'total_clases' => 0,
        'asistencias' => 0,
        'faltas' => 0,
        'porcentaje_asistencia' => 0
    ];
}

// Obtener historial de asistencias (últimas 10)
$historial_asistencias = $asistencia->obtenerPorMiembro($_SESSION['id_usuario'], 10);

// Obtener reservas activas
$reservas_activas = $reserva->obtenerPorUsuario($_SESSION['id_usuario']);

// Procesar actualización de perfil
if ($_POST && isset($_POST['actualizar_perfil'])) {
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    
    // Verificar si el email ya existe (excluyendo el usuario actual)
    $usuario_existente = $usuario->obtenerPorEmail($email);
    if ($usuario_existente && $usuario_existente['id_usuario'] != $_SESSION['id_usuario']) {
        $error = "El email ya está en uso por otro usuario.";
    } else {
        if ($usuario->actualizar($_SESSION['id_usuario'], $email, $usuario_actual['nombre'], $telefono, 1)) {
            $mensaje = "Perfil actualizado correctamente.";
            // Actualizar datos en sesión
            $_SESSION['email'] = $email;
            // Recargar datos del usuario
            $usuario_actual = $usuario->obtenerPorId($_SESSION['id_usuario']);
        } else {
            $error = "Error al actualizar el perfil.";
        }
    }
}

// Procesar cambio de contraseña
if ($_POST && isset($_POST['cambiar_contrasena'])) {
    $contrasena_actual = $_POST['contrasena_actual'];
    $nueva_contrasena = $_POST['nueva_contrasena'];
    $confirmar_contrasena = $_POST['confirmar_contrasena'];
    
    // Verificar contraseña actual
    if ($contrasena_actual !== $usuario_actual['contrasena']) {
        $error = "La contraseña actual es incorrecta.";
    } elseif ($nueva_contrasena !== $confirmar_contrasena) {
        $error = "Las contraseñas nuevas no coinciden.";
    } else {
        if ($usuario->cambiarContrasena($_SESSION['id_usuario'], $nueva_contrasena)) {
            $mensaje = "Contraseña cambiada correctamente.";
        } else {
            $error = "Error al cambiar la contraseña.";
        }
    }
}

$page_title = "Mi Perfil";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <div class="profile-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem 0; margin-bottom: 2rem;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-user-circle me-2"></i>Mi Perfil</h1>
                    <p class="lead mb-0">Gestiona tu información personal y revisa tu actividad</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="dashboard.php" class="btn btn-light">
                        <i class="fas fa-arrow-left me-2"></i>Volver al Dashboard
                    </a>
                    <a href="../logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Alertas -->
        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-user-circle fa-5x text-primary"></i>
                        </div>
                        <h5><?php echo htmlspecialchars($usuario_actual['nombre'] ?? 'Nombre no disponible'); ?></h5>
                        <p class="text-muted"><?php echo htmlspecialchars($usuario_actual['email'] ?? 'Email no disponible'); ?></p>
                        <p class="text-muted small">
                            Miembro desde: 
                            <?php 
                            $fecha_registro = $usuario_actual['fecha_registro'] ?? null;
                            if ($fecha_registro) {
                                echo date('d/m/Y', strtotime($fecha_registro));
                            } else {
                                echo 'Fecha no disponible';
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Contenido Principal -->
            <div class="col-md-9">
                <!-- Información Personal -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user me-2"></i>Información Personal
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Documento de Identidad</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($usuario_actual['id_usuario'] ?? 'No disponible'); ?>" readonly>
                                    <small class="form-text text-muted">El documento no se puede modificar</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nombre Completo</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($usuario_actual['nombre'] ?? 'No disponible'); ?>" readonly>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($usuario_actual['email'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Teléfono</label>
                                    <input type="text" class="form-control" name="telefono" value="<?php echo htmlspecialchars($usuario_actual['telefono'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Fecha de Registro</label>
                                    <input type="text" class="form-control" 
                                           value="<?php 
                                                $fecha_registro = $usuario_actual['fecha_registro'] ?? null;
                                                if ($fecha_registro) {
                                                    echo date('d/m/Y', strtotime($fecha_registro));
                                                } else {
                                                    echo 'No disponible';
                                                }
                                            ?>" 
                                           readonly>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Estado</label>
                                    <input type="text" class="form-control" value="<?php echo ($usuario_actual['activo'] ?? false) ? 'Activo' : 'Inactivo'; ?>" readonly>
                                </div>
                            </div>
                            
                            <button type="submit" name="actualizar_perfil" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Guardar Cambios
                            </button>
                        </form>

                        <!-- Cambio de Contraseña -->
                        <hr>
                        <h6 class="mb-3"><i class="fas fa-key me-2"></i>Cambiar Contraseña</h6>
                        <form method="POST" class="mt-3">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Contraseña Actual</label>
                                    <input type="password" class="form-control" name="contrasena_actual" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Nueva Contraseña</label>
                                    <input type="password" class="form-control" name="nueva_contrasena" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Confirmar Contraseña</label>
                                    <input type="password" class="form-control" name="confirmar_contrasena" required>
                                </div>
                            </div>
                            <button type="submit" name="cambiar_contrasena" class="btn btn-warning">
                                <i class="fas fa-sync-alt me-2"></i>Cambiar Contraseña
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>