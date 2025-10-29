<?php
// conexao.php - Conexão com o banco de dados
$host = 'localhost';
$dbname = 'SISTEMASERVICO';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8mb4");
    
    // Verificar/criar tabela de usuários se não existir
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'usuarios'")->fetch();
    if (!$tableCheck) {
        $pdo->exec("CREATE TABLE usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            nome_completo VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ultimo_login TIMESTAMP NULL,
            ativo TINYINT(1) DEFAULT 1
        )");
        
        // Inserir usuário padrão
        $passwordHash = password_hash('senha123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (username, password_hash, nome_completo, email) 
                              VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', $passwordHash, 'Administrador', 'admin@sistema.com']);
    }
} catch(PDOException $e) {
    die("Erro de conexão: " . $e->getMessage());
}
?>