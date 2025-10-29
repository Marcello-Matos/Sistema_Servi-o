<?php
// cadastro.php
session_start();
include("conexao.php"); // arquivo de conexão ($mysqli)

// Variáveis de retorno
$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username         = $_POST['username'] ?? '';
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email            = $_POST['email'] ?? '';
    $nome             = $_POST['nome'] ?? '';
    
    // Validações básicas
    if (empty($username) || empty($password) || empty($confirm_password) || empty($email) || empty($nome)) {
        $erro = 'Todos os campos são obrigatórios.';
    } elseif ($password !== $confirm_password) {
        $erro = 'As senhas não coincidem.';
    } elseif (strlen($password) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } else {
        // Verificar se usuário ou email já existem
        $check = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $erro = 'Usuário ou e-mail já cadastrados.';
        } else {
            // CORREÇÃO: Usar $password em vez de $senha
            $senha_hash = password_hash($password, PASSWORD_DEFAULT);

            // Inserir usuário
            $stmt = $mysqli->prepare("INSERT INTO usuarios (username, password_hash, nome_completo, email, data_criacao, ativo) 
                                      VALUES (?, ?, ?, ?, NOW(), 1)");
            $stmt->bind_param("ssss", $username, $senha_hash, $nome, $email);

            if ($stmt->execute()) {
                $sucesso = 'Cadastro realizado com sucesso! Você já pode fazer login.';
                // Limpar campos do formulário após sucesso
                $username = $email = $nome = '';
                header("refresh:3;url=login.php");
            } else {
                $erro = 'Erro ao cadastrar: ' . $stmt->error;
            }
        }
    }
}

// Gerar token CSRF (boa prática)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro | Embaquim</title>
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

        .register-container {
            width: 100%;
            max-width: 500px;
        }

        .register-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .register-box:hover {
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
            width: 120px;
            height: 120px;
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
            font-size: 28px;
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

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-header h2 {
            color: var(--primary);
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .register-header p {
            color: var(--text-light);
            font-size: 16px;
        }

        .input-group {
            margin-bottom: 20px;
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
            padding: 14px 18px;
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

        .password-strength {
            margin-top: 8px;
            height: 6px;
            border-radius: 3px;
            background: #eee;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 3px;
        }

        .password-weak .password-strength-bar {
            background: var(--accent);
            width: 33%;
        }

        .password-medium .password-strength-bar {
            background: var(--warning);
            width: 66%;
        }

        .password-strong .password-strength-bar {
            background: var(--success);
            width: 100%;
        }

        .password-strength-text {
            font-size: 12px;
            margin-top: 4px;
            color: var(--text-light);
        }

        .btn-register {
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

        .btn-register::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: var(--transition);
        }

        .btn-register:hover::before {
            left: 100%;
        }

        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .register-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .register-footer a {
            color: var(--secondary);
            text-decoration: none;
            font-size: 14px;
            transition: var(--transition);
        }

        .register-footer a:hover {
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

        .success-message {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--success);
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

        /* Efeito de flutuação contínua para o logo */
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0); }
            33% { transform: translateY(-5px) rotate(1deg); }
            66% { transform: translateY(3px) rotate(-1deg); }
        }

        .logo-container {
            animation: float 6s ease-in-out infinite;
        }

        /* Responsividade */
        @media (max-width: 480px) {
            .register-box {
                padding: 30px 20px;
            }
            
            .logo-container {
                width: 100px;
                height: 100px;
            }
            
            .company-logo h1 {
                font-size: 22px;
            }
            
            .register-header h2 {
                font-size: 24px;
            }
        }

        /* Animações de entrada */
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

        .register-box {
            animation: fadeInUp 0.6s ease-out;
        }

        .terms {
            margin-top: 15px;
            font-size: 14px;
            color: var(--text-light);
        }

        .terms a {
            color: var(--secondary);
            text-decoration: none;
        }

        .terms a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <div class="company-logo">
                <div class="logo-container" onclick="animateLogo()">
                    <img src="imagem/logo.jpg" alt="Logo da Embaquim" class="logo-image">
                </div>
                <h1>Embaquim</h1>
            </div>

            <div class="register-header">
                <h2>Criar Nova Conta</h2>
                <p>Preencha os dados abaixo para se cadastrar</p>
            </div>

            <?php if (!empty($erro)): ?>
                <div class="error-message"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <?php if (!empty($sucesso)): ?>
                <div class="success-message"><?= htmlspecialchars($sucesso) ?></div>
            <?php endif; ?>

            <form method="POST" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="input-group">
                    <label for="nome">Nome Completo</label>
                    <input 
                        type="text" 
                        id="nome" 
                        name="nome" 
                        required 
                        autocomplete="name"
                        placeholder="Digite seu nome completo"
                        value="<?= isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : '' ?>">
                </div>

                <div class="input-group">
                    <label for="email">E-mail</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required 
                        autocomplete="email"
                        placeholder="Digite seu e-mail"
                        value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>

                <div class="input-group">
                    <label for="username">Usuário</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required 
                        autocomplete="username"
                        placeholder="Escolha um nome de usuário"
                        value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>

                <div class="input-group">
                    <label for="password">Senha</label>
                    <div class="password-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required 
                            autocomplete="new-password"
                            placeholder="Crie uma senha forte"
                            onkeyup="checkPasswordStrength(this.value)">
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">👁</button>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar"></div>
                    </div>
                    <div class="password-strength-text" id="passwordStrengthText">Força da senha</div>
                </div>

                <div class="input-group">
                    <label for="confirm_password">Confirmar Senha</label>
                    <div class="password-container">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            required 
                            autocomplete="new-password"
                            placeholder="Digite a senha novamente">
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">👁</button>
                    </div>
                </div>

                <div class="terms">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">Concordo com os <a href="#" onclick="showTerms()">Termos de Uso</a> e <a href="#" onclick="showPrivacy()">Política de Privacidade</a></label>
                </div><br>

                <button type="submit" class="btn-register" id="registerButton">
                    <span id="buttonText">Criar Conta</span>
                    <div class="loading" id="buttonLoader"></div>
                </button>
            </form>

            <div class="register-footer">
                <p>Já tem uma conta? <a href="login.php">Faça login aqui</a></p>
            </div>

            <div class="security-info">
                🔒 Seus dados estão protegidos por criptografia
            </div>
        </div>
    </div>

    <script>
        // Função para alternar visibilidade da senha
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const toggleButton = passwordInput.nextElementSibling;
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleButton.textContent = '🔒';
            } else {
                passwordInput.type = 'password';
                toggleButton.textContent = '👁';
            }
        }

        // Função para verificar força da senha
        function checkPasswordStrength(password) {
            const strengthBar = document.querySelector('.password-strength-bar');
            const strengthText = document.getElementById('passwordStrengthText');
            const container = document.querySelector('.password-strength').parentElement;
            
            // Reset classes
            container.classList.remove('password-weak', 'password-medium', 'password-strong');
            
            // Calcular força
            let strength = 0;
            if (password.length > 6) strength++;
            if (password.length > 10) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Atualizar visual
            if (password.length === 0) {
                strengthText.textContent = 'Força da senha';
            } else if (strength <= 2) {
                container.classList.add('password-weak');
                strengthText.textContent = 'Senha fraca';
            } else if (strength <= 4) {
                container.classList.add('password-medium');
                strengthText.textContent = 'Senha média';
            } else {
                container.classList.add('password-strong');
                strengthText.textContent = 'Senha forte';
            }
        }

        // Função para mostrar termos de uso
        function showTerms() {
            alert('Termos de Uso:\n\nAo se cadastrar, você concorda com nossos termos e condições de uso do sistema. O uso deve ser ético e responsável, respeitando as leis aplicáveis.');
        }

        // Função para mostrar política de privacidade
        function showPrivacy() {
            alert('Política de Privacidade:\n\nSeus dados pessoais serão utilizados apenas para fornecer e melhorar nossos serviços. Não compartilhamos suas informações com terceiros sem seu consentimento.');
        }

        // Função para animar o logo quando clicado
        function animateLogo() {
            const logoContainer = document.querySelector('.logo-container');
            logoContainer.style.transform = 'rotate(360deg) scale(1.1)';
            logoContainer.style.transition = 'all 0.8s cubic-bezier(0.34, 1.56, 0.64, 1)';
            
            setTimeout(() => {
                logoContainer.style.transform = '';
            }, 800);
        }

        // Validação do formulário
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('As senhas não coincidem. Por favor, verifique.');
                return false;
            }
            
            if (!terms) {
                e.preventDefault();
                alert('Você precisa concordar com os Termos de Uso e Política de Privacidade.');
                return false;
            }
            
            const registerButton = document.getElementById('registerButton');
            const buttonText = document.getElementById('buttonText');
            const buttonLoader = document.getElementById('buttonLoader');
            
            // Mostrar loading
            buttonText.style.display = 'none';
            buttonLoader.style.display = 'block';
            registerButton.disabled = true;
        });

        // Efeitos de hover apenas no logo
        const logoContainer = document.querySelector('.logo-container');
        
        logoContainer.addEventListener('mouseenter', () => {
            logoContainer.style.transform = 'rotate(5deg) scale(1.05)';
            logoContainer.style.boxShadow = '0 15px 35px rgba(52, 152, 219, 0.5)';
        });
        
        logoContainer.addEventListener('mouseleave', () => {
            logoContainer.style.transform = '';
            logoContainer.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.15)';
        });

        // Foco automático no campo de nome
        document.getElementById('nome').focus();
    </script>
</body>
</html>