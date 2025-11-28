<?php
require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../models/Usuario.php';
require_once '../models/Clase.php';
require_once '../models/Membresia.php';
require_once '../models/Reserva.php';

requireAuth(['admin']);

$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);
$clase = new Clase($db);
$membresia = new Membresia($db);
$reserva = new Reserva($db);

// Estadísticas para reportes
$total_miembros = $usuario->obtenerPorTipo('miembro')->rowCount();
$total_instructores = $usuario->obtenerPorTipo('instructor')->rowCount();
$total_clases = $clase->leer()->rowCount();
$membresias_activas = $membresia->contarMembresiasActivas();

// Clases más populares
$query_clases_populares = "SELECT c.nombre, c.dia_semana, c.hora, 
                                  COUNT(r.id_reserva) as total_reservas,
                                  u.nombre as instructor
                           FROM Clase c
                           LEFT JOIN Reserva r ON c.id_clase = r.id_clase AND r.estado = 'Confirmada'
                           LEFT JOIN Usuario u ON c.id_instructor = u.id_usuario
                           GROUP BY c.id_clase
                           ORDER BY total_reservas DESC
                           LIMIT 5";
$stmt_clases_populares = $db->prepare($query_clases_populares);
$stmt_clases_populares->execute();

// Ingresos estimados (simulación)
$query_ingresos = "SELECT tipo, COUNT(*) as cantidad 
                   FROM Membresia 
                   WHERE estado = 'Activa' 
                   GROUP BY tipo";
$stmt_ingresos = $db->prepare($query_ingresos);
$stmt_ingresos->execute();

$ingresos_totales = 0;
$precios = [
    'Mensual' => 120000,
    'Trimestral' => 300000,
    'Anual' => 1000000
];

$page_title = "Reportes y Estadísticas";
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
                        <i class="fas fa-chart-bar me-2"></i>Reportes y Estadísticas
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-download me-2"></i>Exportar PDF
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Resumen General -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title text-primary">Miembros</h5>
                                        <h2 class="mb-0"><?php echo $total_miembros; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-users fa-2x text-primary opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title text-success">Membresías Activas</h5>
                                        <h2 class="mb-0"><?php echo $membresias_activas; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-id-card fa-2x text-success opacity-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-info">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title text-info">Instructores</h5>
                                        <h2 class="mb-0"><?php echo $total_instructores; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-chalkboard-teacher fa-2x text-info opacity-50"></i