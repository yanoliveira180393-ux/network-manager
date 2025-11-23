<?php
session_start();
require_once 'config/database.php';
require_once 'models/Equipment.php';
require_once 'models/Location.php';
require_once 'models/Client.php';
require_once 'models/Connection.php';
require_once 'config/functions.php';
checkAuth();

$database = new Database();
$db = $database->getConnection();

$equipment = new Equipment($db);
$location = new Location($db);
$client = new Client($db);
$connection = new Connection($db);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$location_id = $_GET['location_id'] ?? null;
$client_id = $_GET['client_id'] ?? null;
$message = '';


if ($_POST) {
    $equipment->location_id = $_POST['location_id'];
    $equipment->type = $_POST['type'];
    $equipment->hostname = sanitize($_POST['hostname']);
    $equipment->ip_address = $_POST['ip_address'];
    $equipment->subnet_mask = $_POST['subnet_mask'];
    $equipment->gateway = $_POST['gateway'] ?? null;
    $equipment->username = sanitize($_POST['username']);
    $equipment->password = $_POST['password'];
    $equipment->notes = sanitize($_POST['notes']);
    $equipment->status = $_POST['status'];
    $equipment->model = sanitize($_POST['model']);
    $equipment->serial_number = sanitize($_POST['serial_number']);
    
    
    $errors = $equipment->validate();
    
    if (empty($errors)) {
        if ($_POST['action'] == 'create') {
            if ($equipment->create()) {
                $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Equipamento cadastrado com sucesso!</div>';
                $action = 'list';
            } else {
                $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao cadastrar equipamento.</div>';
            }
        }
        elseif ($_POST['action'] == 'update') {
            $equipment->id = $_POST['id'];
            if ($equipment->update()) {
                $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Equipamento atualizado com sucesso!</div>';
                $action = 'list';
            } else {
                $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao atualizar equipamento.</div>';
            }
        }
    } else {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> ' . implode('<br>', $errors) . '</div>';
    }
}


if (isset($_GET['delete_id'])) {
    $equipment->id = $_GET['delete_id'];
    try {
        if ($equipment->delete()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Equipamento excluído com sucesso!</div>';
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> ' . $e->getMessage() . '</div>';
    }
}


if ($id && ($action == 'edit' || $action == 'view')) {
    $equipment->id = $id;
    if (!$equipment->readOne()) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Equipamento não encontrado.</div>';
        $action = 'list';
    }
}


if ($location_id) {
    $equipments = $equipment->readByLocation($location_id);
    $location->id = $location_id;
    $location_data = $location->readOne();
} elseif ($client_id) {
    $equipments = $equipment->readByClient($client_id);
    $client->id = $client_id;
    $client_data = $client->readOne();
} else {
    $equipments = $equipment->readAll();
}


if (isset($_GET['search'])) {
    $keywords = sanitize($_GET['search']);
    $equipments = $equipment->search($keywords);
}


$locations = $location->readAll();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipamentos - Network Manager</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'views/header.php'; ?>
    
    <div class="container">

        <div class="page-header">
            <div class="header-title">
                <h1><i class="fas fa-server"></i> Gerenciar Equipamentos</h1>
                <p>
                    <?php if ($location_id): ?>
                        Equipamentos do local: <strong><?php echo $location_data['name']; ?></strong>
                        <?php if ($location_data['client_name']): ?>
                            (Cliente: <?php echo $location_data['client_name']; ?>)
                        <?php endif; ?>
                    <?php elseif ($client_id): ?>
                        Equipamentos do cliente: <strong><?php echo $client_data['name']; ?></strong>
                    <?php else: ?>
                        Todos os equipamentos cadastrados no sistema
                    <?php endif; ?>
                </p>
            </div>
            <div class="header-actions">
                <?php if ($action == 'list'): ?>
                    <a href="?action=create<?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-plus"></i> Novo Equipamento
                    </a>
                    <?php if ($location_id): ?>
                        <a href="locations.php?client_id=<?php echo $location_data['client_id']; ?>" 
                           class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar para Locais
                        </a>
                    <?php elseif ($client_id): ?>
                        <a href="clients.php" 
                           class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar para Clientes
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="equipment.php<?php echo $location_id ? '?location_id=' . $location_id : ''; ?><?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
                       class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php echo $message; ?>

   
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
                <label for="locationFilter"><i class="fas fa-map-marker-alt"></i> Filtrar por Local:</label>
                <select id="locationFilter" class="form-control">
                    <option value="">Todos os Locais</option>
                    <?php 
                    $locations_list = $location->readAll();
                    while ($location_row = $locations_list->fetch(PDO::FETCH_ASSOC)): 
                    ?>
                        <option value="<?php echo $location_row['id']; ?>" 
                            <?php echo $location_id == $location_row['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($location_row['client_name'] . ' - ' . $location_row['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <a href="equipment.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-times"></i> Limpar Filtros
                </a>
            </div>
        </div>

        <?php if ($action == 'create' || $action == 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas <?php echo $action == 'create' ? 'fa-plus' : 'fa-edit'; ?>"></i>
                        <?php echo $action == 'create' ? 'Cadastrar Novo Equipamento' : 'Editar Equipamento'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" class="form">
                        <?php if ($action == 'edit'): ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?php echo $equipment->id; ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="create">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="location_id"><i class="fas fa-map-marker-alt"></i> Local *</label>
                                <select id="location_id" name="location_id" required>
                                    <option value="">Selecione um local</option>
                                    <?php 
                                    $locations = $location->readAll();
                                    while ($loc = $locations->fetch(PDO::FETCH_ASSOC)): 
                                    ?>
                                        <option value="<?php echo $loc['id']; ?>"
                                            <?php echo (($equipment->location_id ?? ($location_id ?? '')) == $loc['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($loc['client_name'] . ' - ' . $loc['name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="type"><i class="fas fa-network-wired"></i> Tipo de Equipamento *</label>
                                <select id="type" name="type" required>
                                    <option value="">Selecione o tipo</option>
                                    <option value="router" <?php echo ($equipment->type ?? '') == 'router' ? 'selected' : ''; ?>>Roteador</option>
                                    <option value="switch" <?php echo ($equipment->type ?? '') == 'switch' ? 'selected' : ''; ?>>Switch</option>
                                    <option value="hub" <?php echo ($equipment->type ?? '') == 'hub' ? 'selected' : ''; ?>>Hub</option>
                                    <option value="access_point" <?php echo ($equipment->type ?? '') == 'access_point' ? 'selected' : ''; ?>>Access Point</option>
                                    <option value="server" <?php echo ($equipment->type ?? '') == 'server' ? 'selected' : ''; ?>>Servidor</option>
                                    <option value="firewall" <?php echo ($equipment->type ?? '') == 'firewall' ? 'selected' : ''; ?>>Firewall</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="hostname"><i class="fas fa-desktop"></i> Hostname *</label>
                                <input type="text" id="hostname" name="hostname" required 
                                       value="<?php echo $equipment->hostname ?? ''; ?>"
                                       placeholder="Ex: router-01, switch-piso1">
                            </div>
                            <div class="form-group">
                                <label for="ip_address"><i class="fas fa-network-wired"></i> Endereço IP *</label>
                                <input type="text" id="ip_address" name="ip_address" required 
                                       value="<?php echo $equipment->ip_address ?? ''; ?>"
                                       placeholder="Ex: 192.168.1.1">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="subnet_mask"><i class="fas fa-mask"></i> Máscara de Sub-rede *</label>
                                <input type="text" id="subnet_mask" name="subnet_mask" required 
                                       value="<?php echo $equipment->subnet_mask ?? '255.255.255.0'; ?>"
                                       placeholder="Ex: 255.255.255.0">
                            </div>
                            <div class="form-group">
                                <label for="gateway"><i class="fas fa-route"></i> Gateway</label>
                                <input type="text" id="gateway" name="gateway"
                                       value="<?php echo $equipment->gateway ?? ''; ?>"
                                       placeholder="Ex: 192.168.1.254">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="username"><i class="fas fa-user"></i> Usuário *</label>
                                <input type="text" id="username" name="username" required 
                                       value="<?php echo $equipment->username ?? ''; ?>"
                                       placeholder="Usuário de acesso">
                            </div>
                            <div class="form-group">
                                <label for="password"><i class="fas fa-lock"></i> Senha *</label>
                                <div class="password-container">
                                    <input type="password" id="password" name="password" 
                                           <?php echo $action == 'create' ? 'required' : ''; ?>
                                           value="<?php echo $equipment->password ?? ''; ?>"
                                           placeholder="Senha de acesso"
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
                                <label for="model"><i class="fas fa-microchip"></i> Modelo</label>
                                <input type="text" id="model" name="model"
                                       value="<?php echo $equipment->model ?? ''; ?>"
                                       placeholder="Ex: Cisco 2960, Mikrotik RB750">
                            </div>
                            <div class="form-group">
                                <label for="serial_number"><i class="fas fa-barcode"></i> Número de Série</label>
                                <input type="text" id="serial_number" name="serial_number"
                                       value="<?php echo $equipment->serial_number ?? ''; ?>"
                                       placeholder="Número de série do equipamento">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="status"><i class="fas fa-circle"></i> Status</label>
                                <select id="status" name="status" required>
                                    <option value="active" <?php echo ($equipment->status ?? 'active') == 'active' ? 'selected' : ''; ?>>Ativo</option>
                                    <option value="maintenance" <?php echo ($equipment->status ?? '') == 'maintenance' ? 'selected' : ''; ?>>Manutenção</option>
                                    <option value="offline" <?php echo ($equipment->status ?? '') == 'offline' ? 'selected' : ''; ?>>Offline</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes"><i class="fas fa-sticky-note"></i> Observações</label>
                            <textarea id="notes" name="notes" rows="4" 
                                      placeholder="Configurações especiais, observações, etc..."><?php echo $equipment->notes ?? ''; ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> 
                                <?php echo $action == 'create' ? 'Cadastrar Equipamento' : 'Atualizar Equipamento'; ?>
                            </button>
                            <a href="equipment.php<?php echo $location_id ? '?location_id=' . $location_id : ''; ?><?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
                               class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>


        <?php elseif ($action == 'view' && $equipment->id): ?>
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-eye"></i> Detalhes do Equipamento
                        <span class="status-badge status-<?php echo $equipment->status; ?>">
                            <i class="fas fa-circle"></i> <?php echo ucfirst($equipment->status); ?>
                        </span>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="equipment-details">
                        <div class="detail-section">
                            <h4><i class="fas fa-info-circle"></i> Informações Básicas</h4>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <strong>Hostname:</strong>
                                    <span><?php echo htmlspecialchars($equipment->hostname); ?></span>
                                </div>
                                <div class="detail-item">
                                    <strong>Tipo:</strong>
                                    <span>
                                        <i class="fas <?php echo $equipment->getTypeIcon($equipment->type); ?>"></i>
                                        <?php echo ucfirst($equipment->type); ?>
                                    </span>
                                </div>
                                <div class="detail-item">
                                    <strong>IP Address:</strong>
                                    <span><?php echo htmlspecialchars($equipment->ip_address); ?></span>
                                </div>
                                <div class="detail-item">
                                    <strong>Máscara:</strong>
                                    <span><?php echo htmlspecialchars($equipment->subnet_mask); ?></span>
                                </div>
                                <div class="detail-item">
                                    <strong>Gateway:</strong>
                                    <span><?php echo $equipment->gateway ? htmlspecialchars($equipment->gateway) : '-'; ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h4><i class="fas fa-network-wired"></i> Configurações de Acesso</h4>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <strong>Usuário:</strong>
                                    <span><?php echo htmlspecialchars($equipment->username); ?></span>
                                </div>
                                <div class="detail-item">
                                    <strong>Senha:</strong>
                                    <span>••••••••</span>
                                </div>
                            </div>
                        </div>

                        <?php if ($equipment->model || $equipment->serial_number): ?>
                        <div class="detail-section">
                            <h4><i class="fas fa-microchip"></i> Hardware</h4>
                            <div class="detail-grid">
                                <?php if ($equipment->model): ?>
                                <div class="detail-item">
                                    <strong>Modelo:</strong>
                                    <span><?php echo htmlspecialchars($equipment->model); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($equipment->serial_number): ?>
                                <div class="detail-item">
                                    <strong>Número de Série:</strong>
                                    <span><?php echo htmlspecialchars($equipment->serial_number); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($equipment->notes): ?>
                        <div class="detail-section">
                            <h4><i class="fas fa-sticky-note"></i> Observações</h4>
                            <div class="notes-content">
                                <?php echo nl2br(htmlspecialchars($equipment->notes)); ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    
                        <div class="detail-section">
                            <h4><i class="fas fa-plug"></i> Conexões</h4>
                            <?php
                            $connections = $equipment->getConnections();
                            if ($connections->rowCount() > 0):
                            ?>
                                <div class="connections-list">
                                    <?php while ($conn = $connections->fetch(PDO::FETCH_ASSOC)): ?>
                                        <div class="connection-item">
                                            <div class="connection-icon">
                                                <i class="fas <?php echo $connection->getConnectionIcon($conn['connection_type']); ?>" 
                                                   style="color: <?php echo $connection->getConnectionColor($conn['connection_type']); ?>"></i>
                                            </div>
                                            <div class="connection-info">
                                                <strong>
                                                    <?php if ($conn['source_equipment_id'] == $equipment->id): ?>
                                                        <?php echo htmlspecialchars($conn['target_hostname']); ?>
                                                        <small>(<?php echo htmlspecialchars($conn['target_ip']); ?>)</small>
                                                    <?php else: ?>
                                                        <?php echo htmlspecialchars($conn['source_hostname']); ?>
                                                        <small>(<?php echo htmlspecialchars($conn['source_ip']); ?>)</small>
                                                    <?php endif; ?>
                                                </strong>
                                                <span class="connection-type"><?php echo ucfirst($conn['connection_type']); ?></span>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">Nenhuma conexão cadastrada para este equipamento.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="detail-actions">
                        <a href="?action=edit&id=<?php echo $equipment->id; ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Editar
                        </a>
                        <a href="connections.php?equipment_id=<?php echo $equipment->id; ?>" class="btn btn-info">
                            <i class="fas fa-plug"></i> Gerenciar Conexões
                        </a>
                        <a href="?delete_id=<?php echo $equipment->id; ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Tem certeza que deseja excluir este equipamento?')">
                            <i class="fas fa-trash"></i> Excluir
                        </a>
                    </div>
                </div>
            </div>

     
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Lista de Equipamentos</h3>
                    <div class="header-controls">
                        <form method="GET" class="search-form">
                            <div class="search-box">
                                <input type="text" name="search" placeholder="Buscar equipamentos..." 
                                       value="<?php echo $_GET['search'] ?? ''; ?>">
                                <button type="submit"><i class="fas fa-search"></i></button>
                            </div>
                            <?php if (isset($_GET['search'])): ?>
                                <a href="equipment.php<?php echo $location_id ? '?location_id=' . $location_id : ''; ?><?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
                                   class="btn btn-sm btn-secondary">Limpar</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($equipments->rowCount() > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Equipamento</th>
                                        <th>IP</th>
                                        <th>Tipo</th>
                                        <th>Local/Cliente</th>
                                        <th>Status</th>
                                        <th>Data Cadastro</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $equipments->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr>
                                        <td>
                                            <div class="equipment-info">
                                                <div class="equipment-icon">
                                                    <i class="fas <?php echo $equipment->getTypeIcon($row['type']); ?>"></i>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($row['hostname']); ?></strong>
                                                    <?php if ($row['model']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($row['model']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <code><?php echo htmlspecialchars($row['ip_address']); ?></code>
                                            <?php if ($row['gateway']): ?>
                                                <br><small>GW: <?php echo htmlspecialchars($row['gateway']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-type"><?php echo ucfirst($row['type']); ?></span>
                                        </td>
                                        <td>
                                            <small>
                                                <strong><?php echo htmlspecialchars($row['location_name']); ?></strong>
                                                <br><?php echo htmlspecialchars($row['client_name']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                                <i class="fas fa-circle"></i> <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="?action=view&id=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-info" 
                                                   title="Ver Detalhes">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="?action=edit&id=<?php echo $row['id']; ?><?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="connections.php?equipment_id=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-primary" 
                                                   title="Conexões">
                                                    <i class="fas fa-plug"></i>
                                                </a>
                                                <a href="?delete_id=<?php echo $row['id']; ?><?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   title="Excluir"
                                                   onclick="return confirm('Tem certeza que deseja excluir este equipamento?')">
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
                            <i class="fas fa-server fa-3x"></i>
                            <h3>Nenhum equipamento cadastrado</h3>
                            <p>
                                <?php if ($location_id): ?>
                                    Este local ainda não possui equipamentos cadastrados.
                                <?php elseif ($client_id): ?>
                                    Este cliente ainda não possui equipamentos cadastrados.
                                <?php else: ?>
                                    Comece cadastrando seu primeiro equipamento.
                                <?php endif; ?>
                            </p>
                            <a href="?action=create<?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-plus"></i> Cadastrar Primeiro Equipamento
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'views/footer.php'; ?>

    <style>
    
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

    .password-toggle:focus {
        outline: none;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
    }

    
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

    
    .equipment-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .equipment-icon {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--light);
        border-radius: 6px;
        color: var(--primary);
    }

    
    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1;
    }

    .badge-type {
        background: #e0f2fe;
        color: #0369a1;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1;
    }

    .status-active {
        background: #d1fae5;
        color: #065f46;
    }

    .status-maintenance {
        background: #fef3c7;
        color: #92400e;
    }

    .status-offline {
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

    
    .equipment-details {
        display: flex;
        flex-direction: column;
        gap: 25px;
    }

    .detail-section {
        padding: 20px;
        background: var(--light);
        border-radius: 8px;
        border-left: 4px solid var(--primary);
    }

    .detail-section h4 {
        margin: 0 0 15px 0;
        color: var(--secondary);
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
    }

    .detail-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .detail-item strong {
        color: var(--secondary);
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .detail-item span {
        color: var(--gray);
        font-size: 0.95rem;
    }

    .notes-content {
        background: white;
        padding: 15px;
        border-radius: 6px;
        border: 1px solid var(--border);
        line-height: 1.5;
    }

    .connections-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .connection-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        background: white;
        border-radius: 6px;
        border: 1px solid var(--border);
    }

    .connection-icon {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--light);
        border-radius: 6px;
    }

    .connection-info {
        flex: 1;
    }

    .connection-info strong {
        color: var(--secondary);
        font-size: 0.9rem;
    }

    .connection-info small {
        color: var(--gray);
        font-size: 0.8rem;
    }

    .connection-type {
        font-size: 0.75rem;
        color: var(--gray);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .detail-actions {
        display: flex;
        gap: 10px;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid var(--border);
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

        .detail-grid {
            grid-template-columns: 1fr;
        }

        .detail-actions {
            flex-direction: column;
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
    
    document.addEventListener('DOMContentLoaded', function() {
        const ipInput = document.getElementById('ip_address');
        const maskInput = document.getElementById('subnet_mask');
        const gatewayInput = document.getElementById('gateway');

        function validateIP(ip) {
            const ipPattern = /^(\d{1,3}\.){3}\d{1,3}$/;
            if (!ipPattern.test(ip)) return false;
            
            const parts = ip.split('.');
            for (let part of parts) {
                if (parseInt(part) > 255) return false;
            }
            return true;
        }

        [ipInput, maskInput, gatewayInput].forEach(input => {
            if (input) {
                input.addEventListener('blur', function() {
                    if (this.value && !validateIP(this.value)) {
                        this.style.borderColor = 'var(--danger)';
                    } else {
                        this.style.borderColor = '';
                    }
                });
            }
        });

        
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
        
        
        const textareas = document.querySelectorAll('textarea');
        textareas.forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            
            textarea.dispatchEvent(new Event('input'));
        });

        
        document.getElementById('clientFilter').addEventListener('change', function() {
            window.location.href = this.value ? `equipment.php?client_id=${this.value}` : 'equipment.php';
        });

        document.getElementById('locationFilter').addEventListener('change', function() {
            window.location.href = this.value ? `equipment.php?location_id=${this.value}` : 'equipment.php';
        });
    });

    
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
    </script>
</body>
</html>