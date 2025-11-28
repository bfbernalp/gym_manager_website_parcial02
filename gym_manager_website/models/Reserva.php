<?php
class Reserva {
    private $conn;
    private $table_name = "reserva"; // Cambiado a "reserva" (singular)

    public function __construct($db) {
        $this->conn = $db;
    }

    // Método para leer reservas
    public function leer() {
        $query = "SELECT * FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Método para crear una reserva
    public function crear($id_reserva, $id_miembro, $id_clase, $fecha_reserva) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (id_reserva, id_miembro, id_clase, fecha_reserva, estado) 
                  VALUES (:id_reserva, :id_miembro, :id_clase, :fecha_reserva, 'Confirmada')";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_reserva", $id_reserva);
        $stmt->bindParam(":id_miembro", $id_miembro);
        $stmt->bindParam(":id_clase", $id_clase);
        $stmt->bindParam(":fecha_reserva", $fecha_reserva);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Método para eliminar una reserva
    public function eliminar($id_reserva) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id_reserva = ?"; 
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id_reserva);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Método CORREGIDO para obtener reservas por usuario
    public function obtenerPorUsuario($id_usuario) {
        $query = "SELECT r.*, c.nombre as clase_nombre, c.dia_semana, c.hora, c.ubicacion,
                         u.nombre as instructor_nombre
                  FROM " . $this->table_name . " r 
                  INNER JOIN Clase c ON r.id_clase = c.id_clase 
                  LEFT JOIN Usuario u ON c.id_instructor = u.id_usuario
                  WHERE r.id_miembro = ?  -- CAMBIADO: id_miembro en lugar de id_usuario
                  AND r.estado = 'Confirmada'
                  ORDER BY c.dia_semana, c.hora";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id_usuario);
        $stmt->execute();
        return $stmt;
    }

    // Método para cancelar reserva
    public function cancelar($id_reserva) {
        $query = "UPDATE " . $this->table_name . " 
                  SET estado = 'Cancelada' 
                  WHERE id_reserva = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id_reserva);
        
        return $stmt->execute();
    }

    // Método para verificar si usuario ya tiene reserva para una clase
     public function verificarReserva($id_usuario, $id_clase) {
        $query = "SELECT id_reserva FROM " . $this->table_name . " 
                  WHERE id_miembro = ? AND id_clase = ? AND estado = 'Confirmada'"; // CAMBIADO: id_miembro
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id_usuario);
        $stmt->bindParam(2, $id_clase);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    // Método para contar reservas activas por usuario
    public function contarPorUsuario($id_usuario) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE id_miembro = ? AND estado = 'Confirmada'"; // CAMBIADO: id_miembro
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id_usuario);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Método para obtener reservas recientes
    public function obtenerRecientes($id_usuario, $limite = 5) {
        $query = "SELECT r.*, c.nombre as clase_nombre, c.dia_semana, c.hora 
                  FROM " . $this->table_name . " r 
                  INNER JOIN Clase c ON r.id_clase = c.id_clase 
                  WHERE r.id_miembro = ?  -- CAMBIADO: id_miembro
                  AND r.estado = 'Confirmada'
                  ORDER BY r.fecha_reserva DESC 
                  LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id_usuario);
        $stmt->bindParam(2, $limite, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt;
    }
}
?>