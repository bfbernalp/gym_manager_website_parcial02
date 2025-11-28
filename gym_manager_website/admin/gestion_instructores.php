<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Usuario.php';
require_once '../models/Clase.php';

requireAuth(['admin']);

$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);
$clase = new Clase($db);

$mensaje = '';

// Procesar cambio de estado
if (isset($_GET['cambiar_estado'])) {
    $id_instructor = $_GET['cambiar_estado'];
    $instructor = $usuario->obtenerPorId($id_instructor);
    
    if ($instructor) {
        $nuevo_estado = $instructor['activo'] ? 0 : 1;
        $query = "UPDATE Usuario SET activo = ? WHERE id_usuario = ?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$nuevo_estado, $id_instructor])) {
            $estado_text = $nuevo_estado ? 'activado' : 'desactivado';
            $mensaje = "<div class='alert alert-success alert-dismissible fade show'>
                        <i class='fas fa-check-circle me-2'></i>Instructor $estado_text exitosamente
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                        </div>";
        }
    }
}

// Obtener instructores
$instructores = $usuario->obtenerPorTipo('instructor');

$page_title = "Gestión de Instructores";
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
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4" style="background: #f8f9fa; min-height: 100vh;">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-chalkboard-teacher me-2"></i>Gestión de Instructores
                    </h1>
                </div>

                <?php echo $mensaje; ?>

                <div class="row">
                    <!-- Estadísticas -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-bar me-2"></i>Resumen
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $total_instructores = $instructores->rowCount();
                                $activos = 0;
                                $inactivos = 0;
                                
                                // Contar instructores activos e inactivos
                                $instructores_stats = $usuario->obtenerPorTipo('instructor');
                                while ($inst = $instructores_stats->fetch(PDO::FETCH_ASSOC)) {
                                    if ($inst['activo']) {
                                        $activos++;
                                    } else {
                                        $inactivos++;
                                    }
                                }
                                ?>
                                <div class="mb-3">
                                    <small class="text-muted">Total Instructores:</small>
                                    <div class="fw-bold fs-4"><?php echo $total_instructores; ?></div>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">Activos:</small>
                                    <div class="fw-bold text-success"><?php echo $activos; ?></div>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">Inactivos:</small>
                                    <div class="fw-bold text-danger"><?php echo $inactivos; ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Información -->
                        <div class="card mt-4">
                            <div class="card-header bg-white">
                                <h6 class="card-title mb-0">
                                    <i class="fas fa-info-circle me-2"></i>Información
                                </h6>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted mb-2">
                                    <i class="fas fa-lightbulb me-2"></i>
                                    Los instructores se registran a través del formulario público.
                                </p>
                                <p class="small text-muted mb-2">
                                    <i class="fas fa-ban me-2"></i>
                                    Al desactivar un instructor, no podrá acceder al sistema.
                                </p>
                                <p class="small text-muted">
                                    <i class="fas fa-calendar me-2"></i>
                                    Puedes asignar clases desde la gestión de clases.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Lista de Instructores -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-list me-2"></i>Lista de Instructores
                                </h5>
                                <span class="badge bg-primary">
                                    <?php echo $total_instructores; ?> instructores
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Documento</th>
                                                <th>Nombre</th>
                                                <th>Email</th>
                                                <th>Teléfono</th>
                                                <th>Clases Asignadas</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Re-ejecutar consulta para mostrar instructores
                                            $instructores = $usuario->obtenerPorTipo('instructor');
                                            while ($instructor = $instructores->fetch(PDO::FETCH_ASSOC)) {
                                                // Contar clases asignadas a este instructor
                                                $query_clases = "SELECT COUNT(*) as total FROM Clase WHERE id_instructor = ?";
                                                $stmt_clases = $db->prepare($query_clases);
                                                $stmt_clases->execute([$instructor['id_usuario']]);
                                                $clases_asignadas = $stmt_clases->fetch(PDO::FETCH_ASSOC)['total'];
                                                
                                                echo "<tr>";
                                                echo "<td><code>{$instructor['id_usuario']}</code></td>";
                                                echo "<td>
                                                        <strong>{$instructor['nombre']}</strong>
                                                        <br><small class='text-muted'>Registro: " . 
                                                        date('d/m/Y', strtotime($instructor['fecha_registro'])) . "</small>
                                                      </td>";
                                                echo "<td>{$instructor['email']}</td>";
                                                echo "<td>{$instructor['telefono']}</td>";
                                                echo "<td>
                                                        <span class='badge bg-info'>$clases_asignadas clases</span>
                                                      </td>";
                                                echo "<td>";
                                                if ($instructor['activo']) {
                                                    echo "<span class='badge bg-success'>Activo</span>";
                                                } else {
                                                    echo "<span class='badge bg-danger'>Inactivo</span>";
                                                }
                                                echo "</td>";
                                                echo "<td>
                                                        <div class='btn-group btn-group-sm'>
                                                            <a href='gestion_clases.php' class='btn btn-primary' title='Asignar Clases'>
                                                                <i class='fas fa-dumbbell'></i>
                                                            </a>
                                                            <a href='gestion_instructores.php?cambiar_estado={$instructor['id_usuario']}' 
                                                               class='btn " . ($instructor['activo'] ? 'btn-warning' : 'btn-success') . "' 
                                                               title='" . ($instructor['activo'] ? 'Desactivar' : 'Activar') . "'>
                                                                <i class='fas " . ($instructor['activo'] ? 'fa-ban' : 'fa-check') . "'></i>
                                                            </a>
                                                            <button class='btn btn-info' title='Ver Horario'>
                                                                <i class='fas fa-calendar'></i>
                                                            </button>
                                                        </div>
                                                      </td>";
                                                echo "</tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Horario Semanal -->
                        <div class="card mt-4">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-calendar me-2"></i>Horario Semanal de Instructores
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Instructor</th>
                                                <th>Lunes</th>
                                                <th>Martes</th>
                                                <th>Miércoles</th>
                                                <th>Jueves</th>
                                                <th>Viernes</th>
                                                <th>Sábado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Obtener instructores activos
                                            $instructores_activos = $usuario->obtenerPorTipo('instructor');
                                            $count = 0;
                                            
                                            while ($instructor = $instructores_activos->fetch(PDO::FETCH_ASSOC) && $count < 3) {
                                                if (!$instructor['activo']) continue;
                                                
                                                echo "<tr>";
                                                echo "<td><strong>{$instructor['nombre']}</strong></td>";
                                                
                                                // Para cada día de la semana, mostrar las clases
                                                $dias_semana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                                                foreach ($dias_semana as $dia) {
                                                    $query_clase_dia = "SELECT nombre, hora FROM Clase 
                                                                       WHERE id_instructor = ? AND dia_semana = ? 
                                                                       ORDER BY hora";
                                                    $stmt_clase_dia = $db->prepare($query_clase_dia);
                                                    $stmt_clase_dia->execute([$instructor['id_usuario'], $dia]);
                                                    
                                                    echo "<td>";
                                                    while ($clase_dia = $stmt_clase_dia->fetch(PDO::FETCH_ASSOC)) {
                                                        echo "<small class='d-block'>
                                                                <strong>{$clase_dia['nombre']}</strong>
                                                                <br>{$clase_dia['hora']}
                                                              </small>";
                                                    }
                                                    if ($stmt_clase_dia->rowCount() == 0) {
                                                        echo "<small class='text-muted'>Sin clases</small>";
                                                    }
                                                    echo "</td>";
                                                }
                                                
                                                echo "</tr>";
                                                $count++;
                                            }
                                            ?>
                                        </tbody>
                                    </table>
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