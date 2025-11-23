<?php
session_start();
require_once 'config/database.php';
require_once 'models/Client.php';
require_once 'models/Location.php';
require_once 'config/functions.php';
checkAuth();

$database = new Database();
$db = $database->getConnection();

$client = new Client($db);
$location = new Location($db);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$message = '';

// Processar formulários
if ($_POST) {
    $client->name = sanitize($_POST['name']);
    $client->contact_email = sanitize($_POST['contact_email']);
    $client->phone = sanitize($_POST['phone']);
    $client->notes = sanitize($_POST['notes']);
    
    if ($_POST['action'] == 'create') {
        if ($client->create()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Cliente cadastrado com sucesso!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao cadastrar cliente.</div>';
        }
    }
    elseif ($_POST['action'] == 'update') {
        $client->id = $_POST['id'];
        if ($client->update()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Cliente atualizado com sucesso!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao atualizar cliente.</div>';
        }
    }
}

// Processar exclusão
if (isset($_GET['delete_id'])) {
    $client->id = $_GET['delete_id'];
    try {
        if ($client->delete()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Cliente excluído com sucesso!</div>';
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> ' . $e->getMessage() . '</div>';
    }
}

// Carregar dados para edição
if ($id && $action == 'edit') {
    $client->id = $id;
    if (!$client->readOne()) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Cliente não encontrado.</div>';
        $action = 'list';
    }
}

// Buscar clientes
if (isset($_GET['search'])) {
    $keywords = sanitize($_GET['search']);
    $clients = $client->search($keywords);
} else {
    $clients = $client->read();
}
?>

<?php include 'views/header.php'; ?>

<div class="container">
    <!-- Cabeçalho da Página -->
    <div class="page-header">
        <div class="header-title">
            <h1><i class="fas fa-building"></i> Gerenciar Clientes</h1>
            <p>Cadastre e gerencie os clientes da sua rede</p>
        </div>
        <div class="header-actions">
            <?php if ($action == 'list'): ?>
                <a href="?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Cliente
                </a>
            <?php else: ?>
                <a href="clients.php" class="btn btn-secondary">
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
                    <?php echo $action == 'create' ? 'Cadastrar Novo Cliente' : 'Editar Cliente'; ?>
                </h3>
            </div>
            <div class="card-body">
                <form method="POST" class="form">
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?php echo $client->id; ?>">
                    <?php else: ?>
                        <input type="hidden" name="action" value="create">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name"><i class="fas fa-user"></i> Nome do Cliente *</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?php echo $client->name ?? ''; ?>"
                                   placeholder="Digite o nome do cliente">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="contact_email"><i class="fas fa-envelope"></i> E-mail de Contato</label>
                            <input type="email" id="contact_email" name="contact_email"
                                   value="<?php echo $client->contact_email ?? ''; ?>"
                                   placeholder="cliente@empresa.com">
                        </div>
                        <div class="form-group">
                            <label for="phone"><i class="fas fa-phone"></i> Telefone</label>
                            <input type="text" id="phone" name="phone"
                                   value="<?php echo $client->phone ?? ''; ?>"
                                   placeholder="(11) 99999-9999">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes"><i class="fas fa-sticky-note"></i> Observações</label>
                        <textarea id="notes" name="notes" rows="4" 
                                  placeholder="Informações adicionais sobre o cliente..."><?php echo $client->notes ?? ''; ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> 
                            <?php echo $action == 'create' ? 'Cadastrar Cliente' : 'Atualizar Cliente'; ?>
                        </button>
                        <a href="clients.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>

    <!-- LISTAGEM DE CLIENTES -->
    <?php else: ?>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Lista de Clientes</h3>
                <div class="header-controls">
                    <form method="GET" class="search-form">
                        <div class="search-box">
                            <input type="text" name="search" placeholder="Buscar clientes..." 
                                   value="<?php echo $_GET['search'] ?? ''; ?>">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </div>
                        <?php if (isset($_GET['search'])): ?>
                            <a href="clients.php" class="btn btn-sm btn-secondary">Limpar</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <?php if ($clients->rowCount() > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Contato</th>
                                    <th>Telefone</th>
                                    <th>Locais</th>
                                    <th>Equipamentos</th>
                                    <th>Data Cadastro</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $clients->fetch(PDO::FETCH_ASSOC)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                        <?php if ($row['notes']): ?>
                                            <br><small class="text-muted"><?php echo substr(htmlspecialchars($row['notes']), 0, 50); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $row['contact_email'] ? htmlspecialchars($row['contact_email']) : '-'; ?></td>
                                    <td><?php echo $row['phone'] ? htmlspecialchars($row['phone']) : '-'; ?></td>
                                    <td>
                                        <?php
                                        $location->client_id = $row['id'];
                                        $locations_count = $location->getCountByClient();
                                        ?>
                                        <span class="badge <?php echo $locations_count > 0 ? 'badge-info' : 'badge-secondary'; ?>">
                                            <?php echo $locations_count; ?> locais
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $equipment_count = $client->getClientStats($row['id'])['equipment_count'] ?? 0;
                                        ?>
                                        <span class="badge <?php echo $equipment_count > 0 ? 'badge-success' : 'badge-secondary'; ?>">
                                            <?php echo $equipment_count; ?> equipamentos
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="locations.php?client_id=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-info" 
                                               title="Ver Locais">
                                                <i class="fas fa-map-marker-alt"></i>
                                            </a>
                                            <a href="network.php?client_id=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-primary" 
                                               title="Visualizar Rede">
                                                <i class="fas fa-project-diagram"></i>
                                            </a>
                                            <a href="?action=edit&id=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-warning" 
                                               title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?delete_id=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               title="Excluir"
                                               onclick="return confirm('Tem certeza que deseja excluir este cliente?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-building fa-3x"></i>
                        <h3>Nenhum cliente cadastrado</h3>
                        <p>Comece cadastrando seu primeiro cliente.</p>
                        <a href="?action=create" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Cadastrar Primeiro Cliente
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'views/footer.php'; ?>

<style>
/* Estilos específicos para a página de clientes */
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

/* Form Styles */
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
.form-group textarea,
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
.form-group textarea:focus,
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

/* Table Styles */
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
    vertical-align: top;
}

.data-table tr:hover {
    background: #fafafa;
}

.data-table tr:last-child td {
    border-bottom: none;
}

/* Badges */
.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1;
}

.badge-info {
    background: #dbeafe;
    color: #1e40af;
}

.badge-success {
    background: #d1fae5;
    color: #065f46;
}

.badge-secondary {
    background: #f3f4f6;
    color: var(--gray);
}

/* Action Buttons */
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

/* Search Form */
.search-form {
    display: flex;
    align-items: center;
    gap: 10px;
}

.search-box {
    position: relative;
    display: flex;
    align-items: center;
}

.search-box input {
    padding: 8px 35px 8px 12px;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: 0.875rem;
    width: 250px;
}

.search-box button {
    position: absolute;
    right: 8px;
    background: none;
    border: none;
    color: var(--gray);
    cursor: pointer;
    padding: 4px;
}

/* Empty State */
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

/* Alerts */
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

/* Responsividade */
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
    
    .search-box input {
        width: 200px;
    }
    
    .data-table {
        font-size: 0.8rem;
    }
    
    .action-buttons {
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .container {
        padding: 15px;
    }
    
    .card-body {
        padding: 20px;
    }
    
    .search-box input {
        width: 150px;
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
// Busca em tempo real
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.form.submit();
            }, 500);
        });
    }
    
    // Máscara de telefone
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                if (value.length > 2) {
                    value = value.replace(/^(\d{2})(\d)/g, '($1) $2');
                }
                if (value.length > 10) {
                    value = value.replace(/(\d{5})(\d)/, '$1-$2');
                } else if (value.length > 6) {
                    value = value.replace(/(\d{4})(\d)/, '$1-$2');
                }
                e.target.value = value;
            }
        });
    }
});
</script>