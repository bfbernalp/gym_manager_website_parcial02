<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Reserva.php';
require_once '../models/Clase.php';
require_once '../models/Usuario.php';

requireAuth(['miembro']);

$database = new Database();
$db = $database->getConnection();
$reserva = new Reserva($db);
$clase = new Clase($db);
$usuario = new Usuario($db);

// Obtener todas las reservas del usuario
$reservas_usuario = $reserva->obtenerPorUsuario($_SESSION['id_usuario']);

// Convertir a array para poder reutilizar
$reservas_array = [];
if ($reservas_usuario) {
    while ($reserva_row = $reservas_usuario->fetch(PDO::FETCH_ASSOC)) {
        $reservas_array[] = $reserva_row;
    }
}

// Cancelar reserva si se solicita
if (isset($_GET['cancelar'])) {
    $id_reserva = $_GET['cancelar'];
    if ($reserva->cancelar($id_reserva, $_SESSION['id_usuario'])) {
        $_SESSION['mensaje_exito'] = "Reserva cancelada exitosamente";
        header("Location: reservas.php");
        exit();
    } else {
        $error = "Error al cancelar la reserva";
    }
}

$page_title = "Mis Reservas";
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
    <!-- Header simplificado -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-dumbbell me-2"></i>Gym Manager
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
                <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i>Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-calendar-check me-2"></i>Mis Reservas</h1>
            <a href="clases.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Nueva Reserva
            </a>
        </div>

        <?php if (isset($_SESSION['mensaje_exito'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $_SESSION['mensaje_exito']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['mensaje_exito']); ?>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <?php if (count($reservas_array) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Clase</th>
                                    <th>Día</th>
                                    <th>Horario</th>
                                    <th>Instructor</th>
                                    <th>Ubicación</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservas_array as $reserva_row): 
                                    $clase_info = $clase->obtenerPorId($reserva_row['id_clase']);
                                    $instructor_info = $usuario->obtenerPorId($clase_info['id_instructor']);
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($clase_info['nombre']); ?></td>
                                        <td><?php echo $clase_info['dia_semana']; ?></td>
                                        <td><?php echo date('H:i', strtotime($clase_info['hora'])); ?></td>
                                        <td><?php echo htmlspecialchars($instructor_info['nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo $clase_info['ubicacion']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $reserva_row['estado'] == 'Confirmada' ? 'success' : 'warning'; ?>">
                                                <?php echo $reserva_row['estado']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($reserva_row['estado'] == 'Confirmada'): ?>
                                                <a href="reservas.php?cancelar=<?php echo $reserva_row['id_reserva']; ?>" 
                                                   class="btn btn-outline-danger btn-sm"
                                                   onclick="return confirm('¿Estás seguro de cancelar esta reserva?')">
                                                    <i class="fas fa-times me-1"></i>Cancelar
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                        <h4>No tienes reservas activas</h4>
                        <p class="text-muted">Reserva tu primera clase para comenzar</p>
                        <a href="clases.php" class="btn btn-primary">Ver Clases Disponibles</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>