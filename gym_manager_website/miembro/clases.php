<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Clase.php';
require_once '../models/Reserva.php';
require_once '../config/generador_ids.php';

// Solo miembros pueden acceder a esta página
requireAuth(['miembro']);

$database = new Database();
$db = $database->getConnection();
$clase = new Clase($db);
$reserva = new Reserva($db);
$generador = new GeneradorIDs($db);

$mensaje = '';

// Procesar reserva de clase
if (isset($_GET['reservar'])) {
    $id_clase = $_GET['reservar'];
    
    // Verificar si ya tiene reserva para esta clase
    if ($reserva->verificarReserva($_SESSION['id_usuario'], $id_clase)) {
        $mensaje = "<div class='alert alert-warning alert-dismissible fade show'>
                    <i class='fas fa-exclamation-triangle me-2'></i>Ya tienes una reserva para esta clase
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        // Verificar cupos disponibles
        $cupos_disponibles = $clase->cuposDisponibles($id_clase);
        
        if ($cupos_disponibles > 0) {
            // Crear reserva
            $id_reserva = $generador->generarIDReserva();
            $fecha_reserva = date('Y-m-d H:i:s');
            
            if ($reserva->crear($id_reserva, $_SESSION['id_usuario'], $id_clase, $fecha_reserva)) {
                $mensaje = "<div class='alert alert-success alert-dismissible fade show'>
                            <i class='fas fa-check-circle me-2'></i>Clase reservada exitosamente
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                            </div>";
            } else {
                $mensaje = "<div class='alert alert-danger alert-dismissible fade show'>
                            <i class='fas fa-exclamation-triangle me-2'></i>Error al reservar la clase
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                            </div>";
            }
        } else {
            $mensaje = "<div class='alert alert-danger alert-dismissible fade show'>
                        <i class='fas fa-times-circle me-2'></i>No hay cupos disponibles para esta clase
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                        </div>";
        }
    }
}

// Procesar cancelación de reserva
if (isset($_GET['cancelar'])) {
    $id_reserva = $_GET['cancelar'];
    
    if ($reserva->cancelar($id_reserva)) {
        $mensaje = "<div class='alert alert-success alert-dismissible fade show'>
                    <i class='fas fa-check-circle me-2'></i>Reserva cancelada exitosamente
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $mensaje = "<div class='alert alert-danger alert-dismissible fade show'>
                    <i class='fas fa-exclamation-triangle me-2'></i>Error al cancelar la reserva
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
}

// Obtener todas las clases
$clases = $clase->leer();

// Obtener reservas activas del usuario
$reservas_activas = $reserva->obtenerPorUsuario($_SESSION['id_usuario']);

$page_title = "Clases Disponibles";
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
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .card {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            border: none;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .badge {
            border-radius: 20px;
            padding: 0.5em 0.8em;
        }
    </style>
</head>
<body>
    <!-- Header Mejorado -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold"><i class="fas fa-dumbbell me-2"></i>Clases Disponibles</h1>
                    <p class="lead mb-0">Reserva tus clases y gestiona tu entrenamiento</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="btn-group">
                        <a href="dashboard.php" class="btn btn-light me-2">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a href="reservas.php" class="btn btn-outline-light">
                            <i class="fas fa-calendar-check me-2"></i>Mis Reservas
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php echo $mensaje; ?>

        <!-- Mis Reservas Activas -->
        <?php if ($reservas_activas && $reservas_activas->rowCount() > 0): ?>
        <div class="card mb-4 border-success">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bookmark me-2"></i>Mis Reservas Activas
                    </h5>
                    <span class="badge bg-light text-success"><?php echo $reservas_activas->rowCount(); ?> reservas</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php while ($reserva_row = $reservas_activas->fetch(PDO::FETCH_ASSOC)): ?>
                    <div class="col-md-6 mb-3">
                        <div class="card border-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="card-title text-success"><?php echo $reserva_row['clase_nombre']; ?></h6>
                                        <p class="mb-1 small">
                                            <i class="fas fa-calendar me-1 text-muted"></i><?php echo $reserva_row['dia_semana']; ?>
                                            | <i class="fas fa-clock me-1 text-muted"></i><?php echo $reserva_row['hora']; ?>
                                        </p>
                                        <p class="mb-1 small text-muted">
                                            <i class="fas fa-user me-1"></i><?php echo $reserva_row['instructor_nombre']; ?>
                                            | <i class="fas fa-map-marker-alt me-1"></i><?php echo $reserva_row['ubicacion']; ?>
                                        </p>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar-plus me-1"></i>Reservado: <?php echo date('d/m/Y H:i', strtotime($reserva_row['fecha_reserva'])); ?>
                                        </small>
                                    </div>
                                    <a href="clases.php?cancelar=<?php echo $reserva_row['id_reserva']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('¿Estás seguro de cancelar esta reserva?')">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Lista de Clases -->
        <div class="row">
            <?php 
            // Reiniciar el cursor de las clases
            $clases = $clase->leer();
            while ($clase_row = $clases->fetch(PDO::FETCH_ASSOC)): 
                $cupos_disponibles = $clase->cuposDisponibles($clase_row['id_clase']);
                $badge_class = $cupos_disponibles > 0 ? 'bg-success' : 'bg-danger';
                
                // Verificar si el usuario ya tiene reserva para esta clase
                $ya_reservada = $reserva->verificarReserva($_SESSION['id_usuario'], $clase_row['id_clase']);
            ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100 <?php echo $ya_reservada ? 'border-success' : ''; ?>">
                        <div class="card-header bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0 text-primary"><?php echo $clase_row['nombre']; ?></h5>
                                <div>
                                    <?php if ($ya_reservada): ?>
                                        <span class="badge bg-success me-1">Reservada</span>
                                    <?php endif; ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <i class="fas fa-users me-1"></i><?php echo $cupos_disponibles; ?> cupos
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-calendar text-primary me-2"></i>
                                <strong><?php echo $clase_row['dia_semana']; ?></strong>
                            </div>
                            <div class="mb-3">
                                <i class="fas fa-clock text-primary me-2"></i>
                                <?php echo date('H:i', strtotime($clase_row['hora'])); ?>
                            </div>
                            <div class="mb-3">
                                <i class="fas fa-user text-primary me-2"></i>
                                <?php echo $clase_row['instructor_nombre']; ?>
                            </div>
                            <div class="mb-3">
                                <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                <?php echo $clase_row['ubicacion']; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <?php if ($ya_reservada): ?>
                                <button class="btn btn-success w-100" disabled>
                                    <i class="fas fa-check me-2"></i>Ya Reservada
                                </button>
                            <?php elseif ($cupos_disponibles > 0): ?>
                                <a href="clases.php?reservar=<?php echo $clase_row['id_clase']; ?>" 
                                   class="btn btn-primary w-100"
                                   onclick="return confirm('¿Confirmas la reserva para <?php echo $clase_row['nombre']; ?>?')">
                                    <i class="fas fa-bookmark me-2"></i>Reservar Clase
                                </a>
                            <?php else: ?>
                                <button class="btn btn-secondary w-100" disabled>
                                    <i class="fas fa-times me-2"></i>Sin Cupos Disponibles
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>