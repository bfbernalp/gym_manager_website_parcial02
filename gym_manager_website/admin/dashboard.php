<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Usuario.php';
require_once '../models/Clase.php';
require_once '../models/Membresia.php';

requireAuth(['admin']);

$database = new Database();
$db = $database->getConnection();

$usuario = new Usuario($db);
$clase = new Clase($db);
$membresia = new Membresia($db);

// Estadísticas
$total_miembros = $usuario->contarPorTipo('miembro');
$total_instructores = $usuario->contarPorTipo('instructor');
$total_clases = $clase->leer()->rowCount();
$membresias_activas = $membresia->contarMembresiasActivas();

$page_title = "Dashboard Administrador";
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
        .stat-card {
            border-radius: 10px;
            transition: transform 0.3s;
            border: none;
            color: white;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="me-3 text-muted">Bienvenido, <?php echo $_SESSION['nombre']; ?></span>
                    </div>
                </div>

                <!-- Estadísticas -->
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card bg-primary stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Miembros</h5>
                                        <h2 class="mb-0"><?php echo $total_miembros; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-users fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card bg-success stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Instructores</h5>
                                        <h2 class="mb-0"><?php echo $total_instructores; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-chalkboard-teacher fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card bg-info stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Clases Activas</h5>
                                        <h2 class="mb-0"><?php echo $total_clases; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-dumbbell fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card bg-warning stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Membresías Activas</h5>
                                        <h2 class="mb-0"><?php echo $membresias_activas; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-id-card fa-2x opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Clases Recientes y Miembros Recientes -->
                <div class="row">
                    <!-- Clases Recientes -->
                    <div class="col-md-8 mb-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-calendar me-2"></i>Clases Programadas
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Clase</th>
                                                <th>Día</th>
                                                <th>Hora</th>
                                                <th>Instructor</th>
                                                <th>Cupo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stmt = $clase->leer();
                                            $count = 0;
                                            if ($stmt) {
                                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                    if ($count >= 5) break; // Mostrar solo 5 clases
                                                    
                                                    // Verificar que $row tenga datos y no sea false
                                                    if ($row && is_array($row) && !empty($row['nombre'])) {
                                                        echo "<tr>";
                                                        echo "<td>
                                                                <strong>" . htmlspecialchars($row['nombre']) . "</strong>
                                                                <br><small class='text-muted'>" . htmlspecialchars($row['ubicacion']) . "</small>
                                                            </td>";
                                                        echo "<td>" . htmlspecialchars($row['dia_semana']) . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['hora']) . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['instructor_nombre'] ?? 'Sin instructor') . "</td>";
                                                        echo "<td><span class='badge bg-primary'>" . htmlspecialchars($row['cupo_maximo']) . "</span></td>";
                                                        echo "</tr>";
                                                        $count++;
                                                    }
                                                }
                                                
                                                // Si no hay clases
                                                if ($count == 0) {
                                                    echo "<tr><td colspan='5' class='text-center text-muted'>No hay clases programadas</td></tr>";
                                                }
                                            } else {
                                                echo "<tr><td colspan='5' class='text-center text-muted'>Error al cargar las clases</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="gestion_clases.php" class="btn btn-sm btn-outline-primary">
                                        Ver todas las clases
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Miembros Recientes -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-user-plus me-2"></i>Miembros Recientes
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $miembros = $usuario->obtenerRecientes(5);
                                while ($miembro = $miembros->fetch(PDO::FETCH_ASSOC)) {
                                    if ($miembro && is_array($miembro) && $miembro['tipo_usuario'] == 'miembro') {
                                        echo "<div class='d-flex align-items-center mb-3 pb-3 border-bottom'>";
                                        echo "<div class='flex-shrink-0'>";
                                        echo "<div class='bg-primary rounded-circle d-flex align-items-center justify-content-center' style='width: 40px; height: 40px;'>";
                                        echo "<i class='fas fa-user text-white'></i>";
                                        echo "</div></div>";
                                        echo "<div class='flex-grow-1 ms-3'>";
                                        echo "<h6 class='mb-0'>{$miembro['nombre']}</h6>";
                                        echo "<small class='text-muted'>{$miembro['email']}</small>";
                                        echo "</div></div>";
                                    }
                                }
                                ?>
                                <div class="text-center mt-3">
                                    <a href="gestion_miembros.php" class="btn btn-sm btn-outline-primary">
                                        Ver todos los miembros
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Acciones Rápidas -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-bolt me-2"></i>Acciones Rápidas
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-3 mb-3">
                                        <a href="gestion_clases.php" class="btn btn-outline-primary btn-lg w-100 py-3">
                                            <i class="fas fa-plus fa-2x mb-2"></i><br>
                                            Nueva Clase
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="gestion_miembros.php" class="btn btn-outline-success btn-lg w-100 py-3">
                                            <i class="fas fa-user-plus fa-2x mb-2"></i><br>
                                            Nuevo Miembro
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="gestion_instructores.php" class="btn btn-outline-info btn-lg w-100 py-3">
                                            <i class="fas fa-chalkboard-teacher fa-2x mb-2"></i><br>
                                            Gestión Instructores
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="reportes.php" class="btn btn-outline-warning btn-lg w-100 py-3">
                                            <i class="fas fa-chart-bar fa-2x mb-2"></i><br>
                                            Ver Reportes
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>