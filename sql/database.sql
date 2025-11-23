-- sql/database.sql
SET FOREIGN_KEY_CHECKS = 0;
DROP DATABASE IF EXISTS network_manager;
CREATE DATABASE network_manager;
USE network_manager;

-- Tabela de usuários
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de clientes
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact_email VARCHAR(100),
    phone VARCHAR(20),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de locais
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_client_id (client_id)
);

-- Tabela de equipamentos
CREATE TABLE equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_id INT NOT NULL,
    type ENUM('router', 'switch', 'hub', 'access_point', 'server', 'firewall') NOT NULL,
    hostname VARCHAR(100) NOT NULL,
    ip_address VARCHAR(15) NOT NULL,
    subnet_mask VARCHAR(15) NOT NULL,
    gateway VARCHAR(15),
    username VARCHAR(50) NOT NULL,
    password TEXT NOT NULL,
    notes TEXT,
    status ENUM('active', 'maintenance', 'offline') DEFAULT 'active',
    model VARCHAR(100),
    serial_number VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_hostname (location_id, hostname),
    INDEX idx_location_id (location_id),
    INDEX idx_type (type),
    INDEX idx_status (status)
);

-- Tabela de conexões
CREATE TABLE connections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_equipment_id INT NOT NULL,
    target_equipment_id INT NOT NULL,
    connection_type ENUM('ethernet', 'fiber', 'wireless', 'serial') NOT NULL,
    source_interface VARCHAR(50),
    target_interface VARCHAR(50),
    bandwidth VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (target_equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    UNIQUE KEY unique_connection (source_equipment_id, target_equipment_id),
    INDEX idx_source_equipment (source_equipment_id),
    INDEX idx_target_equipment (target_equipment_id),
    INDEX idx_connection_type (connection_type)
);

-- Inserir usuário admin padrão (senha: "password")
INSERT INTO users (name, email, password) VALUES 
('Administrador', 'admin@network.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Inserir dados de exemplo
INSERT INTO clients (name, contact_email, phone, notes) VALUES 
('Empresa ABC Ltda', 'contato@empresaabc.com', '(11) 9999-8888', 'Cliente corporativo - Matriz São Paulo'),
('Comércio XYZ ME', 'vendas@comercioxyz.com', '(11) 7777-6666', 'Pequena empresa - Comércio varejista');

INSERT INTO locations (client_id, name, address, description) VALUES 
(1, 'Matriz - São Paulo', 'Av. Paulista, 1000 - São Paulo/SP', 'Sede principal da empresa'),
(1, 'Filial - Campinas', 'Rua das Flores, 500 - Campinas/SP', 'Filial interior - Data Center'),
(2, 'Loja Centro', 'Rua XV de Novembro, 200 - São Paulo/SP', 'Loja física no centro da cidade');

INSERT INTO equipment (location_id, type, hostname, ip_address, subnet_mask, gateway, username, password, status, model, serial_number) VALUES 
(1, 'router', 'router-01', '192.168.1.1', '255.255.255.0', '', 'admin', 'encrypted_password', 'active', 'Mikrotik RB750', 'MTK001'),
(1, 'switch', 'switch-piso1', '192.168.1.10', '255.255.255.0', '192.168.1.1', 'admin', 'encrypted_password', 'active', 'Cisco Catalyst 2960', 'CIS001'),
(1, 'access_point', 'ap-recepcao', '192.168.1.50', '255.255.255.0', '192.168.1.1', 'admin', 'encrypted_password', 'active', 'Ubiquiti UAP-AC-Lite', 'UBNT001'),
(2, 'server', 'servidor-nas', '192.168.2.100', '255.255.255.0', '192.168.2.1', 'admin', 'encrypted_password', 'active', 'Dell PowerEdge R740', 'DEL001');

INSERT INTO connections (source_equipment_id, target_equipment_id, connection_type, source_interface, target_interface, bandwidth, notes) VALUES 
(1, 2, 'ethernet', 'ether1', 'gi0/1', '1Gbps', 'Conexão principal roteador-switch'),
(2, 3, 'ethernet', 'gi0/24', 'eth0', '1Gbps', 'Conexão switch-access point'),
(2, 4, 'fiber', 'gi0/48', 'sfp1', '10Gbps', 'Conexão fibra entre matriz e filial');

SET FOREIGN_KEY_CHECKS = 1;