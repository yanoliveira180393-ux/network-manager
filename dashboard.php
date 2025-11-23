<?php
// dashboard.php - VERSÃO CORRIGIDA COM MENU LATERAL
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';
require_once 'models/Client.php';
require_once 'models/Location.php';  
require_once 'models/Equipment.php';
checkAuth();

$database = new Database();
$db = $database->getConnection();

// Estatísticas para o dashboard
$client = new Client($db);
$clients_count = $client->getCount();

$location = new Location($db);
$locations_count = $location->getCount();

$equipment = new Equipment($db);
$equipment_count = $equipment->getCount();
$equipment_by_type = $equipment->getCountByType();

// Últimos equipamentos adicionados
$latest_equipment = $equipment->getLatest(5);
?>

<?php include 'views/header.php'; ?>

<div class="container">
    <!-- Cabeçalho da Página -->
    <div class="page-header">
        <div class="header-title">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
            <p>Bem-vindo de volta, <?php echo $_SESSION['user_name']; ?>!</p>
        </div>
        <div class="header-actions">
            <div class="view-controls">
                <a href="network.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-project-diagram"></i> Visualizar Rede
                </a>
            </div>
        </div>
    </div>

    <!-- Cards de Estatísticas -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon clients">
                <i class="fas fa-building"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $clients_count; ?></h3>
                <p>Clientes</p>
            </div>
            <a href="clients.php" class="stat-link"></a>
        </div>

        <div class="stat-card">
            <div class="stat-icon locations">
                <i class="fas fa-map-marker-alt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $locations_count; ?></h3>
                <p>Locais</p>
            </div>
            <a href="locations.php" class="stat-link"></a>
        </div>

        <div class="stat-card">
            <div class="stat-icon equipment">
                <i class="fas fa-server"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $equipment_count; ?></h3>
                <p>Equipamentos</p>
            </div>
            <a href="equipment.php" class="stat-link"></a>
        </div>

        <div class="stat-card">
            <div class="stat-icon connections">
                <i class="fas fa-plug"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $equipment_count > 0 ? $equipment_count - 1 : 0; ?></h3>
                <p>Conexões</p>
            </div>
            <a href="connections.php" class="stat-link"></a>
        </div>
    </div>

    <div class="dashboard-content">
        <!-- Gráfico de Equipamentos por Tipo -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> Equipamentos por Tipo</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($equipment_by_type)): ?>
                    <div class="equipment-chart">
                        <?php foreach ($equipment_by_type as $type): ?>
                            <div class="chart-item">
                                <div class="chart-bar" style="width: <?php echo ($type['count'] / max($equipment_count, 1)) * 100; ?>%"></div>
                                <div class="chart-info">
                                    <span class="chart-label">
                                        <i class="fas <?php echo $type['icon']; ?>"></i>
                                        <?php echo ucfirst($type['type']); ?>
                                    </span>
                                    <span class="chart-count"><?php echo $type['count']; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-server fa-2x"></i>
                        <p>Nenhum equipamento cadastrado</p>
                        <a href="equipment.php?action=create" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Cadastrar Equipamento
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Últimos Equipamentos -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-clock"></i> Últimos Equipamentos</h3>
                <a href="equipment.php" class="btn btn-sm btn-primary">Ver Todos</a>
            </div>
            <div class="card-body">
                <div class="equipment-list">
                    <?php if ($latest_equipment && $latest_equipment->rowCount() > 0): ?>
                        <?php while ($row = $latest_equipment->fetch()): ?>
                            <div class="equipment-item">
                                <div class="equipment-icon">
                                    <i class="fas <?php echo $equipment->getTypeIcon($row['type']); ?>"></i>
                                </div>
                                <div class="equipment-info">
                                    <strong><?php echo htmlspecialchars($row['hostname']); ?></strong>
                                    <span><?php echo htmlspecialchars($row['ip_address']); ?></span>
                                    <small><?php echo htmlspecialchars($row['location_name']); ?></small>
                                </div>
                                <div class="equipment-status status-<?php echo $row['status']; ?>">
                                    <i class="fas fa-circle"></i>
                                    <?php echo ucfirst($row['status']); ?>
                                </div>
                                <a href="equipment.php?action=view&id=<?php echo $row['id']; ?>" class="equipment-link"></a>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-server fa-2x"></i>
                            <p>Nenhum equipamento cadastrado ainda.</p>
                            <a href="equipment.php?action=create" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Cadastrar Equipamento
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Ações Rápidas -->
    <div class="quick-actions">
        <h3><i class="fas fa-bolt"></i> Ações Rápidas</h3>
        <div class="actions-grid">
            <a href="clients.php?action=create" class="action-card">
                <i class="fas fa-plus"></i>
                <span>Novo Cliente</span>
            </a>
            <a href="locations.php?action=create" class="action-card">
                <i class="fas fa-map-marker-plus"></i>
                <span>Novo Local</span>
            </a>
            <a href="equipment.php?action=create" class="action-card">
                <i class="fas fa-server"></i>
                <span>Novo Equipamento</span>
            </a>
            <a href="network.php" class="action-card">
                <i class="fas fa-project-diagram"></i>
                <span>Visualizar Rede</span>
            </a>
        </div>
    </div>
</div>

<?php include 'views/footer.php'; ?>

<style>
/* Ajustes específicos para o dashboard com menu lateral */
.dashboard-header {
    text-align: center;
    margin-bottom: 30px;
    padding: 30px;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    border-radius: 12px;
    box-shadow: var(--shadow);
}

.dashboard-header h1 {
    margin-bottom: 10px;
    font-size: 2rem;
}

.dashboard-header p {
    font-size: 1.1rem;
    opacity: 0.9;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--shadow);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.stat-card .stat-link {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.stat-icon {
    width: 70px;
    height: 70px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    color: white;
    flex-shrink: 0;
}

.stat-icon.clients { background: linear-gradient(135deg, #667eea, #764ba2); }
.stat-icon.locations { background: linear-gradient(135deg, #f093fb, #f5576c); }
.stat-icon.equipment { background: linear-gradient(135deg, #4facfe, #00f2fe); }
.stat-icon.connections { background: linear-gradient(135deg, #43e97b, #38f9d7); }

.stat-info h3 {
    font-size: 2.5rem;
    color: var(--secondary);
    margin-bottom: 5px;
    font-weight: 700;
}

.stat-info p {
    color: var(--gray);
    font-size: 0.9rem;
    font-weight: 500;
}

.dashboard-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-bottom: 30px;
}

.dashboard-card {
    background: white;
    border-radius: 12px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.dashboard-card .card-header {
    padding: 20px 25px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.dashboard-card .card-header h3 {
    color: var(--secondary);
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.dashboard-card .card-body {
    padding: 25px;
}

.equipment-chart {
    space-y: 15px;
}

.chart-item {
    margin-bottom: 15px;
}

.chart-bar {
    height: 8px;
    background: linear-gradient(90deg, var(--primary), var(--primary-dark));
    border-radius: 4px;
    margin-bottom: 8px;
    transition: width 0.5s ease;
}

.chart-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.9rem;
}

.chart-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    color: var(--secondary);
}

.chart-count {
    background: var(--light);
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--gray);
}

.equipment-list {
    space-y: 12px;
}

.equipment-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid var(--border);
    transition: all 0.2s ease;
    position: relative;
}

.equipment-item:hover {
    background: var(--light);
    border-color: var(--primary);
}

.equipment-item .equipment-link {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.equipment-icon {
    width: 40px;
    height: 40px;
    background: var(--light);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    font-size: 1rem;
    flex-shrink: 0;
}

.equipment-info {
    flex: 1;
}

.equipment-info strong {
    display: block;
    color: var(--secondary);
    margin-bottom: 3px;
    font-size: 0.95rem;
}

.equipment-info span {
    font-size: 0.85rem;
    color: var(--gray);
    display: block;
    margin-bottom: 2px;
}

.equipment-info small {
    font-size: 0.75rem;
    color: var(--gray);
}

.equipment-status {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.75rem;
    font-weight: 500;
    padding: 5px 10px;
    border-radius: 12px;
    flex-shrink: 0;
}

.status-active { background: #d1fae5; color: #065f46; }
.status-maintenance { background: #fef3c7; color: #92400e; }
.status-offline { background: #fef2f2; color: #dc2626; }

.quick-actions {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--shadow);
}

.quick-actions h3 {
    color: var(--secondary);
    margin-bottom: 20px;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.action-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 25px 15px;
    background: var(--light);
    border-radius: 10px;
    text-decoration: none;
    color: var(--secondary);
    transition: all 0.3s ease;
    gap: 12px;
    border: 2px solid transparent;
}

.action-card:hover {
    background: var(--primary);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(37, 99, 235, 0.3);
    border-color: var(--primary);
}

.action-card i {
    font-size: 2rem;
}

.action-card span {
    font-size: 0.9rem;
    font-weight: 500;
    text-align: center;
}

.empty-state {
    text-align: center;
    padding: 30px 20px;
    color: var(--gray);
}

.empty-state i {
    margin-bottom: 15px;
    color: var(--border);
}

.empty-state p {
    margin-bottom: 15px;
}

/* Responsividade */
@media (max-width: 1024px) {
    .dashboard-content {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .actions-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-header {
        padding: 20px;
    }
    
    .dashboard-header h1 {
        font-size: 1.5rem;
    }
    
    .stat-card {
        padding: 20px;
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
    }
    
    .stat-info h3 {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .container {
        padding: 15px;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .equipment-item {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .equipment-status {
        align-self: center;
    }
}
</style>