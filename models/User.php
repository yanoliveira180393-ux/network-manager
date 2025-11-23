<?php
// models/User.php - VERSÃO ATUALIZADA
class User {
    private $conn;
    private $table = "users";

    public $id;
    public $name;
    public $email;
    public $password;
    public $role;
    public $status;
    public $last_login;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // LOGIN - com registro de último login
    public function login() {
        $query = "SELECT id, name, email, password, role, status, last_login, created_at 
                  FROM " . $this->table . " 
                  WHERE email = ? AND status = 'active'
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->email);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($this->password, $row['password'])) {
                // Atualizar último login
                $this->updateLastLogin($row['id']);
                
                $this->id = $row['id'];
                $this->name = $row['name'];
                $this->email = $row['email'];
                $this->role = $row['role'];
                $this->status = $row['status'];
                $this->last_login = $row['last_login'];
                $this->created_at = $row['created_at'];
                return true;
            }
        }
        return false;
    }

    // UPDATE LAST LOGIN
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table . " SET last_login = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->execute();
    }

    // CREATE - Cadastrar novo usuário
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  SET name = :name, 
                      email = :email, 
                      password = :password,
                      role = :role,
                      status = :status,
                      created_at = NOW()";
        
        $stmt = $this->conn->prepare($query);

        $this->password = password_hash($this->password, PASSWORD_DEFAULT);

        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":status", $this->status);

        try {
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
        } catch (PDOException $exception) {
            error_log("Erro ao criar usuário: " . $exception->getMessage());
        }
        return false;
    }

    // READ ALL - Listar todos os usuários
    public function read() {
        $query = "SELECT id, name, email, role, status, last_login, created_at 
                  FROM " . $this->table . " 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    // READ ONE - Ler um usuário específico
    public function readOne() {
        $query = "SELECT id, name, email, role, status, last_login, created_at, updated_at 
                  FROM " . $this->table . " 
                  WHERE id = ? 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->name = $row['name'];
            $this->email = $row['email'];
            $this->role = $row['role'];
            $this->status = $row['status'];
            $this->last_login = $row['last_login'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        return false;
    }

    // UPDATE - Atualizar usuário
    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET name = :name,
                      email = :email,
                      role = :role,
                      status = :status";
        
        // Adicionar password apenas se foi fornecido
        if (!empty($this->password)) {
            $query .= ", password = :password";
        }
        
        $query .= " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        if (!empty($this->password)) {
            $this->password = password_hash($this->password, PASSWORD_DEFAULT);
            $stmt->bindParam(":password", $this->password);
        }

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao atualizar usuário: " . $exception->getMessage());
            return false;
        }
    }

    // DELETE - Excluir usuário (não excluir a si mesmo)
    public function delete() {
        // Não permitir excluir a si mesmo
        if ($this->id == $_SESSION['user_id']) {
            throw new Exception("Você não pode excluir sua própria conta.");
        }

        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        try {
            return $stmt->execute();
        } catch (PDOException $exception) {
            error_log("Erro ao excluir usuário: " . $exception->getMessage());
            return false;
        }
    }

    // EMAIL EXISTS - Verificar se email já existe (exceto para o próprio usuário)
    public function emailExists($exclude_id = null) {
        $query = "SELECT id FROM " . $this->table . " WHERE email = ?";
        
        if ($exclude_id) {
            $query .= " AND id != ?";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->email);
        
        if ($exclude_id) {
            $stmt->bindParam(2, $exclude_id);
        }
        
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // GET USER COUNT
    public function getCount() {
        $query = "SELECT COUNT(*) as count FROM " . $this->table;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }

    // GET USERS BY ROLE
    public function getByRole($role) {
        $query = "SELECT id, name, email, role, status, last_login 
                  FROM " . $this->table . " 
                  WHERE role = ? 
                  ORDER BY name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $role);
        $stmt->execute();
        
        return $stmt;
    }

    // VALIDATE USER DATA
    public function validate($is_update = false) {
        $errors = [];

        if (empty($this->name)) {
            $errors[] = "Nome é obrigatório.";
        }

        if (empty($this->email)) {
            $errors[] = "E-mail é obrigatório.";
        } elseif (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "E-mail inválido.";
        }

        if (!$is_update && empty($this->password)) {
            $errors[] = "Senha é obrigatória para novo usuário.";
        }

        if ($this->password && strlen($this->password) < 6) {
            $errors[] = "Senha deve ter pelo menos 6 caracteres.";
        }

        if (empty($this->role)) {
            $errors[] = "Perfil é obrigatório.";
        }

        return $errors;
    }

    // GET ROLE LABEL
    public function getRoleLabel($role = null) {
        $role = $role ?: $this->role;
        $labels = [
            'admin' => 'Administrador',
            'user' => 'Usuário',
            'viewer' => 'Visualizador'
        ];
        return $labels[$role] ?? 'Desconhecido';
    }

    // GET STATUS LABEL
    public function getStatusLabel($status = null) {
        $status = $status ?: $this->status;
        $labels = [
            'active' => 'Ativo',
            'inactive' => 'Inativo',
            'suspended' => 'Suspenso'
        ];
        return $labels[$status] ?? 'Desconhecido';
    }
}
?>