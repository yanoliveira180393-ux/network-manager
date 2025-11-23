<?php
// models/Equipment.php - VERSÃO COMPLETA E CORRIGIDA
class Equipment {
    private $conn;
    private $table = "equipment";

    public $id;
    public $location_id;
    public $type;
    public $hostname;
    public $ip_address;
    public $subnet_mask;
    public $gateway;
    public $username;
    public $password;
    public $notes;
    public $status;
    public $model;
    public $serial_number;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // CREATE - Cadastrar novo equipamento
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  SET location_id = :location_id,
                      type = :type,
                      hostname = :hostname,
                      ip_address = :ip_address,
                      subnet_mask = :subnet_mask,
                      gateway = :gateway,
                      username = :username,
                      password = :password,
                      notes = :notes,
                      status = :status,
                      model = :model,
                      serial_number = :serial_number,
                      created_at = NOW()";
        
        $stmt = $this->conn->prepare($query);

        // Usar criptografia simples (base64)
        $encrypted_password = base64_encode($this->password);

        $stmt->bindParam(":location_id", $this->location_id);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":hostname", $this->hostname);
        $stmt->bindParam(":ip_address", $this->ip_address);
        $stmt->bindParam(":subnet_mask", $this->subnet_mask);
        $stmt->bindParam(":gateway", $this->gateway);
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":password", $encrypted_password);
        $stmt->bindParam(":notes", $this->notes);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":model", $this->model);
        $stmt->bindParam(":serial_number", $this->serial_number);

        try {
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
        } catch (PDOException $exception) {
            error_log("Erro ao criar equipamento: " . $exception->getMessage());
        }
        return false;
    }

    // READ ALL - Ler todos os equipamentos
    public function readAll() {
        $query = "SELECT e.*, 
                         l.name as location_name,
                         l.address as location_address,
                         c.name as client_name,
                         c.id as client_id
                  FROM " . $this->table . " e
                  LEFT JOIN locations l ON e.location_id = l.id
                  LEFT JOIN clients c ON l.client_id = c.id
                  ORDER BY e.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    // READ BY LOCATION - Ler equipamentos por local
    public function readByLocation($location_id) {
        $query = "SELECT e.*, 
                         l.name as location_name,
                         c.name as client_name
                  FROM " . $this->table . " e
                  LEFT JOIN locations l ON e.location_id = l.id
                  LEFT JOIN clients c ON l.client_id = c.id
                  WHERE e.location_id = ?
                  ORDER BY e.type, e.hostname";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $location_id);
        $stmt->execute();
        
        return $stmt;
    }

    // READ ONE - Ler um equipamento específico
    public function readOne() {
        $query = "SELECT e.*, 
                         l.name as location_name,
                         l.address as location_address,
                         c.name as client_name,
                         c.id as client_id
                  FROM " . $this->table . " e
                  LEFT JOIN locations l ON e.location_id = l.id
                  LEFT JOIN clients c ON l.client_id = c.id
                  WHERE e.id = ? 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->location_id = $row['location_id'];
            $this->type = $row['type'];
            $this->hostname = $row['hostname'];
            $this->ip_address = $row['ip_address'];
            $this->subnet_mask = $row['subnet_mask'];
            $this->gateway = $row['gateway'];
            $this->username = $row['username'];
            $this->password = base64_decode($row['password']); // Descriptografar
            $this->notes = $row['notes'];
            $this->status = $row['status'];
            $this->model = $row['model'];
            $this->serial_number = $row['serial_number'];
            $this->created_at = $row['created_at'];
            return $row; // Retorna também os dados relacionados
        }
        return false;
    }

    // UPDATE - Atualizar equipamento
    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET location_id = :location_id,
                      type = :type,
                      hostname = :hostname,
                      ip_address = :ip_address,
                      subnet_mask = :subnet_mask,
                      gateway = :gateway,
                      username = :username,
                      password = :password,
                      notes = :notes,
                      status = :status,
                      model = :model,
                      serial_number = :serial_number
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        // Criptografar senha se foi alterada
        $password = $this->password;
        if (!empty($this->password)) {
            $password = base64_encode($this->password);
        } else {
            // Manter a senha atual se não foi alterada
            $current = $this->getCurrentPassword();
            $password = $current['password'];
        }

        $stmt->bindParam(":location_id", $this->location_id);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":hostname", $this->hostname);
        $stmt->bindParam(":ip_address", $this->ip_address);
        $stmt->bindParam(":subnet_mask", $this->subnet_mask);
        $stmt->bindParam(":gateway", $this->gateway);
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":password", $password);
        $stmt->bindParam(":notes", $this->notes);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":model", $this->model);
        $stmt->bindParam(":serial_number", $this->serial_number);
        $stmt->bindParam(":id", $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao atualizar equipamento: " . $exception->getMessage());
            return false;
        }
    }

    // DELETE - Excluir equipamento
    public function delete() {
        // Verificar se existem conexões vinculadas
        $check_query = "SELECT COUNT(*) as count FROM connections 
                       WHERE source_equipment_id = ? OR target_equipment_id = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(1, $this->id);
        $check_stmt->bindParam(2, $this->id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($result['count'] > 0) {
            throw new Exception("Não é possível excluir o equipamento pois existem conexões vinculadas a ele.");
        }

        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao excluir equipamento: " . $exception->getMessage());
            return false;
        }
    }

    // GET COUNT - Contar total de equipamentos
    public function getCount() {
        $query = "SELECT COUNT(*) as count FROM " . $this->table;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }

    // GET COUNT BY TYPE - Contar equipamentos por tipo
    public function getCountByType() {
        $query = "SELECT type, COUNT(*) as count FROM " . $this->table . " GROUP BY type";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $types = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $types[] = [
                'type' => $row['type'],
                'count' => $row['count'],
                'icon' => $this->getTypeIcon($row['type'])
            ];
        }
        return $types;
    }

    // GET LATEST - Últimos equipamentos
    public function getLatest($limit = 5) {
        $query = "SELECT e.*, 
                         l.name as location_name,
                         c.name as client_name
                  FROM " . $this->table . " e
                  LEFT JOIN locations l ON e.location_id = l.id
                  LEFT JOIN clients c ON l.client_id = c.id
                  ORDER BY e.created_at DESC 
                  LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt;
    }

    // GET BY STATUS - Equipamentos por status
    public function getByStatus($status) {
        $query = "SELECT e.*, 
                         l.name as location_name,
                         c.name as client_name
                  FROM " . $this->table . " e
                  LEFT JOIN locations l ON e.location_id = l.id
                  LEFT JOIN clients c ON l.client_id = c.id
                  WHERE e.status = ?
                  ORDER BY e.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $status);
        $stmt->execute();
        
        return $stmt;
    }

    // SEARCH - Buscar equipamentos
    public function search($keywords) {
        $query = "SELECT e.*, 
                         l.name as location_name,
                         c.name as client_name
                  FROM " . $this->table . " e
                  LEFT JOIN locations l ON e.location_id = l.id
                  LEFT JOIN clients c ON l.client_id = c.id
                  WHERE e.hostname LIKE :keywords 
                     OR e.ip_address LIKE :keywords 
                     OR e.model LIKE :keywords 
                     OR e.serial_number LIKE :keywords 
                     OR l.name LIKE :keywords 
                     OR c.name LIKE :keywords 
                  ORDER BY e.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        $keywords = "%{$keywords}%";
        $stmt->bindParam(":keywords", $keywords);
        $stmt->execute();
        
        return $stmt;
    }

    // VALIDATE - Validar dados do equipamento
    public function validate() {
        $errors = [];

        if (empty($this->hostname)) {
            $errors[] = "Hostname é obrigatório.";
        }

        if (empty($this->ip_address)) {
            $errors[] = "Endereço IP é obrigatório.";
        } elseif (!filter_var($this->ip_address, FILTER_VALIDATE_IP)) {
            $errors[] = "Endereço IP inválido.";
        }

        if (empty($this->subnet_mask)) {
            $errors[] = "Máscara de sub-rede é obrigatória.";
        }

        if (empty($this->username)) {
            $errors[] = "Usuário é obrigatório.";
        }

        if (empty($this->location_id)) {
            $errors[] = "Local é obrigatório.";
        }

        if (empty($this->type)) {
            $errors[] = "Tipo de equipamento é obrigatório.";
        }

        return $errors;
    }

    // GET TYPE ICON - Ícone para cada tipo de equipamento
    public function getTypeIcon($type) {
        $icons = [
            'router' => 'fa-router',
            'switch' => 'fa-network-wired',
            'hub' => 'fa-hubspot',
            'access_point' => 'fa-wifi',
            'server' => 'fa-server',
            'firewall' => 'fa-shield-alt'
        ];
        return $icons[$type] ?? 'fa-desktop';
    }

    // GET NODE COLOR - Cor para visualização da rede
    public function getNodeColor($type) {
        $colors = [
            'router' => '#3498db',      // Azul
            'switch' => '#2ecc71',      // Verde
            'hub' => '#1abc9c',         // Turquesa
            'access_point' => '#f39c12', // Laranja
            'server' => '#e74c3c',      // Vermelho
            'firewall' => '#9b59b6'     // Roxo
        ];
        return $colors[$type] ?? '#95a5a6'; // Cinza padrão
    }

    // GET CURRENT PASSWORD - Obter senha atual (criptografada)
    private function getCurrentPassword() {
        $query = "SELECT password FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // PING EQUIPMENT - Verificar se equipamento está respondendo
    public function ping() {
        if (!filter_var($this->ip_address, FILTER_VALIDATE_IP)) {
            return false;
        }

        $pingresult = exec("ping -c 1 " . $this->ip_address, $outcome, $status);
        return $status === 0;
    }

    // GET EQUIPMENT CONNECTIONS - Conexões do equipamento
    public function getConnections() {
        $query = "SELECT c.*,
                         se.hostname as source_hostname,
                         se.ip_address as source_ip,
                         te.hostname as target_hostname,
                         te.ip_address as target_ip
                  FROM connections c
                  LEFT JOIN equipment se ON c.source_equipment_id = se.id
                  LEFT JOIN equipment te ON c.target_equipment_id = te.id
                  WHERE c.source_equipment_id = ? OR c.target_equipment_id = ?
                  ORDER BY c.connection_type";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->bindParam(2, $this->id);
        $stmt->execute();
        
        return $stmt;
    }

    // VERIFY UNIQUE HOSTNAME - Verificar se hostname é único no local
    public function verifyUniqueHostname() {
        $query = "SELECT id FROM " . $this->table . " 
                  WHERE hostname = ? AND location_id = ?";
        if ($this->id) {
            $query .= " AND id != ?";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->hostname);
        $stmt->bindParam(2, $this->location_id);
        if ($this->id) {
            $stmt->bindParam(3, $this->id);
        }
        $stmt->execute();
        
        return $stmt->rowCount() === 0;
    }

    // GET EQUIPMENT STATS - Estatísticas dos equipamentos
    public function getEquipmentStats() {
        $stats = [
            'total' => $this->getCount(),
            'by_type' => $this->getCountByType(),
            'by_status' => $this->getStatusStats()
        ];
        
        return $stats;
    }

    // GET STATUS STATS - Estatísticas por status
    private function getStatusStats() {
        $query = "SELECT status, COUNT(*) as count FROM " . $this->table . " GROUP BY status";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $stats = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['status']] = $row['count'];
        }
        return $stats;
    }
}
?>