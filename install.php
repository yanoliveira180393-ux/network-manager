<?php

session_start();


$config_file = 'config/database.php';
$sql_file = 'sql/install.sql';
$required_extensions = ['pdo', 'pdo_mysql', 'json'];
$required_permissions = ['config/' => 0755, 'uploads/' => 0755];


$steps = [
    'welcome' => 'Bem-vindo',
    'requirements' => 'Verificação de Requisitos',
    'database' => 'Configuração do Banco de Dados',
    'installation' => 'Instalação',
    'complete' => 'Concluído'
];

$current_step = $_GET['step'] ?? 'welcome';
$error = '';
$success = '';


if ($_POST && $current_step == 'database') {
    $db_host = $_POST['db_host'] ?? 'localhost';
    $db_name = $_POST['db_name'] ?? 'network_manager';
    $db_user = $_POST['db_user'] ?? 'root';
    $db_pass = $_POST['db_pass'] ?? '';
    $admin_email = $_POST['admin_email'] ?? 'admin@network.com';
    $admin_password = $_POST['admin_password'] ?? 'password';
    

    if (empty($db_host) || empty($db_name) || empty($db_user)) {
        $error = "Todos os campos de banco de dados são obrigatórios!";
    } elseif (empty($admin_email) || empty($admin_password)) {
        $error = "Email e senha do administrador são obrigatórios!";
    } else {

        try {
            $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            

            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
            $pdo->exec("USE `$db_name`");
            

            $_SESSION['install_config'] = [
                'db_host' => $db_host,
                'db_name' => $db_name,
                'db_user' => $db_user,
                'db_pass' => $db_pass,
                'admin_email' => $admin_email,
                'admin_password' => $admin_password
            ];
            
            header("Location: install.php?step=installation");
            exit();
            
        } catch (PDOException $e) {
            $error = "Erro de conexão com o banco de dados: " . $e->getMessage();
        }
    }
}


if ($current_step == 'installation' && isset($_SESSION['install_config'])) {
    $config = $_SESSION['install_config'];
    
    try {
  
        $pdo = new PDO(
            "mysql:host={$config['db_host']};dbname={$config['db_name']}", 
            $config['db_user'], 
            $config['db_pass']
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
     
        $sql = file_get_contents($sql_file);
        if ($sql === false) {
            throw new Exception("Não foi possível ler o arquivo SQL: $sql_file");
        }
        
     
        $queries = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($queries as $query) {
            if (!empty($query)) {
                $pdo->exec($query);
            }
        }
        
 
        $hashed_password = password_hash($config['admin_password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password, role, status, created_at) 
            VALUES ('Administrador', ?, ?, 'admin', 'active', NOW())
        ");
        $stmt->execute([$config['admin_email'], $hashed_password]);
        
   
        $config_content = "<?php\n";
        $config_content .= "class Database {\n";
        $config_content .= "    private \$host = '{$config['db_host']}';\n";
        $config_content .= "    private \$db_name = '{$config['db_name']}';\n";
        $config_content .= "    private \$username = '{$config['db_user']}';\n";
        $config_content .= "    private \$password = '{$config['db_pass']}';\n";
        $config_content .= "    public \$conn;\n\n";
        $config_content .= "    public function getConnection() {\n";
        $config_content .= "        \$this->conn = null;\n";
        $config_content .= "        try {\n";
        $config_content .= "            \$this->conn = new PDO(\n";
        $config_content .= "                'mysql:host=' . \$this->host . ';dbname=' . \$this->db_name,\n";
        $config_content .= "                \$this->username,\n";
        $config_content .= "                \$this->password\n";
        $config_content .= "            );\n";
        $config_content .= "            \$this->conn->exec('set names utf8');\n";
        $config_content .= "        } catch(PDOException \$exception) {\n";
        $config_content .= "            echo 'Erro de conexão: ' . \$exception->getMessage();\n";
        $config_content .= "        }\n";
        $config_content .= "        return \$this->conn;\n";
        $config_content .= "    }\n";
        $config_content .= "}\n";
        $config_content .= "?>";
        
        if (file_put_contents($config_file, $config_content) === false) {
            throw new Exception("Não foi possível criar o arquivo de configuração: $config_file");
        }

        file_put_contents('config/installed', '1');
        
        $success = "Instalação concluída com sucesso!";
        
    } catch (Exception $e) {
        $error = "Erro durante a instalação: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador - Network Manager</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .install-container {
            max-width: 800px;
            margin: 50px auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .install-header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .install-header h1 {
            margin: 0 0 10px 0;
            font-size: 2rem;
        }

        .install-header p {
            margin: 0;
            opacity: 0.9;
        }

        .install-steps {
            display: flex;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .step {
            flex: 1;
            text-align: center;
            padding: 15px;
            font-weight: 500;
            color: #64748b;
            border-bottom: 3px solid transparent;
        }

        .step.active {
            color: #2563eb;
            border-bottom-color: #2563eb;
            background: white;
        }

        .step.completed {
            color: #059669;
        }

        .install-content {
            padding: 40px;
        }

        .requirements-list {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .requirement {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .requirement:last-child {
            border-bottom: none;
        }

        .requirement-status {
            font-weight: 600;
        }

        .status-ok {
            color: #059669;
        }

        .status-error {
            color: #dc2626;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .install-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-success {
            background: #059669;
            color: white;
        }

        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #059669;
        }

        .welcome-content {
            text-align: center;
            padding: 20px 0;
        }

        .welcome-content i {
            font-size: 4rem;
            color: #2563eb;
            margin-bottom: 20px;
        }

        .complete-content {
            text-align: center;
            padding: 20px 0;
        }

        .complete-content i {
            font-size: 4rem;
            color: #059669;
            margin-bottom: 20px;
        }

        .credentials {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }
    </style>
</head>
<body class="login-body">
    <div class="install-container">
        <!-- Cabeçalho -->
        <div class="install-header">
            <h1><i class="fas fa-network-wired"></i> Network Manager</h1>
            <p>Sistema de Gerenciamento de Redes - Instalador</p>
        </div>

        <!-- Etapas -->
        <div class="install-steps">
            <?php foreach ($steps as $key => $name): ?>
                <div class="step <?php 
                    echo $key == $current_step ? 'active' : '';
                    echo array_search($current_step, array_keys($steps)) > array_search($key, array_keys($steps)) ? ' completed' : '';
                ?>">
                    <i class="fas <?php 
                        echo $key == $current_step ? 'fa-circle' : 
                            (array_search($current_step, array_keys($steps)) > array_search($key, array_keys($steps)) ? 'fa-check-circle' : 'fa-circle'); 
                    ?>"></i>
                    <?php echo $name; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Conteúdo -->
        <div class="install-content">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <!-- Etapa 1: Bem-vindo -->
            <?php if ($current_step == 'welcome'): ?>
                <div class="welcome-content">
                    <i class="fas fa-network-wired"></i>
                    <h2>Bem-vindo ao Network Manager</h2>
                    <p>Este instalador irá guiá-lo através do processo de configuração do sistema.</p>
                    <p>Antes de começar, certifique-se de ter:</p>
                    
                    <div class="requirements-list">
                        <div class="requirement">
                            <span>Servidor web (Apache/Nginx)</span>
                        </div>
                        <div class="requirement">
                            <span>PHP 7.4 ou superior</span>
                        </div>
                        <div class="requirement">
                            <span>MySQL 5.7 ou superior</span>
                        </div>
                        <div class="requirement">
                            <span>Conexão com banco de dados</span>
                        </div>
                    </div>

                    <div class="install-actions">
                        <div></div> <!-- Espaço vazio para alinhar -->
                        <a href="install.php?step=requirements" class="btn btn-primary">
                            Continuar <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

            <!-- Etapa 2: Verificação de Requisitos -->
            <?php elseif ($current_step == 'requirements'): ?>
                <h2>Verificação de Requisitos</h2>
                
                <div class="requirements-list">
                    <?php
                    // Verificar versão do PHP
                    $php_version = phpversion();
                    $php_ok = version_compare($php_version, '7.4.0', '>=');
                    ?>
                    <div class="requirement">
                        <span>PHP 7.4+ (Atual: <?php echo $php_version; ?>)</span>
                        <span class="requirement-status <?php echo $php_ok ? 'status-ok' : 'status-error'; ?>">
                            <?php echo $php_ok ? '✓ OK' : '✗ FALHA'; ?>
                        </span>
                    </div>

                    <?php
                    // Verificar extensões
                    foreach ($required_extensions as $ext) {
                        $ext_ok = extension_loaded($ext);
                    ?>
                    <div class="requirement">
                        <span>Extensão PHP: <?php echo $ext; ?></span>
                        <span class="requirement-status <?php echo $ext_ok ? 'status-ok' : 'status-error'; ?>">
                            <?php echo $ext_ok ? '✓ OK' : '✗ FALHA'; ?>
                        </span>
                    </div>
                    <?php } ?>

                    <?php
                    // Verificar permissões de arquivos
                    foreach ($required_permissions as $file => $perm) {
                        $file_exists = file_exists($file);
                        $is_writable = is_writable($file);
                    ?>
                    <div class="requirement">
                        <span>Permissão: <?php echo $file; ?></span>
                        <span class="requirement-status <?php echo $is_writable ? 'status-ok' : 'status-error'; ?>">
                            <?php echo $is_writable ? '✓ Gravável' : '✗ Não gravável'; ?>
                        </span>
                    </div>
                    <?php } ?>
                </div>

                <div class="install-actions">
                    <a href="install.php?step=welcome" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                    <a href="install.php?step=database" class="btn btn-primary">
                        Continuar <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

            <!-- Etapa 3: Configuração do Banco de Dados -->
            <?php elseif ($current_step == 'database'): ?>
                <h2>Configuração do Banco de Dados</h2>
                <p>Preencha os dados de conexão com o banco de dados MySQL:</p>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="db_host">Host do Banco de Dados</label>
                            <input type="text" id="db_host" name="db_host" value="localhost" required>
                        </div>
                        <div class="form-group">
                            <label for="db_name">Nome do Banco de Dados</label>
                            <input type="text" id="db_name" name="db_name" value="network_manager" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="db_user">Usuário do Banco</label>
                            <input type="text" id="db_user" name="db_user" value="root" required>
                        </div>
                        <div class="form-group">
                            <label for="db_pass">Senha do Banco</label>
                            <input type="password" id="db_pass" name="db_pass">
                        </div>
                    </div>

                    <h3 style="margin-top: 30px; margin-bottom: 20px;">Conta Administrativa</h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="admin_email">Email do Administrador</label>
                            <input type="email" id="admin_email" name="admin_email" value="admin@network.com" required>
                        </div>
                        <div class="form-group">
                            <label for="admin_password">Senha do Administrador</label>
                            <input type="password" id="admin_password" name="admin_password" value="password" required>
                        </div>
                    </div>

                    <div class="install-actions">
                        <a href="install.php?step=requirements" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            Continuar <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>

            <!-- Etapa 4: Instalação -->
            <?php elseif ($current_step == 'installation'): ?>
                <h2>Instalando o Sistema</h2>
                <p>Por favor, aguarde enquanto o sistema é instalado...</p>

                <?php if ($success): ?>
                    <script>
                        setTimeout(function() {
                            window.location.href = 'install.php?step=complete';
                        }, 2000);
                    </script>
                    <div style="text-align: center; padding: 20px;">
                        <i class="fas fa-spinner fa-spin fa-2x" style="color: #2563eb;"></i>
                        <p>Redirecionando...</p>
                    </div>
                <?php endif; ?>

            <!-- Etapa 5: Concluído -->
            <?php elseif ($current_step == 'complete'): ?>
                <div class="complete-content">
                    <i class="fas fa-check-circle"></i>
                    <h2>Instalação Concluída!</h2>
                    <p>O Network Manager foi instalado com sucesso em seu servidor.</p>

                    <?php if (isset($_SESSION['install_config'])): ?>
                    <div class="credentials">
                        <h4>Credenciais de Acesso:</h4>
                        <p><strong>Email:</strong> <?php echo $_SESSION['install_config']['admin_email']; ?></p>
                        <p><strong>Senha:</strong> <?php echo $_SESSION['install_config']['admin_password']; ?></p>
                    </div>
                    <?php 
                    unset($_SESSION['install_config']);
                    endif; ?>

                    <div class="install-actions" style="justify-content: center;">
                        <a href="index.php" class="btn btn-success">
                            <i class="fas fa-rocket"></i> Acessar o Sistema
                        </a>
                    </div>

                    <p style="margin-top: 20px; font-size: 12px; color: #6b7280;">
                        <strong>Importante:</strong> Por segurança, exclua o arquivo install.php do servidor.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>