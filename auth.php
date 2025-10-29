<?php
// auth.php - Funções de autenticação

function login($username, $password) {
    // Configurações do banco de dados
    $host = 'localhost';
    $dbname = 'SISTEMASERVICO';
    $dbuser = 'root';
    $dbpass = '';
    
    try {
        // Conectar ao banco de dados
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $dbuser, $dbpass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Buscar usuário
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE username = ? AND ativo = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Login bem-sucedido
            session_start();
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nome_completo'] = $user['nome_completo'];
            $_SESSION['login_time'] = time();
            
            // Atualizar último login
            $updateStmt = $pdo->prepare("UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?");
            $updateStmt->execute([$user['id']]);
            
            return true;
        }
        return false;
    } catch (PDOException $e) {
        // Fallback para login estático
        if ($username === 'admin' && $password === 'senha123') {
            session_start();
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = 'admin';
            $_SESSION['nome_completo'] = 'Administrador do Sistema';
            $_SESSION['login_time'] = time();
            return true;
        }
        return false;
    }
}

function verificarSessao() {
    session_start();
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        header('Location: login.php');
        exit;
    }
    
    // Verificar se a sessão expirou (30 minutos)
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 1800)) {
        session_unset();
        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }
    
    // Atualizar tempo da sessão
    $_SESSION['login_time'] = time();
}
?>