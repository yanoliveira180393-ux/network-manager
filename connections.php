<?php
session_start();
require_once 'config/database.php';
require_once 'models/Connection.php';
require_once 'models/Equipment.php';
require_once 'models/Location.php';
require_once 'models/Client.php';
require_once 'config/functions.php';
checkAuth();

$database = new Database();
$db = $database->getConnection();

$connection = new Connection($db);
$equipment = new Equipment($db);
$location = new Location($db);
$client = new Client($db);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$equipment_id = $_GET['equipment_id'] ?? null;
$location_id = $_GET['location_id'] ?? null;
$client_id = $_GET['client_id'] ?? null;
$message = '';

// Processar formulários
if ($_POST) {
    $connection->source_equipment_id = $_POST['source_equipment_id'];
    $connection->target_equipment_id = $_POST['target_equipment_id'];
    $connection->connection_type = $_POST['connection_type'];
    $connection->source_interface = sanitize($_POST['source_interface']);
    $connection->target_interface = sanitize($_POST['target_interface']);
    $connection->bandwidth = sanitize($_POST['bandwidth']);
    $connection->notes = sanitize($_POST['notes']);
    
    // Validar dados
    $errors = $connection->validate();
    
    if (empty($errors)) {
        if ($_POST['action'] == 'create') {
            if ($connection->create()) {
                $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Conexão cadastrada com sucesso!</div>';
                $action = 'list';
            } else {
                $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao cadastrar conexão.</div>';
            }
        }
        elseif ($_POST['action'] == 'update') {
            $connection->id = $_POST['id'];
            if ($connection->update()) {
                $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Conexão atualizada com sucesso!</div>';
                $action = 'list';
            } else {
                $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao atualizar conexão.</div>';
            }
        }
    } else {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> ' . implode('<br>', $errors) . '</div>';
    }
}

// Processar exclusão
if (isset($_GET['delete_id'])) {
    $connection->id = $_GET['delete_id'];
    if ($connection->delete()) {
        $message = '<div class="alert alert-success"><i class="fas fa-check"></i> Conexão excluída com sucesso!</div>';
    } else {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Erro ao excluir conexão.</div>';
    }
}

// Carregar dados para edição
if ($id && $action == 'edit') {
    $connection->id = $id;
    if (!$connection->readOne()) {
        $message = '<div class="alert alert-error"><i class="fas fa-times"></i> Conexão não encontrada.</div>';
        $action = 'list';
    }
}

// Carregar conexões
if ($equipment_id) {
    $connections = $connection->getConnectionsByEquipment($equipment_id);
    $equipment->id = $equipment_id;
    $equipment_data = $equipment->readOne();
} elseif ($location_id) {
    $connections = $connection->getConnectionsByLocation($location_id);
    $location->id = $location_id;
    $location_data = $location->readOne();
} elseif ($client_id) {
    $connections = $connection->getConnectionsByClient($client_id);
    $client->id = $client_id;
    $client_data = $client->readOne();
} else {
    $connections = $connection->readAll();
}

// Carregar equipamentos para os selects
$all_equipment = $equipment->readAll();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conexões - Network Manager</title>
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
                <h1><i class="fas fa-plug"></i> Gerenciar Conexões</h1>
                <p>
                    <?php if ($equipment_id): ?>
                        Conexões do equipamento: <strong><?php echo $equipment_data['hostname']; ?></strong>
                        (<?php echo $equipment_data['ip_address']; ?>)
                    <?php elseif ($location_id): ?>
                        Conexões do local: <strong><?php echo $location_data['name']; ?></strong>
                    <?php elseif ($client_id): ?>
                        Conexões do cliente: <strong><?php echo $client_data['name']; ?></strong>
                    <?php else: ?>
                        Todas as conexões da rede
                    <?php endif; ?>
                </p>
            </div>
            <div class="header-actions">
                <?php if ($action == 'list'): ?>
                    <a href="?action=create<?php echo $equipment_id ? '&equipment_id=' . $equipment_id : ''; ?><?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nova Conexão
                    </a>
                    <?php if ($equipment_id): ?>
                        <a href="equipment.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar para Equipamentos
                        </a>
                    <?php elseif ($location_id): ?>
                        <a href="locations.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar para Locais
                        </a>
                    <?php elseif ($client_id): ?>
                        <a href="clients.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar para Clientes
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="connections.php<?php echo $equipment_id ? '?equipment_id=' . $equipment_id : ''; ?><?php echo $location_id ? '?location_id=' . $location_id : ''; ?><?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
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
                <a href="connections.php" class="btn btn-secondary btn-sm">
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
                        <?php echo $action == 'create' ? 'Cadastrar Nova Conexão' : 'Editar Conexão'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" class="form">
                        <?php if ($action == 'edit'): ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?php echo $connection->id; ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="create">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="source_equipment_id"><i class="fas fa-arrow-right"></i> Equipamento de Origem *</label>
                                <select id="source_equipment_id" name="source_equipment_id" required>
                                    <option value="">Selecione o equipamento de origem</option>
                                    <?php 
                                    $all_equipment->execute();
                                    while ($eq = $all_equipment->fetch(PDO::FETCH_ASSOC)): 
                                    ?>
                                        <option value="<?php echo $eq['id']; ?>"
                                            <?php echo ($connection->source_equipment_id ?? ($equipment_id ?? '')) == $eq['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($eq['hostname'] . ' (' . $eq['ip_address'] . ') - ' . $eq['client_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="target_equipment_id"><i class="fas fa-arrow-left"></i> Equipamento de Destino *</label>
                                <select id="target_equipment_id" name="target_equipment_id" required>
                                    <option value="">Selecione o equipamento de destino</option>
                                    <?php 
                                    $all_equipment->execute();
                                    while ($eq = $all_equipment->fetch(PDO::FETCH_ASSOC)): 
                                    ?>
                                        <option value="<?php echo $eq['id']; ?>"
                                            <?php echo ($connection->target_equipment_id ?? '') == $eq['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($eq['hostname'] . ' (' . $eq['ip_address'] . ') - ' . $eq['client_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="connection_type"><i class="fas fa-network-wired"></i> Tipo de Conexão *</label>
                                <select id="connection_type" name="connection_type" required>
                                    <option value="">Selecione o tipo</option>
                                    <option value="ethernet" <?php echo ($connection->connection_type ?? '') == 'ethernet' ? 'selected' : ''; ?>>Ethernet</option>
                                    <option value="fiber" <?php echo ($connection->connection_type ?? '') == 'fiber' ? 'selected' : ''; ?>>Fibra Óptica</option>
                                    <option value="wireless" <?php echo ($connection->connection_type ?? '') == 'wireless' ? 'selected' : ''; ?>>Wireless</option>
                                    <option value="serial" <?php echo ($connection->connection_type ?? '') == 'serial' ? 'selected' : ''; ?>>Serial</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="bandwidth"><i class="fas fa-tachometer-alt"></i> Largura de Banda</label>
                                <input type="text" id="bandwidth" name="bandwidth"
                                       value="<?php echo $connection->bandwidth ?? ''; ?>"
                                       placeholder="Ex: 1Gbps, 100Mbps, 10Gbps">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="source_interface"><i class="fas fa-port"></i> Interface de Origem</label>
                                <input type="text" id="source_interface" name="source_interface"
                                       value="<?php echo $connection->source_interface ?? ''; ?>"
                                       placeholder="Ex: GigabitEthernet0/1, eth0, port1">
                            </div>
                            <div class="form-group">
                                <label for="target_interface"><i class="fas fa-port"></i> Interface de Destino</label>
                                <input type="text" id="target_interface" name="target_interface"
                                       value="<?php echo $connection->target_interface ?? ''; ?>"
                                       placeholder="Ex: GigabitEthernet0/1, eth0, port1">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes"><i class="fas fa-sticky-note"></i> Observações</label>
                            <textarea id="notes" name="notes" rows="4" 
                                      placeholder="Informações adicionais sobre a conexão..."><?php echo $connection->notes ?? ''; ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> 
                                <?php echo $action == 'create' ? 'Cadastrar Conexão' : 'Atualizar Conexão'; ?>
                            </button>
                            <a href="connections.php<?php echo $equipment_id ? '?equipment_id=' . $equipment_id : ''; ?><?php echo $location_id ? '?location_id=' . $location_id : ''; ?><?php echo $client_id ? '?client_id=' . $client_id : ''; ?>" 
                               class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>

        <!-- LISTAGEM DE CONEXÕES -->
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Lista de Conexões</h3>
                    <div class="header-controls">
                        <span class="text-muted">
                            <?php echo $connections->rowCount(); ?> conexão(ões) encontrada(s)
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($connections->rowCount() > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th width="30%">Origem</th>
                                        <th width="10%"></th>
                                        <th width="30%">Destino</th>
                                        <th width="15%">Tipo</th>
                                        <th width="15%">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $connections->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr>
                                        <!-- Equipamento de Origem -->
                                        <td>
                                            <div class="connection-equipment">
                                                <div class="equipment-icon">
                                                    <i class="fas <?php echo $equipment->getTypeIcon($row['source_type']); ?>"></i>
                                                </div>
                                                <div class="equipment-info">
                                                    <strong><?php echo htmlspecialchars($row['source_hostname']); ?></strong>
                                                    <span><?php echo htmlspecialchars($row['source_ip']); ?></span>
                                                    <?php if ($row['source_interface']): ?>
                                                        <small>Interface: <?php echo htmlspecialchars($row['source_interface']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Seta de conexão -->
                                        <td class="connection-arrow">
                                            <i class="fas fa-arrow-right"></i>
                                        </td>
                                        
                                        <!-- Equipamento de Destino -->
                                        <td>
                                            <div class="connection-equipment">
                                                <div class="equipment-icon">
                                                    <i class="fas <?php echo $equipment->getTypeIcon($row['target_type']); ?>"></i>
                                                </div>
                                                <div class="equipment-info">
                                                    <strong><?php echo htmlspecialchars($row['target_hostname']); ?></strong>
                                                    <span><?php echo htmlspecialchars($row['target_ip']); ?></span>
                                                    <?php if ($row['target_interface']): ?>
                                                        <small>Interface: <?php echo htmlspecialchars($row['target_interface']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Tipo de Conexão -->
                                        <td>
                                            <span class="connection-type-badge" 
                                                  style="background-color: <?php echo $connection->getConnectionColor($row['connection_type']); ?>">
                                                <i class="fas <?php echo $connection->getConnectionIcon($row['connection_type']); ?>"></i>
                                                <?php echo ucfirst($row['connection_type']); ?>
                                            </span>
                                            
                                            <!-- Detalhes adicionais -->
                                            <div class="connection-details">
                                                <?php if ($row['bandwidth']): ?>
                                                    <div class="connection-detail">
                                                        <i class="fas fa-tachometer-alt"></i>
                                                        <?php echo htmlspecialchars($row['bandwidth']); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="connection-detail">
                                                    <i class="fas fa-calendar"></i>
                                                    <?php echo date('d/m/Y', strtotime($row['created_at'])); ?>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Ações -->
                                        <td>
                                            <div class="action-buttons">
                                                <a href="?action=edit&id=<?php echo $row['id']; ?><?php echo $equipment_id ? '&equipment_id=' . $equipment_id : ''; ?><?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                                                   class="btn btn-sm btn-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete_id=<?php echo $row['id']; ?><?php echo $equipment_id ? '&equipment_id=' . $equipment_id : ''; ?><?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                                                   class="btn btn-sm btn-danger" title="Excluir"
                                                   onclick="return confirm('Tem certeza que deseja excluir esta conexão?')">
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
                            <i class="fas fa-plug fa-3x"></i>
                            <h3>Nenhuma conexão cadastrada</h3>
                            <p>
                                <?php if ($equipment_id): ?>
                                    Este equipamento ainda não possui conexões cadastradas.
                                <?php elseif ($location_id): ?>
                                    Este local ainda não possui conexões cadastradas.
                                <?php elseif ($client_id): ?>
                                    Este cliente ainda não possui conexões cadastradas.
                                <?php else: ?>
                                    Comece cadastrando sua primeira conexão.
                                <?php endif; ?>
                            </p>
                            <a href="?action=create<?php echo $equipment_id ? '&equipment_id=' . $equipment_id : ''; ?><?php echo $location_id ? '&location_id=' . $location_id : ''; ?><?php echo $client_id ? '&client_id=' . $client_id : ''; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-plus"></i> Cadastrar Primeira Conexão
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'views/footer.php'; ?>

    <style>
    /* Estilos específicos para a página de conexões */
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

    /* Connection Specific Styles */
    .connection-equipment {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .equipment-icon {
        width: 32px;
        height: 32px;
        background: var(--light);
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 0.875rem;
    }

    .equipment-info {
        flex: 1;
    }

    .equipment-info strong {
        display: block;
        color: var(--secondary);
        margin-bottom: 2px;
        font-size: 0.875rem;
    }

    .equipment-info span {
        font-size: 0.75rem;
        color: var(--gray);
    }

    .equipment-info small {
        font-size: 0.7rem;
        color: var(--gray);
        display: block;
        margin-top: 2px;
    }

    .connection-arrow {
        text-align: center;
        color: var(--gray);
        padding: 0 15px;
    }

    .connection-arrow i {
        font-size: 1rem;
        color: var(--primary);
    }

    .connection-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
        color: white;
    }

    .connection-details {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        margin-top: 8px;
    }

    .connection-detail {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 0.75rem;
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

    /* Header Controls */
    .header-controls {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .text-muted {
        color: var(--gray);
        font-size: 0.875rem;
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

        .connection-arrow {
            padding: 10px 0;
        }
        
        .connection-arrow i {
            transform: rotate(90deg);
        }

        .connection-details {
            flex-direction: column;
            gap: 5px;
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

        .connection-equipment {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }

        .equipment-icon {
            align-self: flex-start;
        }
    }
    </style>

    <script>
    // Validação de equipamentos diferentes
    document.addEventListener('DOMContentLoaded', function() {
        const sourceSelect = document.getElementById('source_equipment_id');
        const targetSelect = document.getElementById('target_equipment_id');
        
        function validateEquipmentSelection() {
            if (sourceSelect.value && targetSelect.value && sourceSelect.value === targetSelect.value) {
                alert('Os equipamentos de origem e destino não podem ser os mesmos!');
                targetSelect.value = '';
                targetSelect.focus();
            }
        }
        
        if (sourceSelect) sourceSelect.addEventListener('change', validateEquipmentSelection);
        if (targetSelect) targetSelect.addEventListener('change', validateEquipmentSelection);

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

        // Filtros de cliente/local
        document.getElementById('clientFilter').addEventListener('change', function() {
            window.location.href = this.value ? `connections.php?client_id=${this.value}` : 'connections.php';
        });

        document.getElementById('locationFilter').addEventListener('change', function() {
            window.location.href = this.value ? `connections.php?location_id=${this.value}` : 'connections.php';
        });
    });
    </script>
</body>
</html>