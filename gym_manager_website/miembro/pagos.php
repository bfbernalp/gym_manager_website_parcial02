<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Membresia.php';

requireAuth(['miembro']);

$database = new Database();
$db = $database->getConnection();
$membresia = new Membresia($db);

// Obtener membresía actual
$membresia_actual = $membresia->obtenerPorMiembro($_SESSION['id_usuario']);

$page_title = "Mis Pagos";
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
        <h1><i class="fas fa-credit-card me-2"></i>Mis Pagos</h1>
        <p class="text-muted">Gestión de pagos y membresías</p>

        <!-- Información de Membresía Actual -->
        <?php if ($membresia_actual): ?>
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0"><i class="fas fa-id-card me-2"></i>Membresía Actual</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Tipo:</strong> <span class="badge bg-success"><?php echo $membresia_actual['tipo']; ?></span></p>
                        <p><strong>Fecha Inicio:</strong> <?php echo date('d/m/Y', strtotime($membresia_actual['fecha_inicio'])); ?></p>
                        <p><strong>Fecha Vencimiento:</strong> <?php echo date('d/m/Y', strtotime($membresia_actual['fecha_vencimiento'])); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Estado:</strong> 
                            <span class="badge bg-<?php echo $membresia_actual['estado'] == 'Activa' ? 'success' : 'danger'; ?>">
                                <?php echo $membresia_actual['estado']; ?>
                            </span>
                        </p>
                        <p><strong>Días Restantes:</strong> 
                            <?php 
                            $hoy = new DateTime();
                            $vencimiento = new DateTime($membresia_actual['fecha_vencimiento']);
                            $dias_restantes = $vencimiento->diff($hoy)->days;
                            echo $dias_restantes . ' días';
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info">
            <h5><i class="fas fa-info-circle me-2"></i>Información de Pagos</h5>
            <p class="mb-0">El sistema de pagos está en desarrollo. Por favor, acércate a recepción para realizar tus pagos.</p>
        </div>

        <?php else: ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            No tienes una membresía activa. <a href="#" class="alert-link">Contratar membresía</a>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>