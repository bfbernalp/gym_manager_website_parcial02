<?php
class Asistencia {
    private $conn;
    private $table_name = "Asistencia";

    public $id_asistencia;
    public $id_miembro;
    public $id_clase;
    public $fecha;
    public $asistio;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Registrar asistencia
    public function registrar($id_asistencia, $id_miembro, $id_clase, $fecha, $asistio = true) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (id_asistencia, id_miembro, id_clase, fecha, asistio) 
                 VALUES (:id_asistencia, :id_miembro, :id_clase, :fecha, :asistio)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_asistencia", $id_asistencia);
        $stmt->bindParam(":id_miembro", $id_miembro);
        $stmt->bindParam(":id_clase", $id_clase);
        $stmt->bindParam(":fecha", $fecha);
        $stmt->bindParam(":asistio", $asistio);
        
        return $stmt->execute();
    }

    // Obtener historial de asistencias por miembro
    public function obtenerPorMiembro($id_miembro, $limite = null) {
        $query = "SELECT a.*, c.nombre as clase_nombre, c.hora, c.dia_semana, c.ubicacion 
                 FROM " . $this->table_name . " a
                 INNER JOIN Clase c ON a.id_clase = c.id_clase
                 WHERE a.id_miembro = :id_miembro
                 ORDER BY a.fecha DESC";
        
        if ($limite) {
            $query .= " LIMIT :limite";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_miembro', $id_miembro);
        
        if ($limite) {
            $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt;
    }

    // Contar asistencias por miembro
    public function contarPorMiembro($id_miembro) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                 WHERE id_miembro = :id_miembro AND asistio = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_miembro', $id_miembro);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Verificar si ya existe registro de asistencia para una clase en una fecha
    public function verificarAsistencia($id_miembro, $id_clase, $fecha) {
        $query = "SELECT id_asistencia FROM " . $this->table_name . " 
                 WHERE id_miembro = :id_miembro AND id_clase = :id_clase AND fecha = :fecha";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_miembro', $id_miembro);
        $stmt->bindParam(':id_clase', $id_clase);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    public function obtenerPorUsuario($id_usuario) {
    $query = "SELECT a.*, c.nombre as nombre_clase, c.hora, u.nombre as nombre_instructor 
              FROM Asistencia a 
              INNER JOIN Clase c ON a.id_clase = c.id_clase 
              LEFT JOIN Usuario u ON c.id_instructor = u.id_usuario 
              WHERE a.id_miembro = ? 
              ORDER BY a.fecha DESC";
    
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(1, $id_usuario);
    $stmt->execute();
    
    return $stmt;
}

    // Obtener estadísticas de asistencia
    public function obtenerEstadisticas($id_miembro) {
        $query = "SELECT 
                    COUNT(*) as total_clases,
                    SUM(CASE WHEN asistio = 1 THEN 1 ELSE 0 END) as asistencias,
                    SUM(CASE WHEN asistio = 0 THEN 1 ELSE 0 END) as faltas,
                    ROUND((SUM(CASE WHEN asistio = 1 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as porcentaje_asistencia
                 FROM " . $this->table_name . " 
                 WHERE id_miembro = :id_miembro";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_miembro', $id_miembro);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Obtener asistencias recientes
    public function obtenerRecientes($id_miembro, $limite = 5) {
        $query = "SELECT a.*, c.nombre as clase_nombre, c.hora, c.dia_semana 
                 FROM " . $this->table_name . " a
                 INNER JOIN Clase c ON a.id_clase = c.id_clase
                 WHERE a.id_miembro = :id_miembro AND a.asistio = 1
                 ORDER BY a.fecha DESC
                 LIMIT :limite";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_miembro', $id_miembro);
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt;
    }
}
?>