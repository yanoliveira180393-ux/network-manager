<?php

class Client {
    private $conn;
    private $table = "clients";

    public $id;
    public $name;
    public $contact_email;
    public $phone;
    public $notes;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  SET name = :name, 
                      contact_email = :contact_email, 
                      phone = :phone, 
                      notes = :notes,
                      created_at = NOW(),
                      updated_at = NOW()";
        
        $stmt = $this->conn->prepare($query);

        
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":contact_email", $this->contact_email);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":notes", $this->notes);

        try {
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
        } catch (PDOException $exception) {
            error_log("Erro ao criar cliente: " . $exception->getMessage());
        }
        return false;
    }

    
    public function read() {
        $query = "SELECT * FROM " . $this->table . " 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    
    public function readOne() {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE id = ? 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->name = $row['name'];
            $this->contact_email = $row['contact_email'];
            $this->phone = $row['phone'];
            $this->notes = $row['notes'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        return false;
    }

    
    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET name = :name,
                      contact_email = :contact_email,
                      phone = :phone,
                      notes = :notes,
                      updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":contact_email", $this->contact_email);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":notes", $this->notes);
        $stmt->bindParam(":id", $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao atualizar cliente: " . $exception->getMessage());
            return false;
        }
    }

    
    public function delete() {
        
        $check_query = "SELECT COUNT(*) as count FROM locations WHERE client_id = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(1, $this->id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($result['count'] > 0) {
            throw new Exception("Não é possível excluir o cliente pois existem locais vinculados a ele.");
        }

        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao excluir cliente: " . $exception->getMessage());
            return false;
        }
    }

    
    public function getCount() {
        $query = "SELECT COUNT(*) as count FROM " . $this->table;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }

    
    public function search($keywords) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE name LIKE :keywords 
                     OR contact_email LIKE :keywords 
                     OR phone LIKE :keywords 
                     OR notes LIKE :keywords 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        $keywords = "%{$keywords}%";
        $stmt->bindParam(":keywords", $keywords);
        $stmt->execute();
        
        return $stmt;
    }

    
    public function getClientStats($client_id) {
        $query = "SELECT 
                    c.name as client_name,
                    COUNT(DISTINCT l.id) as locations_count,
                    COUNT(DISTINCT e.id) as equipment_count,
                    COUNT(DISTINCT CASE WHEN e.status = 'active' THEN e.id END) as active_equipment,
                    COUNT(DISTINCT CASE WHEN e.status = 'offline' THEN e.id END) as offline_equipment
                  FROM clients c
                  LEFT JOIN locations l ON c.id = l.client_id
                  LEFT JOIN equipment e ON l.id = e.location_id
                  WHERE c.id = ?
                  GROUP BY c.id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $client_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    
    public function getRecentClients($limit = 5) {
        $query = "SELECT c.*, 
                         COUNT(l.id) as locations_count
                  FROM " . $this->table . " c
                  LEFT JOIN locations l ON c.id = l.client_id
                  GROUP BY c.id
                  ORDER BY c.created_at DESC 
                  LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt;
    }

    
    public function validate() {
        $errors = [];

        if (empty($this->name)) {
            $errors[] = "Nome do cliente é obrigatório.";
        }

        if (strlen($this->name) < 2) {
            $errors[] = "Nome do cliente deve ter pelo menos 2 caracteres.";
        }

        if (!empty($this->contact_email) && !filter_var($this->contact_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "E-mail de contato inválido.";
        }

        if (!empty($this->phone) && !preg_match('/^[\d\s\-\+\(\)]{10,}$/', $this->phone)) {
            $errors[] = "Telefone inválido.";
        }

        return $errors;
    }

    
    public function exists() {
        $query = "SELECT id FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    
    public function getClientsWithLocations() {
        $query = "SELECT c.*, 
                         l.id as location_id, 
                         l.name as location_name,
                         l.address as location_address
                  FROM " . $this->table . " c
                  LEFT JOIN locations l ON c.id = l.client_id
                  ORDER BY c.name, l.name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $clients = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $clientId = $row['id'];
            if (!isset($clients[$clientId])) {
                $clients[$clientId] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'contact_email' => $row['contact_email'],
                    'phone' => $row['phone'],
                    'notes' => $row['notes'],
                    'locations' => []
                ];
            }
            
            if ($row['location_id']) {
                $clients[$clientId]['locations'][] = [
                    'id' => $row['location_id'],
                    'name' => $row['location_name'],
                    'address' => $row['location_address']
                ];
            }
        }
        
        return array_values($clients);
    }

    
    public function getClientSummary() {
        $query = "SELECT 
                    c.id,
                    c.name,
                    c.contact_email,
                    c.phone,
                    COUNT(DISTINCT l.id) as total_locations,
                    COUNT(DISTINCT e.id) as total_equipment,
                    MAX(e.created_at) as last_equipment_added
                  FROM clients c
                  LEFT JOIN locations l ON c.id = l.client_id
                  LEFT JOIN equipment e ON l.id = e.location_id
                  GROUP BY c.id
                  ORDER BY c.name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
}
?>