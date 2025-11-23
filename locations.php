<?php
session_start();
require_once 'config/database.php';
require_once 'models/Location.php';
require_once 'models/Client.php';
require_once 'models/Equipment.php';
require_once 'config/functions.php';
checkAuth();

$database = new Database();
$db = $database->getConnection();

$location = new Location($db);
$client = new Client($db);
$equipment = new Equipment($db);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$client_id = $_GET['client_id'] ?? null;
$message = '';

// Processar formulários
if ($_POST) {
    $location->client_id = $_POST['client_id'];
    $location->name = sanitize($_POST['name']);
    $location->address = sanitize($_POST['address']);
    $location->description = sanitize($_POST['description']);
    
    if ($_POST['action'] == 'create') {
        if ($location->create()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Local cadastrado com sucesso!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao cadastrar local.</div>';
        }
    }
    elseif ($_POST['action'] == 'update') {
        $location->id = $_POST['id'];
        if ($location->update()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Local atualizado com sucesso!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao atualizar local.</div>';
        }
    }
}

// Processar exclusão
if (isset($_GET['delete_id'])) {
    $location->id = $_GET['delete_id'];
    try {
        if ($location->delete()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Local excluído com sucesso!</div>';
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> ' . $e->getMessage() . '</div>';
    }
}

// Carregar dados para edição
if ($id && $action == 'edit') {
    $location->id = $id;
    if (!$location->readOne()) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Local não encontrado.</div>';
        $action = 'list';
    }
}

// Carregar locais
if ($client_id) {
    $locations = $location->readByClient($client_id);
    $client->id = $client_id;
    $client->readOne();
} else {
    $locations = $location->readAll();
}

// Buscar locais
if (isset($_GET['search'])) {
    $keywords = sanitize($_GET['search']);
    $locations = $location->search($keywords);
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Locais - Network Manager</title>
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
                <h1><i class="fas fa-map-marker-alt"></i> Gerenciar Locais</h1>
                <p>
                    <?php if ($client_id): ?>
                        Locais do cliente: <strong><?php echo $client->name; ?></strong>
                    <?php else: ?>
                        Todos os locais cadastrados no sistema
                    <?php endif; ?>
                </p>
            </div>
            <div class="header-actions">
                <?php if ($action == 'list'): ?>
                    <a href="?action=create<?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-plus"></i> Novo Local
                    </a>
                    <?php if ($client_id): ?>
                        <a href="clients.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar para Clientes
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="locations.php<?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
                       class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php echo $message; ?>

        <!-- Filtro por Cliente -->
        <div class="network-filters">
            <div class="filter-group">
                <label for="clientFilter"><i class="fas fa-building"></i> Filtrar por Cliente:</label>
                <select id="clientFilter" class="form-control">
                    <option value="">Todos os Clientes</option>
                    <?php 
                    $clients = $client->read();
                    while ($client_row = $clients->fetch(PDO::FETCH_ASSOC)): 
                    ?>
                        <option value="<?php echo $client_row['id']; ?>" 
                            <?php echo $client_id == $client_row['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($client_row['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <a href="locations.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-times"></i> Limpar Filtros
                </a>
            </div>
        </div>

        <!-- FORMULÁRIO DE CRIAÇÃO/EDIÇÃO -->
        <?php if ($action == 'create' || $action == 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas <?php echo $action == 'create' ? 'fa-plus' : 'fa-edit'; ?>"></i>
                        <?php echo $action == 'create' ? 'Cadastrar Novo Local' : 'Editar Local'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" class="form">
                        <?php if ($action == 'edit'): ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?php echo $location->id; ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="create">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="client_id"><i class="fas fa-building"></i> Cliente *</label>
                                <select id="client_id" name="client_id" required>
                                    <option value="">Selecione um cliente</option>
                                    <?php
                                    $clients = $client->read();
                                    while ($client_row = $clients->fetch(PDO::FETCH_ASSOC)):
                                    ?>
                                        <option value="<?php echo $client_row['id']; ?>"
                                            <?php echo (($location->client_id ?? ($client_id ?? '')) == $client_row['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($client_row['name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="name"><i class="fas fa-map-marker-alt"></i> Nome do Local *</label>
                                <input type="text" id="name" name="name" required 
                                       value="<?php echo $location->name ?? ''; ?>"
                                       placeholder="Ex: Matriz, Filial São Paulo, Data Center">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="address"><i class="fas fa-address-card"></i> Endereço Completo</label>
                            <textarea id="address" name="address" rows="3" 
                                      placeholder="Digite o endereço completo do local..."><?php echo $location->address ?? ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="description"><i class="fas fa-file-alt"></i> Descrição</label>
                            <textarea id="description" name="description" rows="4" 
                                      placeholder="Informações adicionais sobre o local..."><?php echo $location->description ?? ''; ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> 
                                <?php echo $action == 'create' ? 'Cadastrar Local' : 'Atualizar Local'; ?>
                            </button>
                            <a href="locations.php<?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
                               class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>

        <!-- LISTAGEM DE LOCAIS -->
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Lista de Locais</h3>
                    <div class="header-controls">
                        <form method="GET" class="search-form">
                            <div class="search-box">
                                <input type="text" name="search" placeholder="Buscar locais..." 
                                       value="<?php echo $_GET['search'] ?? ''; ?>">
                                <button type="submit"><i class="fas fa-search"></i></button>
                            </div>
                            <?php if (isset($_GET['search'])): ?>
                                <a href="locations.php<?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
                                   class="btn btn-sm btn-secondary">Limpar</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($locations->rowCount() > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Cliente</th>
                                        <th>Endereço</th>
                                        <th>Equipamentos</th>
                                        <th>Data Cadastro</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $locations->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                            <?php if ($row['description']): ?>
                                                <br><small class="text-muted"><?php echo substr(htmlspecialchars($row['description']), 0, 50); ?>...</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="locations.php?client_id=<?php echo $row['client_id']; ?>" 
                                               class="client-link">
                                                <?php echo htmlspecialchars($row['client_name']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($row['address']): ?>
                                                <small><?php echo substr(htmlspecialchars($row['address']), 0, 60); ?>...</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $equipment_count = $location->getEquipmentCount($row['id']);
                                            ?>
                                            <span class="badge <?php echo $equipment_count > 0 ? 'badge-success' : 'badge-secondary'; ?>">
                                                <?php echo $equipment_count; ?> equipamentos
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="equipment.php?location_id=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-info" 
                                                   title="Ver Equipamentos">
                                                    <i class="fas fa-server"></i>
                                                </a>
                                                <a href="network.php?location_id=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-primary" 
                                                   title="Visualizar Rede">
                                                    <i class="fas fa-project-diagram"></i>
                                                </a>
                                                <a href="?action=edit&id=<?php echo $row['id']; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete_id=<?php echo $row['id']; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   title="Excluir"
                                                   onclick="return confirm('Tem certeza que deseja excluir este local?')">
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
                            <i class="fas fa-map-marker-alt fa-3x"></i>
                            <h3>Nenhum local cadastrado</h3>
                            <p>
                                <?php if ($client_id): ?>
                                    Este cliente ainda não possui locais cadastrados.
                                <?php else: ?>
                                    Comece cadastrando seu primeiro local.
                                <?php endif; ?>
                            </p>
                            <a href="?action=create<?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-plus"></i> Cadastrar Primeiro Local
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'views/footer.php'; ?>

    <style>
    /* Estilos específicos para a página de locais */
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

    .page-header .header-title p strong {
        color: var(--primary);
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

    /* Network Filters */
    .network-filters {
        display: flex;
        gap: 20px;
        align-items: end;
        margin-bottom: 20px;
        padding: 20px;
        background: white;
        border-radius: 12px;
        box-shadow: var(--shadow);
        flex-wrap: wrap;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 200px;
    }

    .filter-group label {
        font-weight: 500;
        color: var(--secondary);
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .form-control {
        padding: 8px 12px;
        border: 1px solid var(--border);
        border-radius: 6px;
        font-size: 0.875rem;
        background: white;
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

    /* Client Link */
    .client-link {
        color: var(--primary);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s ease;
    }

    .client-link:hover {
        color: var(--primary-dark);
        text-decoration: underline;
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
        
        .network-filters {
            flex-direction: column;
            align-items: stretch;
        }
        
        .filter-group {
            min-width: auto;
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
        
        .card-header {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }
        
        .header-controls {
            width: 100%;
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
        
        // Auto-expand textareas
        const textareas = document.querySelectorAll('textarea');
        textareas.forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            // Trigger initial resize
            textarea.dispatchEvent(new Event('input'));
        });

        // Filtro de cliente
        document.getElementById('clientFilter').addEventListener('change', function() {
            window.location.href = this.value ? `locations.php?client_id=${this.value}` : 'locations.php';
        });
    });
    </script>
</body>
</html>