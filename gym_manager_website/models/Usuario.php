<?php
class Usuario {
    private $conn;
    private $table_name = "Usuario";

    // Propiedades públicas para el login
    public $id_usuario;
    public $email;
    public $contrasena;
    public $tipo_usuario;
    public $nombre;
    public $telefono;  
    public $fecha_registro;
    public $activo;
    

    public function __construct($db) {
        $this->conn = $db;
    }

    // MÉTODO LOGIN QUE USA TU INDEX.PHP
    public function login($credencial) {
        // Buscar por documento o email
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE (id_usuario = :credencial OR email = :credencial) 
                 AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':credencial', $credencial);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verificar contraseña (en texto plano para testing)
            if ($this->contrasena === $usuario['contrasena']) {
                // Asignar propiedades para la sesión
                $this->id_usuario = $usuario['id_usuario'];
                $this->email = $usuario['email'];
                $this->tipo_usuario = $usuario['tipo_usuario'];
                $this->nombre = $usuario['nombre'];
                return true;
            }
        }
        return false;
    }

    // MÉTODO REGISTRAR QUE USA TU INDEX.PHP
    public function registrar() {
        // Verificar si el documento ya existe
        $query_check_doc = "SELECT id_usuario FROM " . $this->table_name . " WHERE id_usuario = :id_usuario";
        $stmt_check_doc = $this->conn->prepare($query_check_doc);
        $stmt_check_doc->bindParam(':id_usuario', $this->id_usuario);
        $stmt_check_doc->execute();
        
        if ($stmt_check_doc->rowCount() > 0) {
            return "documento_existe";
        }

        // Verificar si el email ya existe
        $query_check_email = "SELECT id_usuario FROM " . $this->table_name . " WHERE email = :email";
        $stmt_check_email = $this->conn->prepare($query_check_email);
        $stmt_check_email->bindParam(':email', $this->email);
        $stmt_check_email->execute();
        
        if ($stmt_check_email->rowCount() > 0) {
            return "email_existe";
        }

        // Insertar nuevo usuario
        $query = "INSERT INTO " . $this->table_name . " 
                 (id_usuario, email, contrasena, tipo_usuario, nombre, telefono) 
                 VALUES (:id_usuario, :email, :contrasena, :tipo_usuario, :nombre, :telefono)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_usuario", $this->id_usuario);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":contrasena", $this->contrasena);
        $stmt->bindParam(":tipo_usuario", $this->tipo_usuario);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":telefono", $this->telefono);
        
        if ($stmt->execute()) {
            return "exito";
        }
        return "error";
    }

    // Método para crear un nuevo usuario
    public function crear($id_usuario, $email, $contrasena, $tipo_usuario, $nombre, $telefono) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (id_usuario, email, contrasena, tipo_usuario, nombre, telefono) 
                 VALUES (:id_usuario, :email, :contrasena, :tipo_usuario, :nombre, :telefono)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_usuario", $id_usuario);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":contrasena", $contrasena);
        $stmt->bindParam(":tipo_usuario", $tipo_usuario);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":telefono", $telefono);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Método para obtener usuario por email
    public function obtenerPorEmail($email) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Método para obtener usuario por ID
    public function obtenerPorId($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return false; // Esto está causando el problema
    }

    // Método para obtener todos los usuarios por tipo
    public function obtenerPorTipo($tipo) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE tipo_usuario = :tipo AND activo = 1 ORDER BY nombre";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':tipo', $tipo);
        $stmt->execute();
        return $stmt;
    }

    // Método para obtener todos los usuarios
    public function obtenerTodos() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY tipo_usuario, nombre";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Método para actualizar usuario
    public function actualizar($id_usuario, $email, $nombre, $telefono, $activo) {
        $query = "UPDATE " . $this->table_name . " 
                 SET email = :email, nombre = :nombre, telefono = :telefono, activo = :activo 
                 WHERE id_usuario = :id_usuario";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":telefono", $telefono);
        $stmt->bindParam(":activo", $activo);
        $stmt->bindParam(":id_usuario", $id_usuario);
        
        return $stmt->execute();
    }

    // Método para eliminar usuario (desactivar)
    public function eliminar($id_usuario) {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id_usuario = :id_usuario";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_usuario', $id_usuario);
        return $stmt->execute();
    }

    // Método para contar usuarios por tipo
    public function contarPorTipo($tipo) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE tipo_usuario = :tipo AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':tipo', $tipo);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Método para verificar credenciales de login (alternativo)
    public function verificarLogin($email, $contrasena) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE email = :email AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            // Verificar contraseña
            if ($contrasena === $usuario['contrasena']) {
                return $usuario;
            }
        }
        return false;
    }

    // Método para actualizar estado de usuario
    public function actualizarEstado($id, $activo) {
        $query = "UPDATE " . $this->table_name . " SET activo = :activo WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':activo', $activo);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Método para cambiar contraseña
    public function cambiarContrasena($id_usuario, $nueva_contrasena) {
        $query = "UPDATE " . $this->table_name . " SET contrasena = :contrasena WHERE id_usuario = :id_usuario";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':contrasena', $nueva_contrasena);
        $stmt->bindParam(':id_usuario', $id_usuario);
        return $stmt->execute();
    }

    // Método para buscar usuarios
    public function buscar($termino) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE (nombre LIKE :termino OR email LIKE :termino OR id_usuario LIKE :termino) 
                 AND activo = 1 
                 ORDER BY nombre";
        $stmt = $this->conn->prepare($query);
        $termino = "%$termino%";
        $stmt->bindParam(':termino', $termino);
        $stmt->execute();
        return $stmt;
    }

    // Método para obtener usuarios recientes
    public function obtenerRecientes($limite = 5) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE activo = 1 
                 ORDER BY fecha_registro DESC 
                 LIMIT :limite";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }
}
?>