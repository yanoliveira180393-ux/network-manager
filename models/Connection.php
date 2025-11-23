<?php

class Connection {
    private $conn;
    private $table = "connections";

    public $id;
    public $source_equipment_id;
    public $target_equipment_id;
    public $connection_type;
    public $source_interface;
    public $target_interface;
    public $bandwidth;
    public $notes;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  SET source_equipment_id = :source_equipment_id,
                      target_equipment_id = :target_equipment_id,
                      connection_type = :connection_type,
                      source_interface = :source_interface,
                      target_interface = :target_interface,
                      bandwidth = :bandwidth,
                      notes = :notes,
                      created_at = NOW()";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":source_equipment_id", $this->source_equipment_id);
        $stmt->bindParam(":target_equipment_id", $this->target_equipment_id);
        $stmt->bindParam(":connection_type", $this->connection_type);
        $stmt->bindParam(":source_interface", $this->source_interface);
        $stmt->bindParam(":target_interface", $this->target_interface);
        $stmt->bindParam(":bandwidth", $this->bandwidth);
        $stmt->bindParam(":notes", $this->notes);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao criar conexão: " . $exception->getMessage());
            return false;
        }
    }

    
    public function readAll() {
        $query = "SELECT c.*,
                         se.hostname as source_hostname,
                         se.ip_address as source_ip,
                         se.type as source_type,
                         te.hostname as target_hostname,
                         te.ip_address as target_ip,
                         te.type as target_type,
                         sl.name as source_location,
                         tl.name as target_location
                  FROM " . $this->table . " c
                  LEFT JOIN equipment se ON c.source_equipment_id = se.id
                  LEFT JOIN equipment te ON c.target_equipment_id = te.id
                  LEFT JOIN locations sl ON se.location_id = sl.id
                  LEFT JOIN locations tl ON te.location_id = tl.id
                  ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    
    public function readOne() {
        $query = "SELECT c.*,
                         se.hostname as source_hostname,
                         se.ip_address as source_ip,
                         se.type as source_type,
                         te.hostname as target_hostname,
                         te.ip_address as target_ip,
                         te.type as target_type
                  FROM " . $this->table . " c
                  LEFT JOIN equipment se ON c.source_equipment_id = se.id
                  LEFT JOIN equipment te ON c.target_equipment_id = te.id
                  WHERE c.id = ? 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->source_equipment_id = $row['source_equipment_id'];
            $this->target_equipment_id = $row['target_equipment_id'];
            $this->connection_type = $row['connection_type'];
            $this->source_interface = $row['source_interface'];
            $this->target_interface = $row['target_interface'];
            $this->bandwidth = $row['bandwidth'];
            $this->notes = $row['notes'];
            $this->created_at = $row['created_at'];
            return $row; 
        }
        return false;
    }

    
    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET source_equipment_id = :source_equipment_id,
                      target_equipment_id = :target_equipment_id,
                      connection_type = :connection_type,
                      source_interface = :source_interface,
                      target_interface = :target_interface,
                      bandwidth = :bandwidth,
                      notes = :notes
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":source_equipment_id", $this->source_equipment_id);
        $stmt->bindParam(":target_equipment_id", $this->target_equipment_id);
        $stmt->bindParam(":connection_type", $this->connection_type);
        $stmt->bindParam(":source_interface", $this->source_interface);
        $stmt->bindParam(":target_interface", $this->target_interface);
        $stmt->bindParam(":bandwidth", $this->bandwidth);
        $stmt->bindParam(":notes", $this->notes);
        $stmt->bindParam(":id", $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao atualizar conexão: " . $exception->getMessage());
            return false;
        }
    }

    
    public function delete() {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao excluir conexão: " . $exception->getMessage());
            return false;
        }
    }

    
    public function getConnectionsByEquipment($equipment_id) {
        $query = "SELECT c.*,
                         se.hostname as source_hostname,
                         se.ip_address as source_ip,
                         se.type as source_type,
                         te.hostname as target_hostname,
                         te.ip_address as target_ip,
                         te.type as target_type,
                         CASE 
                            WHEN c.source_equipment_id = ? THEN 'outgoing'
                            ELSE 'incoming'
                         END as direction
                  FROM " . $this->table . " c
                  LEFT JOIN equipment se ON c.source_equipment_id = se.id
                  LEFT JOIN equipment te ON c.target_equipment_id = te.id
                  WHERE c.source_equipment_id = ? OR c.target_equipment_id = ?
                  ORDER BY c.connection_type";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $equipment_id);
        $stmt->bindParam(2, $equipment_id);
        $stmt->bindParam(3, $equipment_id);
        $stmt->execute();
        
        return $stmt;
    }

    
    public function getConnectionsByLocation($location_id) {
        $query = "SELECT c.*,
                         se.hostname as source_hostname,
                         se.ip_address as source_ip,
                         se.type as source_type,
                         te.hostname as target_hostname,
                         te.ip_address as target_ip,
                         te.type as target_type
                  FROM " . $this->table . " c
                  LEFT JOIN equipment se ON c.source_equipment_id = se.id
                  LEFT JOIN equipment te ON c.target_equipment_id = te.id
                  WHERE se.location_id = ? OR te.location_id = ?
                  ORDER BY c.connection_type";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $location_id);
        $stmt->bindParam(2, $location_id);
        $stmt->execute();
        
        return $stmt;
    }

    
    public function validate() {
        $errors = [];

        if (empty($this->source_equipment_id)) {
            $errors[] = "Equipamento de origem é obrigatório.";
        }

        if (empty($this->target_equipment_id)) {
            $errors[] = "Equipamento de destino é obrigatório.";
        }

        if ($this->source_equipment_id == $this->target_equipment_id) {
            $errors[] = "Equipamento de origem e destino não podem ser o mesmo.";
        }

        if (empty($this->connection_type)) {
            $errors[] = "Tipo de conexão é obrigatório.";
        }

        
        if ($this->connectionExists()) {
            $errors[] = "Esta conexão já existe.";
        }

        return $errors;
    }

    
    private function connectionExists() {
        $query = "SELECT id FROM " . $this->table . " 
                  WHERE (source_equipment_id = ? AND target_equipment_id = ?)
                     OR (source_equipment_id = ? AND target_equipment_id = ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->source_equipment_id);
        $stmt->bindParam(2, $this->target_equipment_id);
        $stmt->bindParam(3, $this->target_equipment_id);
        $stmt->bindParam(4, $this->source_equipment_id);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    
    public function getConnectionColor($type = null) {
        $type = $type ?: $this->connection_type;
        $colors = [
            'ethernet' => '#4ecdc4',
            'fiber' => '#ff6b6b',
            'wireless' => '#45b7d1',
            'serial' => '#96ceb4'
        ];
        return $colors[$type] ?? '#848484';
    }

    
    public function getConnectionIcon($type = null) {
        $type = $type ?: $this->connection_type;
        $icons = [
            'ethernet' => 'fa-network-wired',
            'fiber' => 'fa-broadcast-tower',
            'wireless' => 'fa-wifi',
            'serial' => 'fa-exchange-alt'
        ];
        return $icons[$type] ?? 'fa-link';
    }
}
?>