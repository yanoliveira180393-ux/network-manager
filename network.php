<?php
session_start();
require_once 'config/database.php';
require_once 'models/Equipment.php';
require_once 'models/Location.php';
require_once 'models/Connection.php';
require_once 'models/Client.php';
require_once 'config/functions.php';
checkAuth();

$database = new Database();
$db = $database->getConnection();

$equipment = new Equipment($db);
$location = new Location($db);
$connection = new Connection($db);
$client = new Client($db);

$location_id = $_GET['location_id'] ?? null;
$client_id = $_GET['client_id'] ?? null;


$clients_list = $client->read();
$locations_list = $location->readAll();


if ($location_id) {
    
    $location->id = $location_id;
    $location_data = $location->readOne();
    $equipments = $equipment->readByLocation($location_id);
    $connections_data = $connection->getConnectionsByLocation($location_id);
    
    $page_title = "Rede - " . $location_data['name'];
    if ($location_data['client_name']) {
        $page_title .= " (" . $location_data['client_name'] . ")";
    }
    
} elseif ($client_id) {
    
    $client->id = $client_id;
    $client->readOne();
    
    
    $equipments_stmt = $equipment->readAll();
    $equipments_data = [];
    while ($eq = $equipments_stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($eq['client_id'] == $client_id) {
            $equipments_data[] = $eq;
        }
    }
    
    
    $connections_stmt = $connection->readAll();
    $connections_data = [];
    while ($conn = $connections_stmt->fetch(PDO::FETCH_ASSOC)) {
        
        $source_client_ok = false;
        $target_client_ok = false;
        
        foreach ($equipments_data as $eq) {
            if ($eq['id'] == $conn['source_equipment_id']) $source_client_ok = true;
            if ($eq['id'] == $conn['target_equipment_id']) $target_client_ok = true;
        }
        
        if ($source_client_ok && $target_client_ok) {
            $connections_data[] = $conn;
        }
    }
    
    $page_title = "Rede - " . $client->name;
    
} else {
    
    $page_title = "Visualização Completa da Rede";
    $equipments = $equipment->readAll();
    $connections_data = $connection->readAll();
}


$nodes = [];
$edges = [];


$has_real_equipment = false;

if (isset($equipments) && $equipments->rowCount() > 0) {
    $has_real_equipment = true;
    $equipments->execute();
    while ($row = $equipments->fetch(PDO::FETCH_ASSOC)) {
        $node_color = $equipment->getNodeColor($row['type']);
        $node_icon = $equipment->getTypeIcon($row['type']);
        
        $nodes[] = [
            'id' => $row['id'],
            'label' => $row['hostname'] . "\n" . $row['ip_address'],
            'title' => "Tipo: " . ucfirst($row['type']) . 
                      "\nLocal: " . $row['location_name'] .
                      "\nCliente: " . $row['client_name'] .
                      "\nModelo: " . ($row['model'] ?: 'N/A') .
                      "\nStatus: " . ucfirst($row['status']),
            'group' => $row['type'],
            'color' => $node_color,
            'shape' => 'box',
            'font' => ['size' => 12, 'face' => 'Arial'],
            'margin' => 8,
            'shadow' => true,
            'data' => [
                'type' => $row['type'],
                'ip' => $row['ip_address'],
                'status' => $row['status'],
                'icon' => $node_icon,
                'location' => $row['location_name'],
                'client' => $row['client_name']
            ]
        ];
    }
} elseif (isset($equipments_data) && !empty($equipments_data)) {
    $has_real_equipment = true;
    foreach ($equipments_data as $row) {
        $node_color = $equipment->getNodeColor($row['type']);
        $node_icon = $equipment->getTypeIcon($row['type']);
        
        $nodes[] = [
            'id' => $row['id'],
            'label' => $row['hostname'] . "\n" . $row['ip_address'],
            'title' => "Tipo: " . ucfirst($row['type']) . 
                      "\nLocal: " . $row['location_name'] .
                      "\nCliente: " . $row['client_name'] .
                      "\nModelo: " . ($row['model'] ?: 'N/A') .
                      "\nStatus: " . ucfirst($row['status']),
            'group' => $row['type'],
            'color' => $node_color,
            'shape' => 'box',
            'font' => ['size' => 12, 'face' => 'Arial'],
            'margin' => 8,
            'shadow' => true,
            'data' => [
                'type' => $row['type'],
                'ip' => $row['ip_address'],
                'status' => $row['status'],
                'icon' => $node_icon,
                'location' => $row['location_name'],
                'client' => $row['client_name']
            ]
        ];
    }
}


if ($has_real_equipment && !empty($connections_data)) {
    foreach ($connections_data as $conn) {
        $edge_color = $connection->getConnectionColor($conn['connection_type']);
        
        $edges[] = [
            'from' => $conn['source_equipment_id'],
            'to' => $conn['target_equipment_id'],
            'label' => strtoupper($conn['connection_type']),
            'color' => [
                'color' => $edge_color,
                'highlight' => $edge_color
            ],
            'width' => 2,
            'arrows' => 'to',
            'dashes' => $conn['connection_type'] == 'wireless',
            'title' => "Tipo: " . ucfirst($conn['connection_type']) .
                      ($conn['bandwidth'] ? "\nLargura de Banda: " . $conn['bandwidth'] : "") .
                      ($conn['source_interface'] ? "\nInterface Origem: " . $conn['source_interface'] : "") .
                      ($conn['target_interface'] ? "\nInterface Destino: " . $conn['target_interface'] : "") .
                      ($conn['notes'] ? "\nObservações: " . $conn['notes'] : "")
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Network Manager</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Vis.js Library -->
    <script type="text/javascript" src="https://unpkg.com/vis-network/standalone/umd/vis-network.min.js"></script>
    <!-- html2canvas para exportar imagem -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</head>
<body>
    <?php include 'views/header.php'; ?>
    
    <div class="container">
        <!-- Cabeçalho da Página -->
        <div class="page-header">
            <div class="header-title">
                <h1><i class="fas fa-project-diagram"></i> <?php echo $page_title; ?></h1>
                <p>Visualização gráfica da topologia de rede</p>
            </div>
            <div class="header-actions">
                <div class="view-controls">
                    <?php if ($has_real_equipment): ?>
                        <button id="fitNetwork" class="btn btn-secondary btn-sm">
                            <i class="fas fa-expand-arrows-alt"></i> Ajustar Visualização
                        </button>
                        <button id="exportImage" class="btn btn-secondary btn-sm">
                            <i class="fas fa-download"></i> Exportar Imagem
                        </button>
                    <?php endif; ?>
                    <?php if ($location_id): ?>
                        <a href="equipment.php?location_id=<?php echo $location_id; ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-server"></i> Gerenciar Equipamentos
                        </a>
                    <?php elseif ($client_id): ?>
                        <a href="locations.php?client_id=<?php echo $client_id; ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-map-marker-alt"></i> Gerenciar Locais
                        </a>
                    <?php else: ?>
                        <a href="equipment.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-server"></i> Gerenciar Equipamentos
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!$has_real_equipment): ?>
            <!-- Mensagem quando não há equipamentos -->
            <div class="card">
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fas fa-project-diagram fa-3x"></i>
                        <h3>Nenhum equipamento cadastrado</h3>
                        <p>Para visualizar a rede, você precisa cadastrar equipamentos primeiro.</p>
                        <div class="empty-state-actions">
                            <a href="equipment.php?action=create" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Cadastrar Primeiro Equipamento
                            </a>
                            <a href="clients.php?action=create" class="btn btn-secondary">
                                <i class="fas fa-building"></i> Cadastrar Cliente
                            </a>
                            <a href="locations.php?action=create" class="btn btn-secondary">
                                <i class="fas fa-map-marker-alt"></i> Cadastrar Local
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Filtros de Cliente e Local -->
            <div class="network-filters">
                <div class="filter-group">
                    <label for="clientFilter"><i class="fas fa-building"></i> Filtrar por Cliente:</label>
                    <select id="clientFilter" class="form-control">
                        <option value="">Todos os Clientes</option>
                        <?php 
                        $clients_list->execute();
                        while ($client_row = $clients_list->fetch(PDO::FETCH_ASSOC)): 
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
                        $locations_list->execute();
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
                    <a href="network.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-times"></i> Limpar Filtros
                    </a>
                </div>
            </div>

            <!-- Controles da Rede -->
            <div class="network-controls">
                <div class="control-group">
                    <label for="nodeFilter"><i class="fas fa-filter"></i> Filtrar por Tipo:</label>
                    <select id="nodeFilter" class="form-control">
                        <option value="all">Todos os Equipamentos</option>
                        <option value="router">Roteadores</option>
                        <option value="switch">Switches</option>
                        <option value="access_point">Access Points</option>
                        <option value="server">Servidores</option>
                        <option value="firewall">Firewalls</option>
                        <option value="hub">Hubs</option>
                    </select>
                </div>
                
                <div class="control-group">
                    <label for="layoutSelect"><i class="fas fa-sitemap"></i> Layout:</label>
                    <select id="layoutSelect" class="form-control">
                        <option value="directed">Direcionado</option>
                        <option value="hierarchical">Hierárquico</option>
                        <option value="circular">Circular</option>
                    </select>
                </div>
                
                <div class="control-group">
                    <button id="togglePhysics" class="btn btn-secondary btn-sm">
                        <i class="fas fa-magic"></i> Física: Ligada
                    </button>
                </div>
            </div>


            <div class="network-legend">
                <h4><i class="fas fa-info-circle"></i> Legenda:</h4>
                <div class="legend-items">
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #3498db;"></div>
                        <span>Roteadores</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #2ecc71;"></div>
                        <span>Switches</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #e74c3c;"></div>
                        <span>Servidores</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #f39c12;"></div>
                        <span>Access Points</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #9b59b6;"></div>
                        <span>Firewalls</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #1abc9c;"></div>
                        <span>Hubs</span>
                    </div>
                </div>
                
                <div class="connection-legend">
                    <div class="legend-item">
                        <div class="legend-line" style="background-color: #4ecdc4;"></div>
                        <span>Ethernet</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-line" style="background-color: #ff6b6b;"></div>
                        <span>Fibra Óptica</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-line dashed"></div>
                        <span>Wireless</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-line" style="background-color: #96ceb4;"></div>
                        <span>Serial</span>
                    </div>
                </div>
            </div>


            <div class="network-container">
                <div id="network"></div>
            </div>


            <div class="info-panel" id="infoPanel">
                <div class="info-header">
                    <h4><i class="fas fa-info-circle"></i> Detalhes do Equipamento</h4>
                    <button id="closeInfo" class="btn btn-sm btn-secondary">&times;</button>
                </div>
                <div class="info-content" id="infoContent">
                    <p class="no-selection">Clique em um equipamento para ver os detalhes</p>
                </div>
            </div>

  
            <div class="network-stats">
                <div class="stat-item">
                    <i class="fas fa-server"></i>
                    <span class="stat-number" id="totalNodes"><?php echo count($nodes); ?></span>
                    <span class="stat-label">Equipamentos</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-plug"></i>
                    <span class="stat-number" id="totalEdges"><?php echo count($edges); ?></span>
                    <span class="stat-label">Conexões</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-network-wired"></i>
                    <span class="stat-number" id="connectedNodes">0</span>
                    <span class="stat-label">Conectados</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-unlink"></i>
                    <span class="stat-number" id="isolatedNodes">0</span>
                    <span class="stat-label">Isolados</span>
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

    .card-body {
        padding: 25px;
    }

    
    .view-controls {
        display: flex;
        gap: 10px;
        align-items: center;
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

    
    .network-controls {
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

    .control-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 150px;
    }

    .control-group label {
        font-weight: 500;
        color: var(--secondary);
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    
    .network-legend {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: var(--shadow);
        margin-bottom: 20px;
    }

    .network-legend h4 {
        margin: 0 0 15px 0;
        color: var(--secondary);
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .legend-items {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 15px;
    }

    .connection-legend {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        padding-top: 15px;
        border-top: 1px solid var(--border);
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 4px;
        border: 1px solid var(--border);
    }

    .legend-line {
        width: 30px;
        height: 3px;
        border-radius: 2px;
    }

    .legend-line.dashed {
        background: repeating-linear-gradient(
            to right,
            #666,
            #666 4px,
            transparent 4px,
            transparent 8px
        );
    }

    
    .network-container {
        background: white;
        border-radius: 12px;
        box-shadow: var(--shadow);
        margin-bottom: 20px;
        overflow: hidden;
        height: 600px;
        position: relative;
    }

    #network {
        width: 100%;
        height: 100%;
        border: 1px solid var(--border);
    }

    
    .info-panel {
        background: white;
        border-radius: 12px;
        box-shadow: var(--shadow);
        margin-bottom: 20px;
        display: none;
    }

    .info-header {
        padding: 15px 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--light);
    }

    .info-header h4 {
        margin: 0;
        color: var(--secondary);
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-content {
        padding: 20px;
    }

    .no-selection {
        color: var(--gray);
        text-align: center;
        margin: 0;
        font-style: italic;
    }

    
    .equipment-details {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .detail-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--border);
    }

    .detail-header .equipment-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .detail-header h5 {
        margin: 0 0 4px 0;
        color: var(--secondary);
        font-size: 1.1rem;
    }

    .ip-address {
        font-family: monospace;
        background: var(--light);
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 0.8rem;
        color: var(--gray);
    }

    .detail-info {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
    }

    .detail-row:not(:last-child) {
        border-bottom: 1px solid var(--border-light);
    }

    .detail-row strong {
        color: var(--secondary);
        font-size: 0.9rem;
    }

    .detail-row span {
        color: var(--gray);
        font-size: 0.9rem;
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

    .detail-actions {
        display: flex;
        gap: 8px;
        padding-top: 15px;
        border-top: 1px solid var(--border);
    }

    
    .network-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    .stat-item {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: var(--shadow);
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .stat-item i {
        font-size: 1.5rem;
        color: var(--primary);
    }

    .stat-number {
        font-size: 1.8rem;
        font-weight: bold;
        color: var(--secondary);
    }

    .stat-label {
        font-size: 0.875rem;
        color: var(--gray);
        text-transform: uppercase;
        letter-spacing: 0.5px;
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

    .empty-state-actions {
        display: flex;
        gap: 10px;
        justify-content: center;
        flex-wrap: wrap;
    }

    
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        line-height: 1;
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 0.8rem;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
    }

    .btn-primary:hover {
        background: var(--primary-dark);
    }

    .btn-secondary {
        background: var(--light);
        color: var(--secondary);
        border: 1px solid var(--border);
    }

    .btn-secondary:hover {
        background: var(--border-light);
    }

    .btn-warning {
        background: var(--warning);
        color: white;
    }

    .btn-warning:hover {
        background: var(--warning-dark);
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
        }
        
        .view-controls {
            flex-direction: column;
            align-items: flex-start;
            width: 100%;
        }
        
        .network-filters,
        .network-controls {
            flex-direction: column;
            align-items: stretch;
        }
        
        .filter-group,
        .control-group {
            min-width: auto;
        }
        
        .legend-items,
        .connection-legend {
            flex-direction: column;
            gap: 10px;
        }
        
        .network-stats {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .empty-state-actions {
            flex-direction: column;
            align-items: center;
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
        
        .network-container {
            height: 400px;
        }
        
        .network-stats {
            grid-template-columns: 1fr;
        }
    }
    </style>

    <?php if ($has_real_equipment): ?>
    <script>
    
    const networkData = {
        nodes: new vis.DataSet(<?php echo json_encode($nodes); ?>),
        edges: new vis.DataSet(<?php echo json_encode($edges); ?>)
    };

    
    const networkOptions = {
        nodes: {
            shape: 'box',
            size: 25,
            borderWidth: 2,
            shadow: true,
            font: {
                size: 12,
                face: 'Arial',
                color: '#333333'
            },
            margin: 10
        },
        edges: {
            width: 2,
            shadow: true,
            font: {
                size: 10,
                align: 'middle'
            },
            smooth: {
                type: 'continuous',
                roundness: 0.5
            }
        },
        physics: {
            enabled: true,
            stabilization: {
                iterations: 100
            },
            barnesHut: {
                gravitationalConstant: -8000,
                springConstant: 0.04,
                springLength: 95
            }
        },
        interaction: {
            hover: true,
            tooltipDelay: 200,
            navigationButtons: true,
            keyboard: true
        },
        layout: {
            improvedLayout: true
        }
    };

    
    let network = null;
    let container = document.getElementById('network');
    
    document.addEventListener('DOMContentLoaded', function() {
        network = new vis.Network(container, networkData, networkOptions);
        
        
        network.on("click", function(params) {
            if (params.nodes.length > 0) {
                const nodeId = params.nodes[0];
                const node = networkData.nodes.get(nodeId);
                showNodeInfo(node);
            } else {
                hideNodeInfo();
            }
        });

        network.on("doubleClick", function(params) {
            if (params.nodes.length > 0) {
                const nodeId = params.nodes[0];
                
                window.location.href = `equipment.php?action=view&id=${nodeId}`;
            }
        });

        network.on("afterDrawing", function(ctx) {
            updateNetworkStats();
        });

        
        setupControls();
        
        
        updateNetworkStats();
    });

    
    function showNodeInfo(node) {
        const infoContent = document.getElementById('infoContent');
        const infoPanel = document.getElementById('infoPanel');
        
        infoContent.innerHTML = `
            <div class="equipment-details">
                <div class="detail-header">
                    <div class="equipment-icon" style="background-color: ${node.color}">
                        <i class="fas ${node.data.icon}" style="color: white;"></i>
                    </div>
                    <div>
                        <h5>${node.label.split('\n')[0]}</h5>
                        <code class="ip-address">${node.data.ip}</code>
                    </div>
                </div>
                <div class="detail-info">
                    <div class="detail-row">
                        <strong>Tipo:</strong>
                        <span>${node.data.type.charAt(0).toUpperCase() + node.data.type.slice(1)}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Status:</strong>
                        <span class="status-badge status-${node.data.status}">
                            <i class="fas fa-circle"></i> ${node.data.status.charAt(0).toUpperCase() + node.data.status.slice(1)}
                        </span>
                    </div>
                    <div class="detail-row">
                        <strong>Local:</strong>
                        <span>${node.data.location}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Cliente:</strong>
                        <span>${node.data.client}</span>
                    </div>
                </div>
                <div class="detail-actions">
                    <a href="equipment.php?action=view&id=${node.id}" class="btn btn-sm btn-primary">
                        <i class="fas fa-eye"></i> Ver Detalhes
                    </a>
                    <a href="equipment.php?action=edit&id=${node.id}" class="btn btn-sm btn-warning">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                </div>
            </div>
        `;
        
        infoPanel.style.display = 'block';
    }

    
    function hideNodeInfo() {
        document.getElementById('infoPanel').style.display = 'none';
    }

    
    function updateNetworkStats() {
        const totalNodes = networkData.nodes.length;
        const totalEdges = networkData.edges.length;
        
        
        const connectedNodes = new Set();
        networkData.edges.forEach(edge => {
            connectedNodes.add(edge.from);
            connectedNodes.add(edge.to);
        });
        
        document.getElementById('totalNodes').textContent = totalNodes;
        document.getElementById('totalEdges').textContent = totalEdges;
        document.getElementById('connectedNodes').textContent = connectedNodes.size;
        document.getElementById('isolatedNodes').textContent = totalNodes - connectedNodes.size;
    }

 
    function setupControls() {
   
        document.getElementById('nodeFilter').addEventListener('change', function(e) {
            const filter = e.target.value;
            networkData.nodes.forEach(function(node) {
                const visible = (filter === 'all' || node.group === filter);
                networkData.nodes.update({id: node.id, hidden: !visible});
            });
        });

       
        document.getElementById('layoutSelect').addEventListener('change', function(e) {
            const layout = e.target.value;
            let options = {};
            
            if (layout === 'hierarchical') {
                options = {
                    layout: {
                        hierarchical: {
                            enabled: true,
                            direction: 'UD',
                            sortMethod: 'directed'
                        }
                    },
                    physics: {
                        enabled: false
                    }
                };
            } else if (layout === 'circular') {
                options = {
                    layout: {
                        randomSeed: undefined,
                        improvedLayout: true
                    },
                    physics: {
                        enabled: true
                    }
                };
              
                network.setOptions(options);
                network.stabilize();
            } else {
                options = {
                    layout: {
                        hierarchical: { enabled: false }
                    },
                    physics: {
                        enabled: true
                    }
                };
            }
            
            network.setOptions(options);
            if (layout !== 'hierarchical') {
                network.fit();
            }
        });

      
        document.getElementById('togglePhysics').addEventListener('click', function() {
            const physicsEnabled = !network.getOptions().physics.enabled;
            network.setOptions({physics: {enabled: physicsEnabled}});
            this.innerHTML = `<i class="fas fa-magic"></i> Física: ${physicsEnabled ? 'Ligada' : 'Desligada'}`;
            
            if (physicsEnabled) {
                network.stabilize();
            }
        });

        
        document.getElementById('fitNetwork').addEventListener('click', function() {
            network.fit({
                animation: {
                    duration: 1000,
                    easingFunction: 'easeInOutQuad'
                }
            });
        });

        document.getElementById('exportImage').addEventListener('click', function() {
       
            const physicsWasEnabled = network.getOptions().physics.enabled;
            network.setOptions({physics: {enabled: false}});
            
  
            setTimeout(() => {
                html2canvas(container, {
                    backgroundColor: '#ffffff',
                    scale: 2,
                    useCORS: true,
                    logging: false
                }).then(canvas => {
        
                    if (physicsWasEnabled) {
                        network.setOptions({physics: {enabled: true}});
                    }
                    
             
                    const link = document.createElement('a');
                    link.download = 'topologia-rede-' + new Date().toISOString().split('T')[0] + '.png';
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                }).catch(error => {
                    console.error('Erro ao exportar imagem:', error);
                    alert('Erro ao exportar imagem. Tente novamente.');
                 
                    if (physicsWasEnabled) {
                        network.setOptions({physics: {enabled: true}});
                    }
                });
            }, 500);
        });


        document.getElementById('closeInfo').addEventListener('click', function() {
            hideNodeInfo();
        });


        document.getElementById('clientFilter').addEventListener('change', function() {
            window.location.href = this.value ? `network.php?client_id=${this.value}` : 'network.php';
        });

        document.getElementById('locationFilter').addEventListener('change', function() {
            window.location.href = this.value ? `network.php?location_id=${this.value}` : 'network.php';
        });


        document.addEventListener('click', function(event) {
            const infoPanel = document.getElementById('infoPanel');
            if (!infoPanel.contains(event.target) && !event.target.closest('#network')) {
                hideNodeInfo();
            }
        });
    }
    </script>
    <?php endif; ?>
</body>
</html>