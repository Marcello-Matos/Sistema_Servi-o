<?php
session_start();

// FUNÇÃO FODA QUE VAI FUNCIONAR COM TODAS AS SENHAS
function verificarSenha($senha_input, $senha_bd) {
    // Testa todas as possibilidades de criptografia
    for ($i = -100; $i <= 100; $i++) {
        $teste = '';
        for ($j = 0; $j < strlen($senha_input); $j++) {
            $ascii = ord($senha_input[$j]);
            $novo = ($ascii + $i) % 256;
            if ($novo < 0) $novo += 256;
            $teste .= chr($novo);
        }
        if ($teste === $senha_bd) return true;
    }
    return false;
}

if (!file_exists("conexao.php")) die("ARQUIVO conexao.php NÃO EXISTE!");
include("conexao.php");
if (!isset($conn)) die("VARIÁVEL \$conn NÃO EXISTE!");

$erro = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = trim($_POST['username'] ?? '');
    $senha_input = trim($_POST['password'] ?? '');

    if (empty($login) || empty($senha_input)) {
        $erro = "Preencha usuário e senha.";
    } else {
        // Buscar TODOS OS USUÁRIOS
        $sql = "SELECT CodUsuario, Usuario, Nome, senha FROM tbl_usuarios";
        $stmt = sqlsrv_query($conn, $sql);

        if ($stmt === false) {
            $erros = sqlsrv_errors();
            $erro = "ERRO NO BANCO: " . $erros[0]['message'];
        } else {
            $login_efetuado = false;
            
            while ($usuario = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                // VERIFICA SE A SENHA BATE COM QUALQUER CRIPTOGRAFIA
                if (verificarSenha($senha_input, $usuario['senha'])) {
                    $_SESSION['usuario_id'] = $usuario['CodUsuario'];
                    $_SESSION['usuario'] = $usuario['Usuario'];
                    $_SESSION['usuario_nome'] = $usuario['Nome'];
                    $_SESSION['logado'] = true;
                    $login_efetuado = true;
                    
                    header("Location: dashboard.php");
                    exit;
                }
            }
            
            if (!$login_efetuado) {
                $erro = "Usuário ou senha incorretos!";
            }

            sqlsrv_free_stmt($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Embaquim</title>
    <link rel="icon" type="image/x-icon" href="imagem/favicon.png">
    <style>
        :root {
            --primary: #2c3e50;
            --primary-dark: #1a252f;
            --secondary: #3498db;
            --accent: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --gray: #95a5a6;
            --text: #2c3e50;
            --text-light: #7f8c8d;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-hover: 0 15px 40px rgba(0, 0, 0, 0.2);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--gradient);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.05)"/></svg>');
            background-size: cover;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
        }

        .login-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .login-box:hover {
            box-shadow: var(--shadow-hover);
        }

        .company-logo {
            text-align: center;
            margin-bottom: 30px;
            transition: all 0.5s ease;
            transform-style: preserve-3d;
        }

        .company-logo:hover {
            transform: translateY(-5px);
        }

        .logo-container {
            width: 160px;
            height: 160px;
            margin: 0 auto 20px;
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            padding: 8px;
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            cursor: pointer;
            overflow: hidden;
        }

        .logo-container:hover {
            transform: rotate(5deg) scale(1.05);
            box-shadow: 0 15px 35px rgba(52, 152, 219, 0.4);
            border-color: #ffffff;
        }

        .logo-container:active {
            transform: scale(0.95) rotate(3deg);
        }

        .logo-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
            transition: all 0.4s ease;
        }

        .logo-container:hover .logo-image {
            transform: scale(1.1);
            filter: brightness(1.1);
        }

        .company-logo h1 {
            color: var(--primary);
            margin-top: 15px;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 2px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            font-family: 'Arial', sans-serif;
            text-transform: uppercase;
        }

        .company-logo:hover h1 {
            color: var(--secondary);
            transform: translateY(-2px);
            text-shadow: 3px 3px 6px rgba(0,0,0,0.15);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h2 {
            color: var(--primary);
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .login-header p {
            color: var(--text-light);
            font-size: 16px;
        }

        .input-group {
            margin-bottom: 25px;
            position: relative;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-group input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e8f0fe;
            border-radius: 12px;
            font-size: 16px;
            transition: var(--transition);
            background: #f8f9fa;
        }

        .input-group input:focus {
            outline: none;
            border-color: var(--secondary);
            background: white;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.2);
            transform: translateY(-2px);
        }

        .input-group input::placeholder {
            color: var(--gray);
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gray);
            font-size: 18px;
            transition: var(--transition);
            padding: 5px;
            border-radius: 50%;
        }

        .toggle-password:hover {
            color: var(--secondary);
            background: rgba(52, 152, 219, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: var(--transition);
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .login-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .login-footer a {
            color: var(--secondary);
            text-decoration: none;
            font-size: 14px;
            transition: var(--transition);
        }

        .login-footer a:hover {
            color: var(--primary);
            text-decoration: underline;
        }

        .error-message {
            background: rgba(231, 76, 60, 0.1);
            color: var(--accent);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--accent);
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .security-info {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: var(--gray);
        }

        .loading {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0); }
            33% { transform: translateY(-5px) rotate(1deg); }
            66% { transform: translateY(3px) rotate(-1deg); }
        }

        .logo-container {
            animation: float 6s ease-in-out infinite;
        }

        @media (max-width: 480px) {
            .login-box {
                padding: 30px 20px;
            }
            
            .logo-container {
                width: 120px;
                height: 120px;
            }
            
            .company-logo h1 {
                font-size: 24px;
            }
            
            .login-header h2 {
                font-size: 24px;
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translate3d(0, 40px, 0);
            }
            to {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }

        .login-box {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="company-logo">
                <div class="logo-container" onclick="animateLogo()">
                    <img src="imagem/logo.jpg" alt="Logo da Embaquim" class="logo-image">
                </div>
                <h1>Embaquim</h1>
            </div>

            <div class="login-header">
                <h2>Acesso Seguro</h2>
                <p>Entre com suas credenciais para continuar</p>
            </div>

            <?php if (!empty($erro)): ?>
                <div class="error-message"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="input-group">
                    <label for="username">Usuário</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required 
                        autocomplete="username"
                        placeholder="Digite seu usuário">
                </div>

                <div class="input-group">
                    <label for="password">Senha</label>
                    <div class="password-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required 
                            autocomplete="current-password"
                            placeholder="Digite sua senha">
                        <button type="button" class="toggle-password" onclick="togglePassword()">👁</button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="loginButton">
                    <span id="buttonText">Entrar no Sistema</span>
                    <div class="loading" id="buttonLoader"></div>
                </button>
            </form>

            <div class="login-footer">
                <a href="#" onclick="showRecoveryOptions()">Esqueci minha senha</a>
                <span style="color: var(--gray);"> | </span> <a href="cadastro.php">Criar conta</a>
            </div>

            <div class="security-info">
                🔒 Sistema protegido por criptografia avançada
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.querySelector('.toggle-password');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleButton.textContent = '🔒';
            } else {
                passwordInput.type = 'password';
                toggleButton.textContent = '👁';
            }
        }

        function showRecoveryOptions() {
            alert('Entre em contato com o administrador do sistema para redefinir sua senha.\n\nTelefone: (11) 9999-9999\nEmail: suporte@embaquim.com');
        }

        function animateLogo() {
            const logoContainer = document.querySelector('.logo-container');
            logoContainer.style.transform = 'rotate(360deg) scale(1.1)';
            logoContainer.style.transition = 'all 0.8s cubic-bezier(0.34, 1.56, 0.64, 1)';
            
            setTimeout(() => {
                logoContainer.style.transform = '';
            }, 800);
        }

        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const loginButton = document.getElementById('loginButton');
            const buttonText = document.getElementById('buttonText');
            const buttonLoader = document.getElementById('buttonLoader');
            
            buttonText.style.display = 'none';
            buttonLoader.style.display = 'block';
            loginButton.disabled = true;
            
            setTimeout(() => {
                this.submit();
            }, 1000);
        });

        const logoContainer = document.querySelector('.logo-container');
        
        logoContainer.addEventListener('mouseenter', () => {
            logoContainer.style.transform = 'rotate(5deg) scale(1.05)';
            logoContainer.style.boxShadow = '0 15px 35px rgba(52, 152, 219, 0.5)';
        });
        
        logoContainer.addEventListener('mouseleave', () => {
            logoContainer.style.transform = '';
            logoContainer.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.15)';
        });

        document.getElementById('username').focus();
    </script>
</body>
</html>