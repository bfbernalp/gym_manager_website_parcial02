<?php
class Clase {
    private $conn;
    private $table_name = "Clase";

    public $id_clase;
    public $nombre;
    public $hora;
    public $dia_semana;
    public $cupo_maximo;
    public $ubicacion;
    public $id_instructor;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET id_clase=:id_clase, nombre=:nombre, hora=:hora, dia_semana=:dia_semana, 
                      cupo_maximo=:cupo_maximo, ubicacion=:ubicacion, id_instructor=:id_instructor";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_clase", $this->id_clase);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":hora", $this->hora);
        $stmt->bindParam(":dia_semana", $this->dia_semana);
        $stmt->bindParam(":cupo_maximo", $this->cupo_maximo);
        $stmt->bindParam(":ubicacion", $this->ubicacion);
        $stmt->bindParam(":id_instructor", $this->id_instructor);
        
        return $stmt->execute();
    }

    public function leer() {
        $query = "SELECT c.*, u.nombre as instructor_nombre 
                  FROM " . $this->table_name . " c
                  LEFT JOIN Usuario u ON c.id_instructor = u.id_usuario
                  ORDER BY 
                    CASE c.dia_semana 
                        WHEN 'Lunes' THEN 1
                        WHEN 'Martes' THEN 2
                        WHEN 'Miércoles' THEN 3
                        WHEN 'Jueves' THEN 4
                        WHEN 'Viernes' THEN 5
                        WHEN 'Sábado' THEN 6
                        WHEN 'Domingo' THEN 7
                    END, c.hora";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    public function obtenerPorId($id) {
        $query = "SELECT c.*, u.nombre as instructor_nombre 
                  FROM " . $this->table_name . " c
                  LEFT JOIN Usuario u ON c.id_instructor = u.id_usuario
                  WHERE c.id_clase = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return false;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                  SET nombre=:nombre, hora=:hora, dia_semana=:dia_semana, 
                      cupo_maximo=:cupo_maximo, ubicacion=:ubicacion, id_instructor=:id_instructor
                  WHERE id_clase=:id_clase";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":hora", $this->hora);
        $stmt->bindParam(":dia_semana", $this->dia_semana);
        $stmt->bindParam(":cupo_maximo", $this->cupo_maximo);
        $stmt->bindParam(":ubicacion", $this->ubicacion);
        $stmt->bindParam(":id_instructor", $this->id_instructor);
        $stmt->bindParam(":id_clase", $this->id_clase);
        
        return $stmt->execute();
    }

    public function eliminar($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id_clase = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        
        return $stmt->execute();
    }

    public function cuposDisponibles($id_clase) {
        $query = "SELECT (c.cupo_maximo - COUNT(r.id_reserva)) as disponibles
                  FROM Clase c 
                  LEFT JOIN Reserva r ON c.id_clase = r.id_clase AND r.estado = 'Confirmada'
                  WHERE c.id_clase = :id_clase
                  GROUP BY c.id_clase";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id_clase", $id_clase);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['disponibles'] ?? 0;
    }
}
?>