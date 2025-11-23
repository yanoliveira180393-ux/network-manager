<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';
require_once 'models/User.php';

$database = new Database();
$db = $database->getConnection();

$error = '';

if ($_POST) {
    $user = new User($db);
    $user->email = $_POST['email'];
    $user->password = $_POST['password'];
    
    if ($user->login()) {
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_name'] = $user->name;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user_role'] = $user->role;
        
        logActivity('LOGIN', 'Usuário fez login no sistema');
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Email ou senha inválidos!";
        logActivity('LOGIN_FAILED', 'Tentativa de login com email: ' . $_POST['email']);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Network Manager - Login</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-network-wired login-icon"></i>
                <h1>Network Manager</h1>
                <p>Sistema de Gerenciamento de Redes</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> E-mail
                    </label>
                    <input type="email" id="email" name="email" required 
                           placeholder="seu@email.com" value="<?php echo $_POST['email'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Senha
                    </label>
                    <input type="password" id="password" name="password" required 
                           placeholder="Sua senha">
                </div>
                
                <button type="submit" class="btn btn-primary btn-login">
                    <i class="fas fa-sign-in-alt"></i> Entrar
                </button>
            </form>
            
            <div class="login-footer">
                <p><strong>Bem Vindo</strong><br>
            </div>
        </div>
    </div>
</body>
</html>