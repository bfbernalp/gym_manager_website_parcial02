<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Usuario.php';
require_once '../models/Membresia.php';

requireAuth(['admin']);

$database = new Database();
$db = $database->getConnection();

$usuario = new Usuario($db);
$membresia = new Membresia($db);

// Procesar cambio de estado de membresía
if (isset($_GET['cambiar_estado'])) {
    $id = $_GET['id'];
    $estado = $_GET['estado'];
    
    if ($membresia->actualizarEstado($id, $estado)) {
        $_SESSION['success'] = "Estado actualizado correctamente";
    } else {
        $_SESSION['error'] = "Error al actualizar el estado";
    }
    
    header("Location: gestion_miembros.php");
    exit();
}

// Procesar renovación de membresía
if (isset($_POST['renovar_membresia'])) {
    $id_membresia = $_POST['id_membresia'];
    $tipo_membresia = $_POST['tipo_membresia'];
    $fecha_inicio = $_POST['fecha_inicio'];
    
    if ($membresia->renovar($id_membresia, $tipo_membresia, $fecha_inicio)) {
        $_SESSION['success'] = "Membresía renovada correctamente";
    } else {
        $_SESSION['error'] = "Error al renovar la membresía";
    }
    
    header("Location: gestion_miembros.php");
    exit();
}

// Procesar asignación de membresía
if ($_POST && isset($_POST['asignar_membresia'])) {
    $id_miembro = $_POST['id_miembro'];
    $tipo_membresia = $_POST['tipo_membresia'];
    $fecha_inicio = $_POST['fecha_inicio'];

    $resultado = $membresia->crear($id_miembro, $tipo_membresia, $fecha_inicio);
    
    if ($resultado === true) {
        $_SESSION['success'] = "Membresía asignada correctamente";
    } elseif ($resultado === "duplicado") {
        $_SESSION['error'] = "El miembro ya tiene una membresía activa. Renueva la existente.";
    } else {
        $_SESSION['error'] = "Error al asignar la membresía";
    }
    
    header("Location: gestion_miembros.php");
    exit();
}

// Estadísticas
$total_miembros = $usuario->contarPorTipo('miembro');
$membresias_activas = $membresia->contarMembresiasActivas();
$por_vencer = $membresia->obtenerPorVencer()->rowCount();

$page_title = "Gestión de Miembros";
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
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .stat-card {
            color: white;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .badge-Activa { background-color: #28a745; color: white; }
        .badge-Pendiente { background-color: #ffc107; color: #000; }
        .badge-Vencida { background-color: #dc3545; color: white; }
        .badge-Cancelada { background-color: #6c757d; color: white; }
        .badge-Inactiva { background-color: #6c757d; color: white; }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            margin: 1px;
        }
        .action-buttons .btn {
            margin: 1px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-users me-2"></i>Gestión de Miembros
                    </h1>
                </div>

                <!-- Alertas -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Formulario de Asignación de Membresía -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-id-card me-2"></i>Asignar Membresía
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">Miembro *</label>
                                        <select class="form-select" name="id_miembro" required>
                                            <option value="">Seleccionar miembro</option>
                                            <?php
                                            $miembros = $usuario->obtenerPorTipo('miembro');
                                            while ($miembro = $miembros->fetch(PDO::FETCH_ASSOC)) {
                                                // CORRECCIÓN: usar id_usuario en lugar de id
                                                $membresia_actual = $membresia->obtenerPorMiembro($miembro['id_usuario']);
                                                $estado = $membresia_actual ? $membresia_actual['estado'] : 'sin_membresia';
                                                $texto_estado = $estado == 'Activa' ? ' (Activa)' : ($estado != 'sin_membresia' ? ' (' . $estado . ')' : ' (Sin membresía)');
                                                echo "<option value='{$miembro['id_usuario']}'>{$miembro['nombre']} - {$miembro['email']}{$texto_estado}</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Tipo de Membresía *</label>
                                        <select class="form-select" name="tipo_membresia" required>
                                            <option value="">Seleccionar tipo</option>
                                            <option value="Mensual">Mensual</option>
                                            <option value="Trimestral">Trimestral</option>
                                            <option value="Anual">Anual</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Fecha de inicio *</label>
                                        <input type="date" class="form-control" name="fecha_inicio" value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>

                                    <button type="submit" name="asignar_membresia" class="btn btn-primary w-100">
                                        <i class="fas fa-save me-2"></i>Asignar Membresía
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Estadísticas -->
                        <div class="card mt-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-bar me-2"></i>Estadísticas
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6 mb-3">
                                        <div class="card bg-primary stat-card">
                                            <div class="card-body py-3">
                                                <h6 class="card-title">Total Miembros</h6>
                                                <h3 class="mb-0"><?php echo $total_miembros; ?></h3>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="card bg-success stat-card">
                                            <div class="card-body py-3">
                                                <h6 class="card-title">Membresías Activas</h6>
                                                <h3 class="mb-0"><?php echo $membresias_activas; ?></h3>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="card bg-warning stat-card">
                                            <div class="card-body py-3">
                                                <h6 class="card-title">Por Vencer (7 días)</h6>
                                                <h3 class="mb-0"><?php echo $por_vencer; ?></h3>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lista de Miembros -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-list me-2"></i>Lista de Miembros
                                </h5>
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
                                                <th>Membresía</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $miembros = $usuario->obtenerPorTipo('miembro');
                                            while ($miembro = $miembros->fetch(PDO::FETCH_ASSOC)) {
                                                // CORRECCIÓN: usar id_usuario en lugar de id
                                                $membresia_actual = $membresia->obtenerPorMiembro($miembro['id_usuario']);
                                                
                                                echo "<tr>";
                                                // CORRECCIÓN: usar id_usuario en lugar de documento
                                                echo "<td>{$miembro['id_usuario']}</td>";
                                                echo "<td>
                                                        <strong>{$miembro['nombre']}</strong>
                                                        <br><small class='text-muted'>Registro: " . date('d/m/Y', strtotime($miembro['fecha_registro'])) . "</small>
                                                      </td>";
                                                echo "<td>{$miembro['email']}</td>";
                                                echo "<td>{$miembro['telefono']}</td>";
                                                
                                                if ($membresia_actual) {
                                                    $fecha_vencimiento = date('d/m/Y', strtotime($membresia_actual['fecha_vencimiento']));
                                                    $fecha_inicio = date('d/m/Y', strtotime($membresia_actual['fecha_inicio']));
                                                    echo "<td>
                                                            <strong>{$membresia_actual['tipo']}</strong>
                                                            <br><small>Inicio: {$fecha_inicio}</small>
                                                            <br><small>Vence: {$fecha_vencimiento}</small>
                                                          </td>";
                                                    echo "<td><span class='badge badge-{$membresia_actual['estado']}'>{$membresia_actual['estado']}</span></td>";
                                                } else {
                                                    echo "<td><span class='text-muted'>Sin membresía</span></td>";
                                                    echo "<td><span class='badge badge-Inactiva'>Inactivo</span></td>";
                                                }
                                                
                                                echo "<td class='action-buttons'>";
                                                if ($membresia_actual) {
                                                    // Botones para cambiar estado
                                                    $estados = ['Activa', 'Pendiente', 'Vencida', 'Cancelada'];
                                                    foreach ($estados as $estado) {
                                                        $active = $membresia_actual['estado'] == $estado ? 'btn-primary' : 'btn-outline-primary';
                                                        echo "<a href='gestion_miembros.php?cambiar_estado&id={$membresia_actual['id_membresia']}&estado={$estado}' 
                                                               class='btn btn-sm {$active}' title='{$estado}'>
                                                               <i class='fas fa-circle'></i>
                                                              </a>";
                                                    }
                                                    // Botón para renovar
                                                    echo "<button type='button' class='btn btn-sm btn-warning' data-bs-toggle='modal' data-bs-target='#renovarModal{$membresia_actual['id_membresia']}' title='Renovar'>
                                                            <i class='fas fa-sync-alt'></i>
                                                          </button>";
                                                } else {
                                                    echo "<span class='text-muted'>Sin membresía</span>";
                                                }
                                                echo "</td>";
                                                echo "</tr>";

                                                // Modal para renovar membresía
                                                if ($membresia_actual) {
                                                    echo "
                                                    <div class='modal fade' id='renovarModal{$membresia_actual['id_membresia']}' tabindex='-1'>
                                                        <div class='modal-dialog'>
                                                            <div class='modal-content'>
                                                                <div class='modal-header'>
                                                                    <h5 class='modal-title'>Renovar Membresía</h5>
                                                                    <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                                                                </div>
                                                                <form method='POST'>
                                                                    <div class='modal-body'>
                                                                        <input type='hidden' name='id_membresia' value='{$membresia_actual['id_membresia']}'>
                                                                        <div class='mb-3'>
                                                                            <label class='form-label'>Tipo de Membresía *</label>
                                                                            <select class='form-select' name='tipo_membresia' required>
                                                                                <option value='Mensual'>Mensual</option>
                                                                                <option value='Trimestral'>Trimestral</option>
                                                                                <option value='Anual'>Anual</option>
                                                                            </select>
                                                                        </div>
                                                                        <div class='mb-3'>
                                                                            <label class='form-label'>Fecha de inicio *</label>
                                                                            <input type='date' class='form-control' name='fecha_inicio' value='".date('Y-m-d')."' required>
                                                                        </div>
                                                                    </div>
                                                                    <div class='modal-footer'>
                                                                        <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Cancelar</button>
                                                                        <button type='submit' name='renovar_membresia' class='btn btn-primary'>Renovar</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>";
                                                }
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Membresías Activas -->
                        <div class="card mt-4">
                            <div class="card-header bg-success text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-id-card me-2"></i>Membresías Activas
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Miembro</th>
                                                <th>Tipo</th>
                                                <th>Inicio</th>
                                                <th>Vencimiento</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $membresias = $membresia->obtenerMembresiasActivas();
                                            if ($membresias) {
                                                while ($mem = $membresias->fetch(PDO::FETCH_ASSOC)) {
                                                    echo "<tr>";
                                                    echo "<td>{$mem['nombre']}<br><small>{$mem['email']}</small></td>";
                                                    echo "<td>{$mem['tipo']}</td>";
                                                    echo "<td>" . date('d/m/Y', strtotime($mem['fecha_inicio'])) . "</td>";
                                                    echo "<td>" . date('d/m/Y', strtotime($mem['fecha_vencimiento'])) . "</td>";
                                                    echo "<td><span class='badge badge-{$mem['estado']}'>{$mem['estado']}</span></td>";
                                                    echo "</tr>";
                                                }
                                            } else {
                                                echo "<tr><td colspan='5' class='text-center text-muted'>No hay membresías activas</td></tr>";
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