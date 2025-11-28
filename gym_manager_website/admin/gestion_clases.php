<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Clase.php';
require_once '../models/Usuario.php';
require_once '../config/generador_ids.php';

requireAuth(['admin']);

$database = new Database();
$db = $database->getConnection();
$clase = new Clase($db);
$usuario = new Usuario($db);
$generador = new GeneradorIDs($db);

$mensaje = '';
$clase_editar = null;

// Procesar creación
if ($_POST && isset($_POST['crear'])) {
    $clase->id_clase = $generador->generarIDClase();
    $clase->nombre = $_POST['nombre'];
    $clase->hora = $_POST['hora'];
    $clase->dia_semana = $_POST['dia_semana'];
    $clase->cupo_maximo = $_POST['cupo_maximo'];
    $clase->ubicacion = $_POST['ubicacion'];
    $clase->id_instructor = $_POST['id_instructor'];
    
    if ($clase->crear()) {
        $mensaje = "<div class='alert alert-success alert-dismissible fade show'>
                    <i class='fas fa-check-circle me-2'></i>Clase creada exitosamente
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $mensaje = "<div class='alert alert-danger alert-dismissible fade show'>
                    <i class='fas fa-exclamation-triangle me-2'></i>Error al crear la clase
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
}

// Procesar actualización
if ($_POST && isset($_POST['actualizar'])) {
    $clase->id_clase = $_POST['id_clase'];
    $clase->nombre = $_POST['nombre'];
    $clase->hora = $_POST['hora'];
    $clase->dia_semana = $_POST['dia_semana'];
    $clase->cupo_maximo = $_POST['cupo_maximo'];
    $clase->ubicacion = $_POST['ubicacion'];
    $clase->id_instructor = $_POST['id_instructor'];
    
    if ($clase->actualizar()) {
        $mensaje = "<div class='alert alert-success alert-dismissible fade show'>
                    <i class='fas fa-check-circle me-2'></i>Clase actualizada exitosamente
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $mensaje = "<div class='alert alert-danger alert-dismissible fade show'>
                    <i class='fas fa-exclamation-triangle me-2'></i>Error al actualizar la clase
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
}

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id_eliminar = $_GET['eliminar'];
    if ($clase->eliminar($id_eliminar)) {
        $mensaje = "<div class='alert alert-success alert-dismissible fade show'>
                    <i class='fas fa-check-circle me-2'></i>Clase eliminada exitosamente
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    } else {
        $mensaje = "<div class='alert alert-danger alert-dismissible fade show'>
                    <i class='fas fa-exclamation-triangle me-2'></i>Error al eliminar la clase
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    </div>";
    }
}

// Cargar datos para edición
if (isset($_GET['editar'])) {
    $clase_editar = $clase->obtenerPorId($_GET['editar']);
}

// Obtener instructores
$instructores = $usuario->obtenerPorTipo('instructor');

$page_title = "Gestión de Clases";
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
                        <i class="fas fa-dumbbell me-2"></i>Gestión de Clases
                    </h1>
                </div>

                <?php echo $mensaje; ?>

                <div class="row">
                    <!-- Formulario -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-<?php echo $clase_editar ? 'edit' : 'plus'; ?> me-2"></i>
                                    <?php echo $clase_editar ? 'Editar Clase' : 'Nueva Clase'; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <?php if ($clase_editar): ?>
                                        <input type="hidden" name="actualizar" value="1">
                                        <input type="hidden" name="id_clase" value="<?php echo $clase_editar['id_clase']; ?>">
                                    <?php else: ?>
                                        <input type="hidden" name="crear" value="1">
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nombre de la Clase *</label>
                                        <input type="text" class="form-control" name="nombre" 
                                               value="<?php echo $clase_editar['nombre'] ?? ''; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Día de la Semana *</label>
                                        <select class="form-select" name="dia_semana" required>
                                            <option value="">Seleccionar...</option>
                                            <?php
                                            $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
                                            foreach ($dias as $dia) {
                                                $selected = ($clase_editar['dia_semana'] ?? '') == $dia ? 'selected' : '';
                                                echo "<option value='$dia' $selected>$dia</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Hora *</label>
                                        <input type="time" class="form-control" name="hora" 
                                               value="<?php echo $clase_editar['hora'] ?? ''; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Cupo Máximo *</label>
                                        <input type="number" class="form-control" name="cupo_maximo" 
                                               value="<?php echo $clase_editar['cupo_maximo'] ?? ''; ?>" min="1" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Ubicación</label>
                                        <input type="text" class="form-control" name="ubicacion" 
                                               value="<?php echo $clase_editar['ubicacion'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Instructor *</label>
                                        <select class="form-select" name="id_instructor" required>
                                            <option value="">Seleccionar instructor...</option>
                                            <?php 
                                            while ($instructor = $instructores->fetch(PDO::FETCH_ASSOC)) {
                                                $selected = ($clase_editar['id_instructor'] ?? '') == $instructor['id_usuario'] ? 'selected' : '';
                                                echo "<option value='{$instructor['id_usuario']}' $selected>
                                                        {$instructor['nombre']}
                                                      </option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>
                                            <?php echo $clase_editar ? 'Actualizar Clase' : 'Crear Clase'; ?>
                                        </button>
                                        <?php if ($clase_editar): ?>
                                            <a href="gestion_clases.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-2"></i>Cancelar
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Lista de Clases -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-list me-2"></i>Lista de Clases
                                </h5>
                                <span class="badge bg-primary">
                                    <?php echo $clase->leer()->rowCount(); ?> clases
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Día</th>
                                                <th>Hora</th>
                                                <th>Instructor</th>
                                                <th>Cupo</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stmt = $clase->leer();
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                echo "<tr>";
                                                echo "<td><code>{$row['id_clase']}</code></td>";
                                                echo "<td>
                                                        <strong>{$row['nombre']}</strong>
                                                        <br><small class='text-muted'>{$row['ubicacion']}</small>
                                                      </td>";
                                                echo "<td><span class='badge bg-info'>{$row['dia_semana']}</span></td>";
                                                echo "<td>{$row['hora']}</td>";
                                                echo "<td>{$row['instructor_nombre']}</td>";
                                                echo "<td><span class='badge bg-primary'>{$row['cupo_maximo']}</span></td>";
                                                echo "<td>
                                                        <div class='btn-group btn-group-sm'>
                                                            <a href='gestion_clases.php?editar={$row['id_clase']}' class='btn btn-warning' title='Editar'>
                                                                <i class='fas fa-edit'></i>
                                                            </a>
                                                            <a href='gestion_clases.php?eliminar={$row['id_clase']}' class='btn btn-danger' 
                                                               onclick='return confirm(\"¿Estás seguro de eliminar esta clase?\")' title='Eliminar'>
                                                                <i class='fas fa-trash'></i>
                                                            </a>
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
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>