<?php
// Configuración de la aplicación
session_start();

// Configuración para desarrollo local
define('DB_HOST', 'localhost');
define('DB_NAME', 'gym_manager_website');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', 'http://localhost/gym_manager_website');

// Configuración general
define('SITE_NAME', 'Gym Manager Website');
define('SITE_DESCRIPTION', 'Sistema de gestión para Gimnasio Energía y Movimiento');

// Mostrar errores (solo en desarrollo)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>