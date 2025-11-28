<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Usuario.php';
require_once '../models/Membresia.php';
require_once '../models/Asistencia.php';
require_once '../models/Clase.php';
require_once '../models/Reserva.php';

// Solo miembros pueden acceder a esta página
requireAuth(['miembro']);

$database = new Database();
$db = $database->getConnection();

$usuario = new Usuario($db);
$membresia = new Membresia($db);
$asistencia = new Asistencia($db);
$clase = new Clase($db);
$reserva = new Reserva($db);

// Obtener datos del usuario actual CON VALIDACIÓN
$usuario_actual = $usuario->obtenerPorId($_SESSION['id_usuario']);

// VERIFICAR SI SE ENCONTRÓ EL USUARIO
if (!$usuario_actual) {
    // Si no se encuentra el usuario, cerrar sesión y redirigir
    session_destroy();
    header("Location: ../index.php?error=usuario_no_encontrado");
    exit();
}

// Obtener membresía actual (puede ser null si no tiene)
$membresia_actual = $membresia->obtenerPorMiembro($_SESSION['id_usuario']);

// Obtener estadísticas de asistencia (manejar caso null)
$estadisticas_asistencia = $asistencia->obtenerEstadisticas($_SESSION['id_usuario']);
if (!$estadisticas_asistencia) {
    $estadisticas_asistencia = [
        'total_clases' => 0,
        'asistencias' => 0,
        'faltas' => 0,
        'porcentaje_asistencia' => 0
    ];
}

// Obtener asistencias recientes (últimas 5)
$asistencias_recientes = $asistencia->obtenerRecientes($_SESSION['id_usuario'], 5);

// Obtener reservas activas
$reservas_activas = $reserva->obtenerPorUsuario($_SESSION['id_usuario']);

// Obtener clases disponibles hoy - CORREGIDO
$hoy = date('Y-m-d');
$dia_semana_hoy = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'][date('w')];
$todas_las_clases = $clase->leer(); // Usar el método existente
$clases_hoy = [];

// Filtrar clases para hoy
if ($todas_las_clases) {
    while ($clase_row = $todas_las_clases->fetch(PDO::FETCH_ASSOC)) {
        if ($clase_row['dia_semana'] == $dia_semana_hoy) {
            $clases_hoy[] = $clase_row;
        }
    }
}

// Convertir reservas activas a array para poder reutilizarlas
$reservas_array = [];
if ($reservas_activas) {
    while ($reserva_row = $reservas_activas->fetch(PDO::FETCH_ASSOC)) {
        $reservas_array[] = $reserva_row;
    }
}

// Contar reservas activas
$total_reservas = count($reservas_array);

// Calcular días restantes de membresía si existe
$dias_restantes = 0;
if ($membresia_actual) {
    $hoy_obj = new DateTime();
    $vencimiento_obj = new DateTime($membresia_actual['fecha_vencimiento']);
    $dias_restantes = $vencimiento_obj->diff($hoy_obj)->days;
}

$page_title = "Dashboard Miembro";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .stat-card {
            border-radius: 15px;
            transition: all 0.3s ease;
            border: none;
            color: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }
        
        .stat-card .card-body {
            position: relative;
            z-index: 1;
        }
        
        .stat-card i {
            opacity: 0.8;
        }
        
        .profile-sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .quick-action-card {
            border-radius: 15px;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .quick-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        
        .progress {
            height: 8px;
            border-radius: 10px;
        }
        
        .progress-bar {
            border-radius: 10px;
        }
        
        .list-group-item {
            border: none;
            border-bottom: 1px solid #eee;
            padding: 1rem 1.25rem;
            transition: background-color 0.2s;
        }
        
        .list-group-item:hover {
            background-color: #f8f9fa;
        }
        
        .list-group-item:last-child {
            border-bottom: none;
        }
        
        .badge-pill {
            border-radius: 20px;
            padding: 0.5em 0.8em;
        }
        
        .section-title {
            color: #495057;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
        }
        
        .class-badge {
            font-size: 0.75rem;
            padding: 0.3em 0.6em;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold"><i class="fas fa-tachometer-alt me-2"></i>Mi Dashboard</h1>
                    <p class="lead mb-0">Bienvenido de vuelta, <strong><?php echo htmlspecialchars($usuario_actual['nombre'] ?? 'Usuario'); ?></strong></p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="btn-group">
                        <a href="clases.php" class="btn btn-light me-2">
                            <i class="fas fa-dumbbell me-2"></i>Ver Clases
                        </a>
                        <a href="../logout.php" class="btn btn-outline-light">
                            <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Sidebar de Perfil Rápido -->
            <div class="col-lg-3 mb-4">
                <div class="card profile-sidebar">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                <i class="fas fa-user-circle fa-3x text-primary"></i>
                            </div>
                        </div>
                        <h5 class="fw-bold"><?php echo htmlspecialchars($usuario_actual['nombre'] ?? 'Nombre no disponible'); ?></h5>
                        <p class="mb-1"><?php echo htmlspecialchars($usuario_actual['email'] ?? 'Email no disponible'); ?></p>
                        <small class="text-light">Miembro desde: 
                            <?php 
                            $fecha_registro = $usuario_actual['fecha_registro'] ?? null;
                            if ($fecha_registro) {
                                echo date('d/m/Y', strtotime($fecha_registro));
                            } else {
                                echo 'Fecha no disponible';
                            }
                            ?>
                        </small>
                        
                        <hr class="my-3" style="border-color: rgba(255,255,255,0.3);">
                        
                        <!-- Estado de Membresía -->
                        <div class="mb-3">
                            <?php if ($membresia_actual): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-success fs-6"><?php echo $membresia_actual['tipo']; ?></span>
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-clock me-1"></i><?php echo $dias_restantes; ?> días
                                    </span>
                                </div>
                                <small class="d-block text-light">Vence: <?php echo date('d/m/Y', strtotime($membresia_actual['fecha_vencimiento'])); ?></small>
                                
                                <!-- Barra de progreso de membresía -->
                                <div class="progress mt-2 bg-white bg-opacity-25">
                                    <?php 
                                    $porcentaje_membresia = max(0, min(100, (30 - $dias_restantes) / 30 * 100));
                                    $color_clase = $dias_restantes > 7 ? 'bg-success' : ($dias_restantes > 3 ? 'bg-warning' : 'bg-danger');
                                    ?>
                                    <div class="progress-bar <?php echo $color_clase; ?>" role="progressbar" 
                                         style="width: <?php echo $porcentaje_membresia; ?>%" 
                                         aria-valuenow="<?php echo $porcentaje_membresia; ?>" 
                                         aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning text-center py-2">
                                    <small><i class="fas fa-exclamation-triangle me-1"></i>Sin membresía activa</small>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <a href="perfil.php" class="btn btn-outline-light btn-sm w-100">
                            <i class="fas fa-user-edit me-1"></i>Gestionar Perfil
                        </a>
                    </div>
                </div>

                <!-- Acciones Rápidas -->
                <div class="card quick-action-card mt-4">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Acciones Rápidas</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="clases.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-dumbbell text-primary me-2"></i>Reservar Clase
                            </a>
                            <a href="reservas.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-calendar-check text-success me-2"></i>Mis Reservas
                            </a>
                            <a href="asistencia.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-chart-bar text-info me-2"></i>Mi Asistencia
                            </a>
                            <a href="pagos.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-credit-card text-warning me-2"></i>Gestionar Pagos
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenido Principal -->
            <div class="col-lg-9">
                <!-- Tarjetas de Estadísticas -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Asistencias</h6>
                                        <h3 class="mb-0"><?php echo $estadisticas_asistencia['asistencias'] ?? 0; ?></h3>
                                        <small>Total confirmadas</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-check-circle fa-2x opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Reservas Activas</h6>
                                        <h3 class="mb-0"><?php echo $total_reservas; ?></h3>
                                        <small>Próximas clases</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar-check fa-2x opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-info">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Rendimiento</h6>
                                        <h3 class="mb-0"><?php echo round($estadisticas_asistencia['porcentaje_asistencia'] ?? 0, 1); ?>%</h3>
                                        <small>Asistencia total</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-chart-line fa-2x opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-warning">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Clases Hoy</h6>
                                        <h3 class="mb-0"><?php echo count($clases_hoy); ?></h3>
                                        <small>Disponibles</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-dumbbell fa-2x opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección de Reservas Activas y Asistencias Recientes -->
                <div class="row">
                    <!-- Reservas Activas -->
                    <div class="col-md-6 mb-4">
                        <div class="card quick-action-card">
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><i class="fas fa-calendar-alt me-2"></i>Mis Reservas Activas</h5>
                                <span class="badge bg-light text-primary"><?php echo $total_reservas; ?></span>
                            </div>
                            <div class="card-body">
                                <?php if ($total_reservas > 0): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($reservas_array as $reserva_activa): 
                                            $clase_reserva = $clase->obtenerPorId($reserva_activa['id_clase']);
                                        ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($clase_reserva['nombre']); ?></h6>
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i><?php echo date('H:i', strtotime($clase_reserva['hora'])); ?> |
                                                        <i class="fas fa-map-marker-alt me-1 ms-2"></i><?php echo $clase_reserva['ubicacion']; ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-success rounded-pill">Confirmada</span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="mt-3 text-center">
                                        <a href="reservas.php" class="btn btn-outline-primary btn-sm">Ver todas las reservas</a>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No tienes reservas activas</p>
                                        <a href="clases.php" class="btn btn-primary">Reservar mi primera clase</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Asistencias Recientes -->
                    <div class="col-md-6 mb-4">
                        <div class="card quick-action-card">
                            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><i class="fas fa-history me-2"></i>Asistencias Recientes</h5>
                                <span class="badge bg-light text-success"><?php echo $asistencias_recientes ? $asistencias_recientes->rowCount() : 0; ?></span>
                            </div>
                            <div class="card-body">
                                <?php if ($asistencias_recientes && $asistencias_recientes->rowCount() > 0): ?>
                                    <div class="list-group list-group-flush">
                                        <?php while ($asistencia_reciente = $asistencias_recientes->fetch(PDO::FETCH_ASSOC)): 
                                            $clase_asistencia = $clase->obtenerPorId($asistencia_reciente['id_clase']);
                                        ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($clase_asistencia['nombre']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo date('d/m/Y', strtotime($asistencia_reciente['fecha'])); ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-<?php echo $asistencia_reciente['asistio'] ? 'success' : 'danger'; ?> rounded-pill">
                                                    <i class="fas fa-<?php echo $asistencia_reciente['asistio'] ? 'check' : 'times'; ?> me-1"></i>
                                                    <?php echo $asistencia_reciente['asistio'] ? 'Asistió' : 'Falta'; ?>
                                                </span>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                    <div class="mt-3 text-center">
                                        <a href="asistencia.php" class="btn btn-outline-success btn-sm">Ver historial completo</a>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No hay asistencias registradas</p>
                                        <small class="text-muted">Tu historial de asistencias aparecerá aquí</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Clases de Hoy -->
                <div class="row">
                    <div class="col-12">
                        <div class="card quick-action-card">
                            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><i class="fas fa-dumbbell me-2"></i>Clases de Hoy (<?php echo $dia_semana_hoy; ?>)</h5>
                                <span class="badge bg-light text-info"><?php echo count($clases_hoy); ?></span>
                            </div>
                            <div class="card-body">
                                <?php if (count($clases_hoy) > 0): ?>
                                    <div class="row">
                                        <?php foreach ($clases_hoy as $clase_hoy): 
                                            $instructor = $usuario->obtenerPorId($clase_hoy['id_instructor']);
                                            // Verificar si ya está reservada
                                            $ya_reservada = false;
                                            foreach ($reservas_array as $reserva_activa) {
                                                if ($reserva_activa['id_clase'] == $clase_hoy['id_clase']) {
                                                    $ya_reservada = true;
                                                    break;
                                                }
                                            }
                                        ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="card border">
                                                    <div class="card-body">
                                                        <h6 class="card-title"><?php echo htmlspecialchars($clase_hoy['nombre']); ?></h6>
                                                        <p class="card-text mb-2">
                                                            <small class="text-muted">
                                                                <i class="fas fa-clock me-1"></i><?php echo date('H:i', strtotime($clase_hoy['hora'])); ?> |
                                                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($instructor['nombre'] ?? 'Instructor'); ?>
                                                            </small>
                                                        </p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="badge bg-secondary class-badge">
                                                                <i class="fas fa-users me-1"></i><?php echo $clase_hoy['cupo_maximo']; ?> cupos
                                                            </span>
                                                            <?php if ($ya_reservada): ?>
                                                                <span class="badge bg-success">Ya reservada</span>
                                                            <?php else: ?>
                                                                <a href="clases.php?reservar=<?php echo $clase_hoy['id_clase']; ?>" class="btn btn-primary btn-sm">Reservar</a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="text-center mt-3">
                                        <a href="clases.php" class="btn btn-outline-info">Ver horario completo</a>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-dumbbell fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No hay clases programadas para hoy</p>
                                        <a href="clases.php" class="btn btn-info">Ver horario de la semana</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animación simple para las tarjetas al cargar
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>