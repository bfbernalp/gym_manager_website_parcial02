<?php
// Funciones de autenticación
function requireAuth($allowed_types = []) {
    if (!isset($_SESSION['id_usuario'])) {
        header("Location: " . BASE_URL . "/index.php");
        exit();
    }
    
    if (!empty($allowed_types) && !in_array($_SESSION['tipo_usuario'], $allowed_types)) {
        header("Location: " . BASE_URL . "/unauthorized.php");
        exit();
    }
    
    return true;
}

function getUserType() {
    return $_SESSION['tipo_usuario'] ?? null;
}

function getUserName() {
    return $_SESSION['nombre'] ?? 'Usuario';
}

function isAdmin() {
    return ($_SESSION['tipo_usuario'] ?? '') === 'admin';
}

function isInstructor() {
    return ($_SESSION['tipo_usuario'] ?? '') === 'instructor';
}

function isMiembro() {
    return ($_SESSION['tipo_usuario'] ?? '') === 'miembro';
}
?>