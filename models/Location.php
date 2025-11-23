<?php
// models/Location.php
class Location {
    private $conn;
    private $table = "locations";

    public $id;
    public $client_id;
    public $name;
    public $address;
    public $description;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // CREATE - Cadastrar novo local
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  SET client_id = :client_id,
                      name = :name,
                      address = :address,
                      description = :description,
                      created_at = NOW(),
                      updated_at = NOW()";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":client_id", $this->client_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":description", $this->description);

        try {
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
        } catch (PDOException $exception) {
            error_log("Erro ao criar local: " . $exception->getMessage());
        }
        return false;
    }

    // READ BY CLIENT - Ler locais por cliente
    public function readByClient($client_id) {
        $query = "SELECT l.*, c.name as client_name 
                  FROM " . $this->table . " l 
                  LEFT JOIN clients c ON l.client_id = c.id 
                  WHERE l.client_id = ? 
                  ORDER BY l.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $client_id);
        $stmt->execute();
        
        return $stmt;
    }

    // READ ALL - Ler todos os locais
    public function readAll() {
        $query = "SELECT l.*, c.name as client_name 
                  FROM " . $this->table . " l 
                  LEFT JOIN clients c ON l.client_id = c.id 
                  ORDER BY l.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    // READ ONE - Ler um local específico
    public function readOne() {
        $query = "SELECT l.*, c.name as client_name 
                  FROM " . $this->table . " l 
                  LEFT JOIN clients c ON l.client_id = c.id 
                  WHERE l.id = ? 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->client_id = $row['client_id'];
            $this->name = $row['name'];
            $this->address = $row['address'];
            $this->description = $row['description'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row; // Retorna também o client_name
        }
        return false;
    }

    // UPDATE - Atualizar local
    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET name = :name,
                      address = :address,
                      description = :description,
                      updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":id", $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao atualizar local: " . $exception->getMessage());
            return false;
        }
    }

    // DELETE - Excluir local
    public function delete() {
        // Verificar se existem equipamentos vinculados
        $check_query = "SELECT COUNT(*) as count FROM equipment WHERE location_id = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(1, $this->id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($result['count'] > 0) {
            throw new Exception("Não é possível excluir o local pois existem equipamentos vinculados a ele.");
        }

        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao excluir local: " . $exception->getMessage());
            return false;
        }
    }

    // GET COUNT - Contar total de locais
    public function getCount() {
        $query = "SELECT COUNT(*) as count FROM " . $this->table;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }

    // GET COUNT BY CLIENT - Contar locais por cliente
    public function getCountByClient() {
        $query = "SELECT COUNT(*) as count FROM " . $this->table . " WHERE client_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->client_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }

    // GET EQUIPMENT COUNT - Contar equipamentos no local
    public function getEquipmentCount() {
        $query = "SELECT COUNT(*) as count FROM equipment WHERE location_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }

    // GET LOCATIONS WITH EQUIPMENT COUNT - Locais com contagem de equipamentos
    public function getLocationsWithEquipmentCount($client_id = null) {
        $query = "SELECT l.*, 
                         c.name as client_name,
                         COUNT(e.id) as equipment_count
                  FROM " . $this->table . " l
                  LEFT JOIN clients c ON l.client_id = c.id
                  LEFT JOIN equipment e ON l.id = e.location_id";
        
        if ($client_id) {
            $query .= " WHERE l.client_id = ?";
        }
        
        $query .= " GROUP BY l.id ORDER BY l.name";
        
        $stmt = $this->conn->prepare($query);
        if ($client_id) {
            $stmt->bindParam(1, $client_id);
        }
        $stmt->execute();
        
        return $stmt;
    }

    // VALIDATE - Validar dados do local
    public function validate() {
        $errors = [];

        if (empty($this->name)) {
            $errors[] = "Nome do local é obrigatório.";
        }

        if (empty($this->client_id)) {
            $errors[] = "Cliente é obrigatório.";
        }

        if (strlen($this->name) < 2) {
            $errors[] = "Nome do local deve ter pelo menos 2 caracteres.";
        }

        return $errors;
    }

    // SEARCH - Buscar locais
    public function search($keywords) {
        $query = "SELECT l.*, c.name as client_name 
                  FROM " . $this->table . " l 
                  LEFT JOIN clients c ON l.client_id = c.id 
                  WHERE l.name LIKE :keywords 
                     OR l.address LIKE :keywords 
                     OR l.description LIKE :keywords 
                     OR c.name LIKE :keywords 
                  ORDER BY l.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        $keywords = "%{$keywords}%";
        $stmt->bindParam(":keywords", $keywords);
        $stmt->execute();
        
        return $stmt;
    }
}
?>