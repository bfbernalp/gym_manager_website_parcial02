<?php
session_start();
require_once 'config/database.php';
require_once 'models/Usuario.php';

$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);

$mensaje_error = '';
$mostrar_registro = false;

// Cargar credenciales guardadas si existen
$credencial_guardado = $_COOKIE['gym_credencial'] ?? '';
$recordar_checked = isset($_COOKIE['gym_recordar']) ? 'checked' : '';

// Procesar login
if ($_POST && isset($_POST['login'])) {
    $credencial = $_POST['credencial'];
    $usuario->contrasena = $_POST['contrasena'];
    
    // Guardar credenciales si se seleccionó "Recordar"
    if (isset($_POST['recordar'])) {
        setcookie('gym_credencial', $credencial, time() + (30 * 24 * 60 * 60), "/");
        setcookie('gym_recordar', '1', time() + (30 * 24 * 60 * 60), "/");
    } else {
        setcookie('gym_credencial', '', time() - 3600, "/");
        setcookie('gym_recordar', '', time() - 3600, "/");
    }

    if ($usuario->login($credencial)) {
        $_SESSION['id_usuario'] = $usuario->id_usuario;
        $_SESSION['tipo_usuario'] = $usuario->tipo_usuario;
        $_SESSION['nombre'] = $usuario->nombre;
        $_SESSION['email'] = $usuario->email;

        switch ($usuario->tipo_usuario) {
            case 'admin':
                header("Location: admin/dashboard.php");
                break;
            case 'instructor':
                header("Location: instructor/dashboard.php");
                break;
            case 'miembro':
                header("Location: miembro/dashboard.php");
                break;
        }
        exit();
    } else {
        $mensaje_error = "Credenciales incorrectas. Verifica tu documento/email y contraseña.";
    }
}

// Procesar registro
if ($_POST && isset($_POST['registro'])) {
    $usuario->id_usuario = $_POST['documento_registro'];
    $usuario->email = $_POST['email_registro'];
    $usuario->contrasena = $_POST['contrasena_registro'];
    $usuario->tipo_usuario = $_POST['tipo_usuario'];
    $usuario->nombre = $_POST['nombre'];
    $usuario->telefono = $_POST['telefono'];

    $resultado = $usuario->registrar();
    
    if ($resultado === "exito") {
        $_SESSION['mensaje_exito'] = "Usuario registrado exitosamente. Ahora puedes iniciar sesión.";
        header("Location: index.php");
        exit();
    } elseif ($resultado === "documento_existe") {
        $mensaje_error = "El documento de identidad ya está registrado.";
    } elseif ($resultado === "email_existe") {
        $mensaje_error = "El email ya está registrado.";
    } else {
        $mensaje_error = "Error al registrar usuario.";
    }
}

if (isset($_GET['registro'])) {
    $mostrar_registro = true;
}

if (isset($_SESSION['mensaje_exito'])) {
    $mensaje_exito = $_SESSION['mensaje_exito'];
    unset($_SESSION['mensaje_exito']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Manager - Energía y Movimiento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
        }
        .login-header {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            color: white;
            padding: 25px 20px;
            text-align: center;
        }
        .login-header i {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .form-container {
            padding: 25px;
            color: #495057 !important; /* Color base para todo el texto del formulario */
        }
        /* CORREGIDO: Asegurar que TODO el texto del formulario sea visible */
        .form-container *:not(.btn):not(.input-group-text):not(.alert) {
            color: #495057 !important;
        }
        .form-container .form-label {
            font-weight: 500;
        }
        .form-container .form-check-label {
            color: #495057 !important;
        }
        .form-container .text-center p,
        .form-container .text-center {
            color: #495057 !important;
        }
        .form-container .text-center a {
            color: #667eea !important;
            text-decoration: none;
        }
        .form-container .text-center a:hover {
            text-decoration: underline;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
            color: white !important;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white !important;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .input-group-text {
            background: #667eea;
            color: white !important;
            border: none;
        }
        .credentiales-prueba {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
        }
        /* CORREGIDO: Texto en credenciales de prueba */
        .credentiales-prueba h6,
        .credentiales-prueba small,
        .credentiales-prueba .row,
        .credentiales-prueba .col-4 {
            color: #495057 !important;
        }
        .features-section {
            padding: 80px 0;
        }
        .feature-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            height: 100%;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .instructors-section {
            background: #f8f9fa;
            padding: 80px 0;
        }
        .instructor-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .instructor-card:hover {
            transform: translateY(-5px);
        }
        .supplements-section {
            padding: 80px 0;
        }
        .supplement-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .supplement-card:hover {
            transform: translateY(-5px);
        }
        .footer {
            background: #343a40;
            color: white;
            padding: 40px 0;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <h1 class="display-4 fw-bold mb-4">Gimnasio Energía y Movimiento</h1>
                    <p class="lead mb-4">Transforma tu cuerpo, fortalece tu mente. Más de 10 años ayudando a nuestra comunidad a alcanzar sus metas fitness.</p>
                    <div class="row">
                        <div class="col-md-6">
                            <p><i class="fas fa-check-circle me-2"></i>Entrenamiento personalizado</p>
                            <p><i class="fas fa-check-circle me-2"></i>Clases grupales variadas</p>
                            <p><i class="fas fa-check-circle me-2"></i>Instructores certificados</p>
                        </div>
                        <div class="col-md-6">
                            <p><i class="fas fa-check-circle me-2"></i>Suplementos deportivos</p>
                            <p><i class="fas fa-check-circle me-2"></i>Áreas especializadas</p>
                            <p><i class="fas fa-check-circle me-2"></i>Ambiente familiar</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="login-container">
                        <div class="login-header">
                            <i class="fas fa-dumbbell"></i>
                            <h3>Gym Manager</h3>
                            <p class="mb-0">Acceso al Sistema</p>
                        </div>
                        
                        <div class="form-container">
                            <?php if ($mensaje_error): ?>
                                <div class="alert alert-danger alert-dismissible fade show">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?php echo $mensaje_error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($mensaje_exito)): ?>
                                <div class="alert alert-success alert-dismissible fade show">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <?php echo $mensaje_exito; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <!-- LOGIN -->
                            <form method="POST">
                                <input type="hidden" name="login" value="1">
                                
                                <div class="mb-3">
                                    <label for="credencial" class="form-label">Documento o Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="credencial" name="credencial" 
                                               value="<?php echo htmlspecialchars($credencial_guardado); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="contrasena" class="form-label">Contraseña</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="contrasena" name="contrasena" 
                                            placeholder="Ingresa tu contraseña" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="recordar" name="recordar" <?php echo $recordar_checked; ?>>
                                    <label class="form-check-label" for="recordar">Recordar mi usuario</label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100 mb-3">
                                    <i class="fas fa-sign-in-alt me-2"></i> Iniciar Sesión
                                </button>
                            </form>

                            <div class="text-center mb-3">
                                <p class="mb-0">¿No tienes cuenta? 
                                    <a href="#" data-bs-toggle="modal" data-bs-target="#registroModal">Regístrate aquí</a>
                                </p>
                            </div>

                            <div class="credentiales-prueba">
                                <h6 class="text-center mb-3"><i class="fas fa-key me-2"></i>Credenciales de Prueba</h6>
                                <div class="row text-center">
                                    <div class="col-4">
                                        <small class="d-block fw-bold">Admin</small>
                                        <small class="d-block">123456789</small>
                                        <small class="d-block">admin123</small>
                                    </div>
                                    <div class="col-4">
                                        <small class="d-block fw-bold">Instructor</small>
                                        <small class="d-block">987654321</small>
                                        <small class="d-block">instructor123</small>
                                    </div>
                                    <div class="col-4">
                                        <small class="d-block fw-bold">Miembro</small>
                                        <small class="d-block">789123456</small>
                                        <small class="d-block">miembro123</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col">
                    <h2 class="display-5 fw-bold">Nuestros Servicios</h2>
                    <p class="lead">Todo lo que necesitas para tu transformación fitness</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card feature-card">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-dumbbell fa-3x text-primary mb-3"></i>
                            <h5>Área de Pesas</h5>
                            <p>Equipo de última generación para entrenamiento de fuerza y resistencia.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-users fa-3x text-success mb-3"></i>
                            <h5>Clases Grupales</h5>
                            <p>Yoga, Spinning, Pilates, Zumba y más. Más de 20 clases semanales.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-heartbeat fa-3x text-danger mb-3"></i>
                            <h5>Cardio Zone</h5>
                            <p>Zona especializada con equipos cardiovasculares de alta calidad.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Instructors Section -->
    <section class="instructors-section">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col">
                    <h2 class="display-5 fw-bold">Nuestros Instructores</h2>
                    <p class="lead">Profesionales certificados para guiarte en tu camino fitness</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card instructor-card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4">
                                    <img src="https://via.placeholder.com/100" class="rounded-circle w-100" alt="Instructor">
                                </div>
                                <div class="col-8">
                                    <h5>Carlos Rodríguez</h5>
                                    <p class="text-muted">Especialista en Yoga y Pilates</p>
                                    <p>+5 años de experiencia. Certificado en entrenamiento funcional y mindfulness.</p>
                                    <small class="text-primary"><i class="fas fa-star me-1"></i>Clases: Yoga, Pilates, Stretching</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card instructor-card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4">
                                    <img src="https://via.placeholder.com/100" class="rounded-circle w-100" alt="Instructor">
                                </div>
                                <div class="col-8">
                                    <h5>María García</h5>
                                    <p class="text-muted">Especialista en HIIT y Spinning</p>
                                    <p>+7 años transformando vidas. Entrenadora personal certificada.</p>
                                    <small class="text-primary"><i class="fas fa-star me-1"></i>Clases: Spinning, CrossFit, HIIT</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Supplements Section -->
    <section class="supplements-section">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col">
                    <h2 class="display-5 fw-bold">Suplementos Deportivos</h2>
                    <p class="lead">Productos de calidad para potenciar tu rendimiento</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="card supplement-card text-center">
                        <div class="card-body p-4">
                            <i class="fas fa-wine-bottle fa-2x text-warning mb-3"></i>
                            <h6>Proteína Whey</h6>
                            <p class="small text-muted">Aislado de proteína de suero de leche</p>
                            <span class="badge bg-success">Disponible</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card supplement-card text-center">
                        <div class="card-body p-4">
                            <i class="fas fa-capsules fa-2x text-info mb-3"></i>
                            <h6>BCAA's</h6>
                            <p class="small text-muted">Aminoácidos de cadena ramificada</p>
                            <span class="badge bg-success">Disponible</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card supplement-card text-center">
                        <div class="card-body p-4">
                            <i class="fas fa-bolt fa-2x text-danger mb-3"></i>
                            <h6>Pre-Entreno</h6>
                            <p class="small text-muted">Energía y enfoque para tus entrenos</p>
                            <span class="badge bg-warning">Pocas unidades</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card supplement-card text-center">
                        <div class="card-body p-4">
                            <i class="fas fa-heart fa-2x text-success mb-3"></i>
                            <h6>Multivitamínicos</h6>
                            <p class="small text-muted">Complejo vitamínico esencial</p>
                            <span class="badge bg-success">Disponible</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Gimnasio Energía y Movimiento</h5>
                    <p>Transformando vidas desde 2015</p>
                    <p><i class="fas fa-map-marker-alt me-2"></i>Bogotá D.C., Colombia</p>
                    <p><i class="fas fa-phone me-2"></i>+57 1 123 4567</p>
                </div>
                <div class="col-md-4">
                    <h5>Horarios</h5>
                    <p>Lunes a Viernes: 5:00 AM - 10:00 PM</p>
                    <p>Sábados: 6:00 AM - 8:00 PM</p>
                    <p>Domingos: 7:00 AM - 6:00 PM</p>
                </div>
                <div class="col-md-4 text-end">
                    <h5>Síguenos</h5>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-face-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-whatsapp"></i></a>
                    </div>
                    <p class="mt-3">&copy; 2024 Gym Manager. Todos los derechos reservados.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Modal de Registro -->
    <div class="modal fade" id="registroModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #343a40 0%, #495057 100%); color: white;">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Registro de Usuario
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="registro" value="1">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Documento de Identidad *</label>
                                <input type="text" class="form-control" name="documento_registro" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre Completo *</label>
                                <input type="text" class="form-control" name="nombre" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email_registro" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" name="telefono">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contraseña *</label>
                                <input type="password" class="form-control" name="contrasena_registro" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Usuario *</label>
                                <select class="form-select" name="tipo_usuario" required>
                                    <option value="miembro">Miembro</option>
                                    <option value="instructor">Instructor</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <small>
                                <i class="fas fa-info-circle me-2"></i>
                                Los administradores deben ser creados directamente en la base de datos.
                            </small>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus me-2"></i>Registrarse
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>