<?php
// CORREÇÃO DEFINITIVA DO FUSO HORÁRIO
date_default_timezone_set('America/Sao_Paulo');
ini_set('date.timezone', 'America/Sao_Paulo');

session_start();
// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "root", "sistemaservico");

// Verificar conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Inicializar variáveis
$erro = '';
$sucesso = '';
$data_criacao_display = date('d/m/Y H:i:s'); // Data para exibição inicial

// Dados do usuário
$usuario = [
    'id' => $_SESSION['usuario_id'],
    'codigo' => 'USR' . $_SESSION['usuario_id'],
    'nome' => isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : 'Usuário',
    'departamento' => isset($_SESSION['usuario_departamento']) ? $_SESSION['usuario_departamento'] : 'Departamento'
];

// Processar o formulário de solicitação
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['titulo'])) {
    // Sanitizar e validar dados de entrada
    $titulo = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $prioridade = $_POST['prioridade'] ?? 'media';
    $data_prevista = $_POST['data_prevista'] ?? null;
    $solicitante_id = $_POST['solicitante_id'] ?? 0;
    $status = $_POST['status'] ?? 'pendente';
    
    // Data e hora atual do sistema no momento exato da solicitação
    $data_criacao = date('Y-m-d H:i:s');
    $data_criacao_display = date('d/m/Y H:i:s'); // Atualiza para o momento do envio
    
    // Validações
    if (empty($titulo) || empty($descricao)) {
        $erro = "Título e descrição são obrigatórios.";
    } elseif (strlen($titulo) > 255) {
        $erro = "O título deve ter no máximo 255 caracteres.";
    } elseif ($solicitante_id != $_SESSION['usuario_id']) {
        $erro = "Erro de identificação do solicitante.";
    } else {
        // Validar data, se fornecida
        if (!empty($data_prevista)) {
            $data_obj = DateTime::createFromFormat('Y-m-d', $data_prevista);
            $data_hoje = new DateTime();
            
            if (!$data_obj || $data_obj < $data_hoje) {
                $erro = "Data prevista inválida. Deve ser uma data futura.";
            }
        }
        
        if (empty($erro)) {
            try {
                // Inserir no banco de dados - incluindo status and data_criacao
                $sql = "INSERT INTO solicitacoes (titulo, descricao, prioridade, data_prevista, solicitante_id, status, data_criacao) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssiss", $titulo, $descricao, $prioridade, $data_prevista, $solicitante_id, $status, $data_criacao);
                
                if ($stmt->execute()) {
                    $numero_protocolo = $conn->insert_id;
                    
                    // REDIRECIONAR para solicitante.php com mensagem de sucesso
                    $_SESSION['mensagem_sucesso'] = "Solicitação enviada com sucesso em " . $data_criacao_display . "! Número do protocolo: OSDS" . $numero_protocolo;
                    header("Location: solicitante.php");
                    exit();
                    
                } else {
                    $erro = "Erro ao cadastrar solicitação: " . $conn->error;
                }
                
                $stmt->close();
            } catch (Exception $e) {
                $erro = "Erro no sistema: " . $e->getMessage();
            }
        }
    }
}

// Gerar token CSRF se não existir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Solicitação - Sistema de Gestão de OSDS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="imagem/favicon.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7f9;
            color: #333;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo a {
            color: white;
            text-decoration: none;
        }
        
        .header-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #3498db;
        }
        
        .header-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 14px;
            text-decoration: none;
        }
        
        .header-btn:hover {
            background: #2980b9;
        }
        
        .header-btn.logout {
            background: #e74c3c;
        }
        
        .header-btn.logout:hover {
            background: #c0392b;
        }
        
        .main-content {
            padding: 30px;
        }
        
        .page-title {
            font-size: 28px;
            margin-bottom: 30px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-container {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        
        .btn-submit {
            background: #28a745;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-submit:hover {
            background: #218838;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .required {
            color: #dc3545;
        }
        
        .readonly-field {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .timestamp {
            font-weight: bold;
            color: #2c3e50;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
            
            header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .header-controls {
                width: 100%;
                flex-direction: row;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <h1><i class="fas fa-code"></i> <a href="dashboard.php">Sistema de Gestão de OSDS</a></h1>
            </div>
            <div class="header-controls">
                <a href="osm-solicitante.php" class="header-btn back-btn">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <div class="user-info">
                    <img src="imagem/perfil.png" alt="Usuário">
                    <span><?php echo htmlspecialchars($usuario['nome']); ?></span>
                </div>
                <a href="login.php" class="header-btn logout">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </header>
        
        <div class="main-content">
            <h1 class="page-title">
                <i class="fas fa-plus-circle"></i> Nova Solicitação de Desenvolvimento
            </h1>
            
            <?php if (!empty($erro)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($sucesso)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($sucesso); ?>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <i class="fas fa-info-circle"></i> 
                <strong>Informações:</strong> Preencha os dados abaixo para criar uma nova solicitação de desenvolvimento. 
                Apés a criação, a solicitação será analisada pela equipe técnica. O horário real do sistema será registrado no momento do envio.
            </div>
            
            <div class="form-container">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="form-group">
                        <label for="titulo">Código OSDS / Título <span class="required">*</span></label>
                        <input type="text" id="titulo" name="titulo" required 
                               placeholder="Ex: OSDS200 - Sistema de Controle de Qualidade"
                               value="<?php echo isset($_POST['titulo']) ? htmlspecialchars($_POST['titulo']) : ''; ?>">
                        <small style="color: #666; font-size: 12px;">Use o padrão "OSDSXXX - Título da solicitação"</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição Detalhada <span class="required">*</span></label>
                        <textarea id="descricao" name="descricao" required 
                                  placeholder="Descreva detalhadamente o que precisa ser desenvolvido, incluindo funcionalidades, requisitos e objetivos..."><?php echo isset($_POST['descricao']) ? htmlspecialchars($_POST['descricao']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="prioridade">Prioridade <span class="required">*</span></label>
                            <select id="prioridade" name="prioridade" required>
                                <option value="baixa" <?php echo (isset($_POST['prioridade']) && $_POST['prioridade'] == 'baixa') ? 'selected' : ''; ?>>Baixa</option>
                                <option value="media" <?php echo (!isset($_POST['prioridade']) || (isset($_POST['prioridade']) && $_POST['prioridade'] == 'media')) ? 'selected' : ''; ?>>Média</option>
                                <option value="alta" <?php echo (isset($_POST['prioridade']) && $_POST['prioridade'] == 'alta') ? 'selected' : ''; ?>>Alta</option>
                                <option value="urgente" <?php echo (isset($_POST['prioridade']) && $_POST['prioridade'] == 'urgente') ? 'selected' : ''; ?>>Urgente</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status <span class="required">*</span></label>
                            <select id="status" name="status" required>
                                <option value="pendente" <?php echo (!isset($_POST['status']) || (isset($_POST['status']) && $_POST['status'] == 'pendente')) ? 'selected' : ''; ?>>Pendente</option>
                                <option value="em_andamento" <?php echo (isset($_POST['status']) && $_POST['status'] == 'em_andamento') ? 'selected' : ''; ?>>Em Andamento</option>
                                <option value="concluida" <?php echo (isset($_POST['status']) && $_POST['status'] == 'concluida') ? 'selected' : ''; ?>>Concluída</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_prevista">Data Prevista</label>
                            <input type="date" id="data_prevista" name="data_prevista"
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo isset($_POST['data_prevista']) ? htmlspecialchars($_POST['data_prevista']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="data_criacao">Data/Hora de Criação</label>
                            <input type="text" id="data_criacao" 
                                   value="<?php echo $data_criacao_display; ?>" 
                                   class="readonly-field" disabled>
                            <small style="color: #666; font-size: 12px;">Horário será registrado no momento do envio</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="solicitante">Solicitante</label>
                        <input type="text" id="solicitante" 
                               value="<?php echo htmlspecialchars($usuario['codigo'] . ' - ' . $usuario['nome'] . ' (' . $usuario['departamento'] . ')'); ?>"
                               class="readonly-field" disabled>
                        <input type="hidden" name="solicitante_id" value="<?php echo $_SESSION['usuario_id']; ?>">
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Enviar Solicitação
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Configurar data mínima para o campo de data
        document.getElementById('data_prevista').min = new Date().toISOString().split('T')[0];
        
        // Atualizar o timestamp a cada segundo (apenas visual)
        function updateTimestamp() {
            const now = new Date();
            const dateStr = now.toLocaleDateString('pt-BR');
            const timeStr = now.toLocaleTimeString('pt-BR');
            document.getElementById('data_criacao').value = `${dateStr} ${timeStr}`;
        }
        
        // Atualizar a cada segundo
        setInterval(updateTimestamp, 1000);
        
        // Adicionando confirmação para logout
        document.querySelector('.logout').addEventListener('click', function(e) {
            if (!confirm('Tem certeza que deseja sair do sistema?')) {
                e.preventDefault();
            }
        });
        
        // Validação do formato do título
        document.querySelector('form').addEventListener('submit', function(e) {
            const titulo = document.getElementById('titulo').value;
            if (titulo && !titulo.match(/^OSDS\d+/i)) {
                if (!confirm('Recomendamos usar o formato "OSDSXXX - Título". Deseja continuar mesmo assim?')) {
                    e.preventDefault();
                }
            }
        });
    </script>
</body>
</html>