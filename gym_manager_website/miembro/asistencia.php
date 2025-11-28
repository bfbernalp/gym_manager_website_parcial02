<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Asistencia.php';
require_once '../models/Clase.php';
require_once '../models/Usuario.php';

requireAuth(['miembro']);

$database = new Database();
$db = $database->getConnection();
$asistencia = new Asistencia($db);
$clase = new Clase($db);
$usuario = new Usuario($db);

// Obtener estadísticas de asistencia
$estadisticas = $asistencia->obtenerEstadisticas($_SESSION['id_usuario']);

// Obtener historial completo de asistencias
$historial_asistencia = $asistencia->obtenerPorUsuario($_SESSION['id_usuario']);

// Convertir a array
$historial_array = [];
if ($historial_asistencia) {
    while ($asistencia_row = $historial_asistencia->fetch(PDO::FETCH_ASSOC)) {
        $historial_array[] = $asistencia_row;
    }
}

$page_title = "Mi Asistencia";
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
        <h1><i class="fas fa-chart-bar me-2"></i>Mi Asistencia</h1>
        <p class="text-muted">Historial completo de tu asistencia a clases</p>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h3><?php echo $estadisticas['asistencias'] ?? 0; ?></h3>
                        <p class="mb-0">Asistencias</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h3><?php echo $estadisticas['faltas'] ?? 0; ?></h3>
                        <p class="mb-0">Faltas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h3><?php echo $estadisticas['total_clases'] ?? 0; ?></h3>
                        <p class="mb-0">Total Clases</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-warning text-white">
                    <div class="card-body text-center">
                        <h3><?php echo round($estadisticas['porcentaje_asistencia'] ?? 0, 1); ?>%</h3>
                        <p class="mb-0">Rendimiento</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historial -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-history me-2"></i>Historial de Asistencia</h5>
            </div>
            <div class="card-body">
                <?php if (count($historial_array) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Clase</th>
                                    <th>Instructor</th>
                                    <th>Horario</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historial_array as $asistencia_row): 
                                    $clase_info = $clase->obtenerPorId($asistencia_row['id_clase']);
                                    $instructor_info = $usuario->obtenerPorId($clase_info['id_instructor']);
                                ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($asistencia_row['fecha'])); ?></td>
                                        <td><?php echo htmlspecialchars($clase_info['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($instructor_info['nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo date('H:i', strtotime($clase_info['hora'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $asistencia_row['asistio'] ? 'success' : 'danger'; ?>">
                                                <i class="fas fa-<?php echo $asistencia_row['asistio'] ? 'check' : 'times'; ?> me-1"></i>
                                                <?php echo $asistencia_row['asistio'] ? 'Asistió' : 'Falta'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                        <h4>No hay registro de asistencias</h4>
                        <p class="text-muted">Tu historial de asistencias aparecerá aquí después de tomar clases</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>