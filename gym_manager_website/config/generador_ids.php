<?php
class GeneradorIDs {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Generar ID secuencial para otras tablas
    public function generarID($prefijo, $tabla, $campo_id) {
        // Obtener el último ID
        $query = "SELECT $campo_id FROM $tabla ORDER BY $campo_id DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $ultimo_id = $row[$campo_id];
            // Extraer número y incrementar
            $numero = intval(substr($ultimo_id, 4)) + 1;
        } else {
            $numero = 1;
        }
        
        return $prefijo . '-' . str_pad($numero, 4, '0', STR_PAD_LEFT);
    }
    
    // Métodos específicos para cada tipo
    public function generarIDClase() {
        return $this->generarID('CLS', 'Clase', 'id_clase');
    }
    
    public function generarIDMembresia() {
        return $this->generarID('MEM', 'Membresia', 'id_membresia');
    }
    
    public function generarIDReserva() {
        return $this->generarID('RES', 'Reserva', 'id_reserva');
    }
    
    public function generarIDPago() {
        return $this->generarID('PAG', 'Pago', 'id_pago');
    }
}
?>