<?php
// views/sidebar.php - MENU LATERAL COMPLETAMENTE CORRIGIDO
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<aside class="sidebar-main">
    <div class="sidebar-main-header">
        <div class="sidebar-main-logo">
            <i class="fas fa-network-wired"></i>
            <span>Network Manager</span>
        </div>
        <button class="sidebar-main-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <nav class="sidebar-main-nav">
        <ul class="sidebar-main-menu">
            <li class="sidebar-main-item">
                <a href="dashboard.php" class="sidebar-main-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-main-item">
                <a href="clients.php" class="sidebar-main-link <?php echo $current_page == 'clients.php' ? 'active' : ''; ?>">
                    <i class="fas fa-building"></i>
                    <span>Clientes</span>
                </a>
            </li>
            <li class="sidebar-main-item">
                <a href="locations.php" class="sidebar-main-link <?php echo $current_page == 'locations.php' ? 'active' : ''; ?>">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Locais</span>
                </a>
            </li>
            <li class="sidebar-main-item">
                <a href="equipment.php" class="sidebar-main-link <?php echo $current_page == 'equipment.php' ? 'active' : ''; ?>">
                    <i class="fas fa-server"></i>
                    <span>Equipamentos</span>
                </a>
            </li>
            <li class="sidebar-main-item">
                <a href="connections.php" class="sidebar-main-link <?php echo $current_page == 'connections.php' ? 'active' : ''; ?>">
                    <i class="fas fa-plug"></i>
                    <span>Conexões</span>
                </a>
            </li>
            <li class="sidebar-main-item">
                <a href="network.php" class="sidebar-main-link <?php echo $current_page == 'network.php' ? 'active' : ''; ?>">
                    <i class="fas fa-project-diagram"></i>
                    <span>Visualizar Rede</span>
                </a>
            </li>
            <li class="sidebar-main-item">
                <a href="users.php" class="sidebar-main-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Usuários</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-main-footer">
        <div class="sidebar-main-user">
            <div class="sidebar-main-user-info">
                <i class="fas fa-user-circle"></i>
                <div class="sidebar-main-user-details">
                    <span class="sidebar-main-user-name"><?php echo $_SESSION['user_name']; ?></span>
                    <span class="sidebar-main-user-role">
                        <?php 
                        $role_text = 'Usuário';
                        if ($_SESSION['user_role'] == 'admin') $role_text = 'Administrador';
                        elseif ($_SESSION['user_role'] == 'viewer') $role_text = 'Visualizador';
                        echo $role_text;
                        ?>
                    </span>
                </div>
            </div>
            <a href="logout.php" class="sidebar-main-logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</aside>

<!-- Overlay para mobile -->
<div class="sidebar-main-overlay" id="sidebarOverlay"></div>

<style>
/* RESET COMPLETO PARA O SIDEBAR - NÃO USA CLASSES GENÉRICAS */
.sidebar-main {
    position: fixed;
    top: 0;
    left: 0;
    width: 250px;
    height: 100vh;
    background: #1f2937;
    color: white;
    transition: all 0.3s ease;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.sidebar-main.collapsed {
    width: 60px;
}

.sidebar-main-header {
    padding: 20px 15px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.sidebar-main-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    color: white;
    font-weight: 600;
    font-size: 1.1rem;
}

.sidebar-main-logo i {
    font-size: 1.3rem;
    color: #3b82f6;
}

.sidebar-main-toggle {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    padding: 5px;
    border-radius: 4px;
    transition: background 0.2s ease;
}

.sidebar-main-toggle:hover {
    background: rgba(255,255,255,0.1);
}

.sidebar-main.collapsed .sidebar-main-logo span,
.sidebar-main.collapsed .sidebar-main-link span,
.sidebar-main.collapsed .sidebar-main-user-details,
.sidebar-main.collapsed .sidebar-main-user-role {
    display: none;
}

.sidebar-main-nav {
    flex: 1;
    padding: 20px 0;
    overflow-y: auto;
}

/* MENU - GARANTIR QUE FIQUE UM ABAIXO DO OUTRO */
.sidebar-main-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-main-item {
    display: block;
    margin: 0;
    padding: 0;
    width: 100%;
}

.sidebar-main-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
    width: 100%;
    box-sizing: border-box;
}

.sidebar-main-link:hover {
    background: rgba(255,255,255,0.05);
    color: white;
    border-left-color: #3b82f6;
}

.sidebar-main-link.active {
    background: #3b82f6;
    color: white;
    border-left-color: #1d4ed8;
}

.sidebar-main-link i {
    width: 20px;
    text-align: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.sidebar-main-link span {
    flex: 1;
}


.sidebar-main-footer {
    padding: 15px;
    border-top: 1px solid rgba(255,255,255,0.1);
}

.sidebar-main-user {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.sidebar-main-user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
}

.sidebar-main-user-info i {
    font-size: 2rem;
    color: #3b82f6;
}

.sidebar-main-user-details {
    display: flex;
    flex-direction: column;
}

.sidebar-main-user-name {
    font-weight: 500;
    font-size: 0.9rem;
}

.sidebar-main-user-role {
    font-size: 0.75rem;
    color: rgba(255,255,255,0.7);
}

.sidebar-main-logout {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 35px;
    height: 35px;
    background: rgba(255,255,255,0.1);
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
}

.sidebar-main-logout:hover {
    background: #ef4444;
    transform: scale(1.05);
}

/* OVERLAY PARA MOBILE */
.sidebar-main-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 999;
    display: none;
}


.main-content {
    margin-left: 250px;
    transition: margin-left 0.3s ease;
    min-height: 100vh;
    background: #f8fafc;
}

.main-content.expanded {
    margin-left: 60px;
}

@media (max-width: 768px) {
    .sidebar-main {
        transform: translateX(-100%);
        width: 250px;
    }
    
    .sidebar-main.mobile-open {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
    
    .main-content.expanded {
        margin-left: 0;
    }
    
    .sidebar-main-overlay.mobile-open {
        display: block;
    }
}

.sidebar-main-nav::-webkit-scrollbar {
    width: 4px;
}

.sidebar-main-nav::-webkit-scrollbar-track {
    background: rgba(255,255,255,0.1);
}

.sidebar-main-nav::-webkit-scrollbar-thumb {
    background: #3b82f6;
    border-radius: 2px;
}

.sidebar-main-nav::-webkit-scrollbar-thumb:hover {
    background: #1d4ed8;
}


.sidebar-main * {
    box-sizing: border-box;
}

.sidebar-main-menu,
.sidebar-main-menu > * {
    display: block !important;
    float: none !important;
}

.sidebar-main-item {
    display: block !important;
    float: none !important;
    clear: both !important;
    width: 100% !important;
}

.sidebar-main-menu {
    display: block !important;
}

.sidebar-main-item {
    display: list-item !important;
    float: none !important;
}

.sidebar-main-link {
    display: flex !important;
    width: 100% !important;
}


.sidebar-main-menu {
    display: block !important;
    flex-direction: column !important;
}

.sidebar-main-item {
    display: block !important;
    flex: none !important;
}

.sidebar-main .sidebar-main-menu,
.sidebar-main .sidebar-main-item,
.sidebar-main .sidebar-main-link {
    display: block !important;
    float: none !important;
}

.sidebar-main .sidebar-main-item {
    display: list-item !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar-main');
    const mainContent = document.querySelector('.main-content');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    // Toggle sidebar
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            if (mainContent) {
                mainContent.classList.toggle('expanded');
            }
        });
    }
    
    // Fechar sidebar no mobile
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('mobile-open');
        });
    }
    
    // Auto-close sidebar no mobile ao clicar em um link
    if (window.innerWidth <= 768) {
        const navLinks = document.querySelectorAll('.sidebar-main-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                sidebar.classList.remove('mobile-open');
                if (sidebarOverlay) {
                    sidebarOverlay.classList.remove('mobile-open');
                }
            });
        });
    }
    
    // Ajustar sidebar no resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('mobile-open');
            }
        }
    });
});
</script>