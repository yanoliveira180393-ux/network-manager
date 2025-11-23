<?php
session_start();
require_once 'config/database.php';
require_once 'models/User.php';
require_once 'config/functions.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$message = '';


if ($_POST) {
    $user->name = trim($_POST['name']);
    $user->email = trim($_POST['email']);
    $user->password = $_POST['password'] ?? '';
    $user->role = $_POST['role'];
    $user->status = $_POST['status'];
    
    if ($_POST['action'] == 'create') {
        if ($user->create()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Usuário cadastrado com sucesso!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao cadastrar usuário.</div>';
        }
    }
    elseif ($_POST['action'] == 'update') {
        $user->id = $_POST['id'];
        if ($user->update()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Usuário atualizado com sucesso!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao atualizar usuário.</div>';
        }
    }
}


if (isset($_GET['delete_id'])) {
    $user->id = $_GET['delete_id'];
    try {
        if ($user->delete()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Usuário excluído com sucesso!</div>';
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> ' . $e->getMessage() . '</div>';
    }
}


if ($id && $action == 'edit') {
    $user->id = $id;
    if (!$user->readOne()) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Usuário não encontrado.</div>';
        $action = 'list';
    }
}


$users = $user->read();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Usuários - Network Manager</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'views/header.php'; ?>
    
    <div class="container">
        <!-- Cabeçalho da Página -->
        <div class="page-header">
            <div class="header-title">
                <h1><i class="fas fa-users"></i> Gestão de Usuários</h1>
                <p>Gerencie os usuários do sistema</p>
            </div>
            <div class="header-actions">
                <?php if ($action == 'list'): ?>
                    <a href="?action=create" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Novo Usuário
                    </a>
                <?php else: ?>
                    <a href="users.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php echo $message; ?>

        <!-- FORMULÁRIO DE CRIAÇÃO/EDIÇÃO -->
        <?php if ($action == 'create' || $action == 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas <?php echo $action == 'create' ? 'fa-plus' : 'fa-edit'; ?>"></i>
                        <?php echo $action == 'create' ? 'Cadastrar Novo Usuário' : 'Editar Usuário'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" class="form">
                        <?php if ($action == 'edit'): ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?php echo $user->id; ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="create">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name"><i class="fas fa-user"></i> Nome Completo *</label>
                                <input type="text" id="name" name="name" required 
                                       value="<?php echo $user->name ?? ''; ?>"
                                       placeholder="Digite o nome completo">
                            </div>
                            <div class="form-group">
                                <label for="email"><i class="fas fa-envelope"></i> E-mail *</label>
                                <input type="email" id="email" name="email" required 
                                       value="<?php echo $user->email ?? ''; ?>"
                                       placeholder="exemplo@dominio.com">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="password"><i class="fas fa-lock"></i> Senha <?php echo $action == 'create' ? '*' : ''; ?></label>
                                <div class="password-container">
                                    <input type="password" id="password" name="password" 
                                           <?php echo $action == 'create' ? 'required' : ''; ?>
                                           placeholder="<?php echo $action == 'create' ? 'Digite a senha' : 'Deixe em branco para manter a atual'; ?>"
                                           class="password-input">
                                    <button type="button" class="password-toggle" onclick="togglePassword()">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <?php if ($action == 'edit'): ?>
                                    <small class="text-muted">Deixe em branco para manter a senha atual</small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="role"><i class="fas fa-user-tag"></i> Perfil *</label>
                                <select id="role" name="role" required>
                                    <option value="user" <?php echo ($user->role ?? '') == 'user' ? 'selected' : ''; ?>>Usuário</option>
                                    <option value="admin" <?php echo ($user->role ?? '') == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="status"><i class="fas fa-circle"></i> Status *</label>
                                <select id="status" name="status" required>
                                    <option value="active" <?php echo ($user->status ?? 'active') == 'active' ? 'selected' : ''; ?>>Ativo</option>
                                    <option value="inactive" <?php echo ($user->status ?? '') == 'inactive' ? 'selected' : ''; ?>>Inativo</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> 
                                <?php echo $action == 'create' ? 'Cadastrar Usuário' : 'Atualizar Usuário'; ?>
                            </button>
                            <a href="users.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>

        <!-- LISTAGEM DE USUÁRIOS -->
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Lista de Usuários</h3>
                </div>
                <div class="card-body">
                    <?php if ($users->rowCount() > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Usuário</th>
                                        <th>Perfil</th>
                                        <th>Status</th>
                                        <th>Último Login</th>
                                        <th>Data Cadastro</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $users->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar">
                                                    <i class="fas fa-user-circle"></i>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($row['email']); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $row['role'] == 'admin' ? 'badge-warning' : 'badge-info'; ?>">
                                                <i class="fas <?php echo $row['role'] == 'admin' ? 'fa-shield-alt' : 'fa-user'; ?>"></i>
                                                <?php echo $row['role'] == 'admin' ? 'Administrador' : 'Usuário'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                                <i class="fas fa-circle"></i> 
                                                <?php echo $row['status'] == 'active' ? 'Ativo' : 'Inativo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($row['last_login']): ?>
                                                <small>
                                                    <?php echo date('d/m/Y', strtotime($row['last_login'])); ?>
                                                    <br><?php echo date('H:i', strtotime($row['last_login'])); ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="text-muted">Nunca</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo date('d/m/Y', strtotime($row['created_at'])); ?>
                                                <br><?php echo date('H:i', strtotime($row['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="?action=edit&id=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                                    <a href="?delete_id=<?php echo $row['id']; ?>" 
                                                       class="btn btn-sm btn-danger" 
                                                       title="Excluir"
                                                       onclick="return confirm('Tem certeza que deseja excluir este usuário?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-secondary" disabled title="Não é possível excluir seu próprio usuário">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-users fa-3x"></i>
                            <h3>Nenhum usuário cadastrado</h3>
                            <p>Comece cadastrando o primeiro usuário do sistema.</p>
                            <a href="?action=create" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Cadastrar Primeiro Usuário
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'views/footer.php'; ?>

    <style>
    
    .page-header {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: var(--shadow);
        margin-bottom: 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .page-header .header-title h1 {
        color: var(--secondary);
        margin-bottom: 8px;
        font-size: 1.8rem;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .page-header .header-title p {
        color: var(--gray);
        margin: 0;
        font-size: 1rem;
    }

    .card {
        background: white;
        border-radius: 12px;
        box-shadow: var(--shadow);
        overflow: hidden;
        margin-bottom: 25px;
    }

    .card-header {
        padding: 20px 25px;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: var(--light);
    }

    .card-header h3 {
        color: var(--secondary);
        margin: 0;
        font-size: 1.3rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-body {
        padding: 25px;
    }

    
    .form {
        max-width: 100%;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: var(--secondary);
        font-weight: 500;
        font-size: 0.9rem;
    }

    .form-group label i {
        margin-right: 8px;
        color: var(--primary);
        width: 16px;
        text-align: center;
    }

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid var(--border);
        border-radius: 8px;
        font-size: 0.9rem;
        transition: all 0.2s ease;
        background: white;
    }

    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .form-actions {
        display: flex;
        gap: 12px;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid var(--border);
    }

    
    .password-container {
        position: relative;
        display: flex;
        align-items: center;
    }

    .password-input {
        padding-right: 40px !important;
        width: 100%;
    }

    .password-toggle {
        position: absolute;
        right: 10px;
        background: none;
        border: none;
        color: var(--gray);
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        transition: color 0.2s ease;
    }

    .password-toggle:hover {
        color: var(--primary);
        background: var(--light);
    }

    .text-muted {
        color: var(--gray);
        font-size: 0.8rem;
        margin-top: 5px;
        display: block;
    }

    
    .table-responsive {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.875rem;
    }

    .data-table th {
        background: var(--light);
        padding: 15px 12px;
        text-align: left;
        font-weight: 600;
        color: var(--secondary);
        border-bottom: 2px solid var(--border);
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .data-table td {
        padding: 15px 12px;
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }

    .data-table tr:hover {
        background: #fafafa;
    }

    .data-table tr:last-child td {
        border-bottom: none;
    }

    
    .user-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        background: var(--light);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 1.2rem;
    }

    
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1;
    }

    .badge-info {
        background: #dbeafe;
        color: #1e40af;
    }

    .badge-warning {
        background: #fef3c7;
        color: #92400e;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1;
    }

    .status-active {
        background: #d1fae5;
        color: #065f46;
    }

    .status-inactive {
        background: #fef2f2;
        color: #dc2626;
    }

    
    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }

    .action-buttons .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 8px;
        border: none;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 500;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        gap: 4px;
        line-height: 1;
        min-width: 32px;
        height: 30px;
    }

    
    .empty-state {
        text-align: center;
        padding: 50px 30px;
        color: var(--gray);
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 20px;
        color: var(--border);
    }

    .empty-state h3 {
        margin-bottom: 10px;
        color: var(--secondary);
        font-size: 1.3rem;
    }

    .empty-state p {
        margin-bottom: 25px;
        font-size: 0.95rem;
    }

    
    .alert {
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.875rem;
    }

    .alert-error {
        background: #fef2f2;
        border: 1px solid var(--danger);
        color: var(--danger);
    }

    .alert-success {
        background: #f0fdf4;
        border: 1px solid var(--success);
        color: var(--success);
    }

    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
            padding: 20px;
        }
        
        .header-actions {
            width: 100%;
            justify-content: flex-start;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 0;
        }
        
        .data-table {
            font-size: 0.8rem;
        }
        
        .action-buttons {
            justify-content: center;
        }
        
        .card-header {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }
        
        .user-info {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }
        
        .user-avatar {
            align-self: flex-start;
        }
    }

    @media (max-width: 480px) {
        .container {
            padding: 15px;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .form-actions {
            flex-direction: column;
        }
        
        .action-buttons {
            flex-direction: column;
            align-items: stretch;
        }
        
        .action-buttons .btn {
            justify-content: center;
        }
    }
    </style>

    <script>
    
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleButton = document.querySelector('.password-toggle i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleButton.className = 'fas fa-eye-slash';
        } else {
            passwordInput.type = 'password';
            toggleButton.className = 'fas fa-eye';
        }
    }

    
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const password = document.getElementById('password');
                const email = document.getElementById('email');
                
                
                if (email && !isValidEmail(email.value)) {
                    e.preventDefault();
                    email.style.borderColor = 'var(--danger)';
                    alert('Por favor, insira um email válido.');
                    return;
                }
                
                
                const isCreate = document.querySelector('input[name="action"][value="create"]');
                if (isCreate && password && password.value.length < 6) {
                    e.preventDefault();
                    password.style.borderColor = 'var(--danger)';
                    alert('A senha deve ter pelo menos 6 caracteres.');
                    return;
                }
            });
        }

        function isValidEmail(email) {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailPattern.test(email);
        }
    });
    </script>
</body>
</html>