<?php
// models/Pago.php
class Pago {
    private $conn;
    private $table_name = "Pago";

    public $id_pago;
    public $monto;
    public $fecha_pago;
    public $metodo_pago;
    public $estado;
    public $id_membresia;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Obtener pagos por membresía
    public function obtenerPorMembresia($id_membresia) {
        if (!$id_membresia) {
            return null;
        }
        
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE id_membresia = ? 
                  ORDER BY fecha_pago DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id_membresia);
        $stmt->execute();
        
        return $stmt;
    }

    // Crear un nuevo pago
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET id_pago=:id_pago, monto=:monto, fecha_pago=:fecha_pago, 
                  metodo_pago=:metodo_pago, estado=:estado, id_membresia=:id_membresia";
        
        $stmt = $this->conn->prepare($query);
        
        // Limpiar datos
        $this->id_pago = htmlspecialchars(strip_tags($this->id_pago));
        $this->monto = htmlspecialchars(strip_tags($this->monto));
        $this->fecha_pago = htmlspecialchars(strip_tags($this->fecha_pago));
        $this->metodo_pago = htmlspecialchars(strip_tags($this->metodo_pago));
        $this->estado = htmlspecialchars(strip_tags($this->estado));
        $this->id_membresia = htmlspecialchars(strip_tags($this->id_membresia));
        
        // Bind parameters
        $stmt->bindParam(":id_pago", $this->id_pago);
        $stmt->bindParam(":monto", $this->monto);
        $stmt->bindParam(":fecha_pago", $this->fecha_pago);
        $stmt->bindParam(":metodo_pago", $this->metodo_pago);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":id_membresia", $this->id_membresia);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>