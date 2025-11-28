<?php
class Membresia {
    private $conn;
    private $table_name = "Membresia";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear nueva membresía
    public function crear($id_miembro, $tipo_membresia, $fecha_inicio) {
        // Primero verificar si ya existe una membresía activa
        $query_check = "SELECT id_membresia FROM " . $this->table_name . " 
                       WHERE id_miembro = :id_miembro AND estado = 'Activa'";
        $stmt_check = $this->conn->prepare($query_check);
        $stmt_check->bindParam(':id_miembro', $id_miembro);
        $stmt_check->execute();
        
        if ($stmt_check->rowCount() > 0) {
            return "duplicado";
        }

        // Generar ID único para la membresía
        $id_membresia = "MEM-" . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        
        // Calcular fecha de vencimiento
        $fecha_vencimiento = $this->calcularVencimiento($fecha_inicio, $tipo_membresia);
        
        $query = "INSERT INTO " . $this->table_name . " 
                 (id_membresia, id_miembro, tipo, fecha_inicio, fecha_vencimiento, estado) 
                 VALUES (:id_membresia, :id_miembro, :tipo, :fecha_inicio, :fecha_vencimiento, 'Activa')";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_membresia", $id_membresia);
        $stmt->bindParam(":id_miembro", $id_miembro);
        $stmt->bindParam(":tipo", $tipo_membresia);
        $stmt->bindParam(":fecha_inicio", $fecha_inicio);
        $stmt->bindParam(":fecha_vencimiento", $fecha_vencimiento);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // MÉTODO RENOVAR AGREGADO
    public function renovar($id_membresia, $tipo_membresia, $fecha_inicio) {
        // Obtener datos actuales de la membresía
        $query_actual = "SELECT * FROM " . $this->table_name . " WHERE id_membresia = :id_membresia";
        $stmt_actual = $this->conn->prepare($query_actual);
        $stmt_actual->bindParam(':id_membresia', $id_membresia);
        $stmt_actual->execute();
        $membresia_actual = $stmt_actual->fetch(PDO::FETCH_ASSOC);
        
        if (!$membresia_actual) {
            return false;
        }
        
        // Calcular nueva fecha de vencimiento
        $fecha_vencimiento = $this->calcularVencimiento($fecha_inicio, $tipo_membresia);
        
        // Actualizar membresía existente
        $query = "UPDATE " . $this->table_name . " 
                 SET tipo = :tipo, fecha_inicio = :fecha_inicio, fecha_vencimiento = :fecha_vencimiento, estado = 'Activa'
                 WHERE id_membresia = :id_membresia";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":tipo", $tipo_membresia);
        $stmt->bindParam(":fecha_inicio", $fecha_inicio);
        $stmt->bindParam(":fecha_vencimiento", $fecha_vencimiento);
        $stmt->bindParam(":id_membresia", $id_membresia);
        
        return $stmt->execute();
    }

    // Calcular fecha de vencimiento
    private function calcularVencimiento($fecha_inicio, $tipo_membresia) {
        $fecha = new DateTime($fecha_inicio);
        
        switch ($tipo_membresia) {
            case 'Mensual':
                $fecha->modify('+1 month');
                break;
            case 'Trimestral':
                $fecha->modify('+3 months');
                break;
            case 'Anual':
                $fecha->modify('+1 year');
                break;
            default:
                $fecha->modify('+1 month');
        }
        
        return $fecha->format('Y-m-d');
    }

    // Obtener membresía por miembro
    public function obtenerPorMiembro($id_miembro) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE id_miembro = :id_miembro 
                 ORDER BY fecha_inicio DESC 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_miembro', $id_miembro);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Actualizar estado de membresía
    public function actualizarEstado($id_membresia, $estado) {
        $query = "UPDATE " . $this->table_name . " 
                 SET estado = :estado 
                 WHERE id_membresia = :id_membresia";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':id_membresia', $id_membresia);
        
        return $stmt->execute();
    }

    // Contar membresías activas
    public function contarMembresiasActivas() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                 WHERE estado = 'Activa' AND fecha_vencimiento >= CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Obtener membresías por vencer
    public function obtenerPorVencer($dias = 7) {
        $query = "SELECT m.*, u.nombre as nombre_miembro, u.email 
                 FROM " . $this->table_name . " m
                 INNER JOIN Usuario u ON m.id_miembro = u.id_usuario
                 WHERE m.estado = 'Activa' 
                 AND m.fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :dias DAY)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':dias', $dias);
        $stmt->execute();
        
        return $stmt;
    }

    // Obtener todas las membresías activas
    public function obtenerMembresiasActivas() {
        $query = "SELECT m.*, u.nombre, u.email, u.telefono, u.id_usuario as documento 
                 FROM " . $this->table_name . " m
                 INNER JOIN Usuario u ON m.id_miembro = u.id_usuario
                 WHERE m.estado = 'Activa' AND m.fecha_vencimiento >= CURDATE()
                 ORDER BY m.fecha_vencimiento ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    // Método adicional: Obtener todas las membresías (para reportes)
    public function obtenerTodas() {
        $query = "SELECT m.*, u.nombre, u.email 
                 FROM " . $this->table_name . " m
                 INNER JOIN Usuario u ON m.id_miembro = u.id_usuario
                 ORDER BY m.fecha_inicio DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
}
?>