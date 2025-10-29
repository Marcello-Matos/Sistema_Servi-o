<?php
// VERSÃO CORRIGIDA E APRIMORADA - CONEXÃO COM SQL SERVER PARA RELATÓRIOS

// 1. MOSTRAR TODOS OS ERROS POSSÍVEIS
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// 2. CONFIGURAÇÕES DE CONEXÃO (Recomendado: usar variáveis de ambiente ou arquivo de configuração seguro)
$serverName = "192.168.0.8, 1433";
$connectionOptions = [
    "Database" => "dbkalpa",
    "Uid" => "sa",
    "PWD" => "aplak2904&", // ATENÇÃO: Senha exposta. Considere métodos mais seguros.
    "CharacterSet" => "UTF-8",
    "LoginTimeout" => 5,
    "ReturnDatesAsStrings" => true
];

// 3. FUNÇÃO DE ERRO DETALHADA
function send_error($message, $httpStatusCode = 500) {
    header("HTTP/1.1 " . $httpStatusCode . " Internal Server Error");
    $sql_errors = sqlsrv_errors();
    $error_details = "<h1>Erro no Servidor</h1><p>" . htmlspecialchars($message) . "</p>";

    if ($sql_errors) {
        $error_details .= "<h2>Detalhes do Banco de Dados:</h2><ul>";
        foreach ($sql_errors as $error) {
            $error_details .= "<li><b>SQLSTATE:</b> " . htmlspecialchars($error['SQLSTATE']) .
                              "; <b>Code:</b> " . htmlspecialchars($error['code']) .
                              "; <b>Message:</b> " . htmlspecialchars($error['message']) . "</li>";
        }
        $error_details .= "</ul>";
    } else {
        $error_details .= "<p>Sem detalhes adicionais do SQL Server.</p>";
    }

    // Limpa qualquer saída anterior para garantir que os headers sejam enviados corretamente.
    if (ob_get_level()) {
        ob_clean();
    }
    die($error_details);
}

// 4. CONEXÃO COM O BANCO DE DADOS
$conn = null; // Inicializa a variável de conexão
try {
    $conn = sqlsrv_connect($serverName, $connectionOptions);
    if (!$conn) {
        // Tenta obter detalhes específicos do erro de conexão
        $connection_error = sqlsrv_errors();
        $error_message = "Falha CRÍTICA na conexão com o SQL Server.";
        if ($connection_error) {
            $error_message .= " Detalhes: ";
            foreach ($connection_error as $error) {
                $error_message .= "[SQLSTATE: {$error['SQLSTATE']} | Code: {$error['code']} | Message: {$error['message']}] ";
            }
        }
        throw new Exception($error_message);
    }
} catch (Exception $e) {
    send_error($e->getMessage(), 503); // Usa código 503 Service Unavailable para falha de conexão
}

// 5. FUNÇÃO DE FORMATAÇÃO DE DATA
function formatar_data($dataString) {
    if (empty($dataString)) return 'N/A';
    
    // Tenta converter a string para um objeto DateTime usando um formato comum.
    // Se o banco retornar em um formato diferente, ajuste aqui.
    // O 'Y-m-d H:i:s' é comum. Se for apenas data, use 'Y-m-d'.
    // Se a data_criacao for apenas data, use 'Y-m-d' e adapte o format() para 'd/m/Y'.
    try {
        $data = new DateTime($dataString);
        return $data->format('d/m/Y H:i');
    } catch (Exception $e) {
        // Em caso de erro de formatação, retorna 'N/A' e registra o erro se necessário
        error_log("Erro ao formatar data: " . $dataString . " - " . $e->getMessage());
        return 'N/A';
    }
}

// 6. DEFINIR CORES PARA OS STATUS (baseado na imagem fornecida)
// Mapeamento para classes CSS para uso direto no HTML e nos gráficos.
$statusColorsMap = [
    'em análise' => ['background' => '#fff3cd', 'color' => '#856404', 'label' => 'Em Análise'],
    'em desenvolvimento' => ['background' => '#d1ecf1', 'color' => '#0c5460', 'label' => 'Em Desenvolvimento'],
    'liberado para teste' => ['background' => '#cce5ff', 'color' => '#004085', 'label' => 'Liberado para Teste'],
    'aprovação qualidade' => ['background' => '#d4edda', 'color' => '#155724', 'label' => 'Aprovação Qualidade'],
    'cri. guia usuário/ti' => ['background' => '#e2e3e5', 'color' => '#383d41', 'label' => 'Cri. Guia Usuário/TI'],
    'aprov. qualid. guia' => ['background' => '#d1ecf1', 'color' => '#0c5460', 'label' => 'Aprov. Qualid. Guia'],
    'finalizada' => ['background' => '#d4edda', 'color' => '#155724', 'label' => 'Finalizada'],
    'indeferida' => ['background' => '#f8d7da', 'color' => '#721c24', 'label' => 'Indeferida'],
    'cancelada' => ['background' => '#f8d7da', 'color' => '#721c24', 'label' => 'Cancelada'],
    'pendente' => ['background' => '#fff3cd', 'color' => '#856404', 'label' => 'Pendente']
];

// 7. CONSULTA PRINCIPAL - BUSCAR DADOS DO SQL SERVER
$sql = "SELECT
            A.CodOSDS as codigo,
            A.DescSolicitacao as descricao,
            'media' as prioridade, -- Esta prioridade é hardcoded, deve vir do DB se for dinâmica
            A.Dt_Incl as data_criacao,
            B.Nome as solicitante_nome,
            ISNULL(X.Descricao, 'pendente') AS status
        FROM tbl_OSDS A
        LEFT JOIN tbl_Usuarios B ON A.CodUsuario = B.CodUsuario
        OUTER APPLY (
            SELECT TOP 1 T.Descricao
            FROM tbl_Item_OSDS I
            JOIN tbl_Tipo_Item_OSDS T ON I.CodTipoItem_OSDS = T.CodTipo
            WHERE I.CodOSDS = A.CodOSDS
            ORDER BY I.Dt_Incl DESC
        ) X
        ORDER BY A.Dt_Incl DESC"; // Ordenar por data de inclusão descendente

$stmt = sqlsrv_query($conn, $sql);
if (!$stmt) {
    send_error("Falha na consulta de relatórios. Erro SQL: " . print_r(sqlsrv_errors(), true));
}

// 8. PROCESSAR DADOS PARA OS GRÁFICOS E TABELAS
$total_registros = 0;
$statusData = [];
$priorityData = [
    'baixa' => 0,
    'media' => 0,
    'alta' => 0
];
$requesterData = [];
$timelineData = [];
$dados_tabela = [];

// Inicializar todos os status com zero, usando as chaves do map para garantir todos os status conhecidos
foreach ($statusColorsMap as $statusKey => $colors) {
    $statusData[$statusKey] = 0;
}

// Adicionar status padrão caso venha algo não mapeado
$statusData['pendente'] = $statusData['pendente'] ?? 0; // Garante que 'pendente' exista

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $dados_tabela[] = $row;
    $total_registros++;

    // Contar status (convertendo para minúsculas para padronizar e usar como chave)
    $statusKey = strtolower(trim($row['status'])); // trim para remover possíveis espaços em branco
    
    // Usa o status retornado pelo DB. Se não estiver no mapa, trata como 'pendente'.
    if (isset($statusColorsMap[$statusKey])) {
        $statusData[$statusKey]++;
    } else {
        // Se o status do DB não está mapeado em $statusColorsMap, trata como 'pendente'
        // e adiciona a contagem em 'pendente'. Pode-se também registrar um log de status desconhecido.
        $statusData['pendente']++;
        error_log("Status desconhecido encontrado no banco: " . htmlspecialchars($row['status']));
    }

    // Contar prioridade
    $priorityKey = strtolower($row['prioridade']);
    if (isset($priorityData[$priorityKey])) {
        $priorityData[$priorityKey]++;
    } else {
        // Se a prioridade vier diferente do esperado ('baixa', 'media', 'alta'), pode-se tratá-la
        // como 'media' ou registrar um erro/log. Aqui, assumimos que virá como 'media' por padrão.
        $priorityData['media']++;
        error_log("Prioridade desconhecida encontrada no banco: " . htmlspecialchars($row['prioridade']));
    }

    // Linha do tempo (data_criacao → quantidade por dia)
    if (!empty($row['data_criacao'])) {
        // Assumindo que $row['data_criacao'] já está em um formato interpretável pelo strtotime
        $dateKey = date('Y-m-d', strtotime($row['data_criacao']));
        if (!isset($timelineData[$dateKey])) {
            $timelineData[$dateKey] = 0;
        }
        $timelineData[$dateKey]++;
    }
    
    // Dados por solicitante
    $solicitante = $row['solicitante_nome'] ?? 'N/A';
    if (!isset($requesterData[$solicitante])) {
        $requesterData[$solicitante] = 0;
    }
    $requesterData[$solicitante]++;
}

// Ordenar solicitantes por quantidade (descendente)
arsort($requesterData);
// Limitar a 10 solicitantes para o gráfico
$requesterData = array_slice($requesterData, 0, 10, true);

// Ordenar timeline por data (ascendente)
ksort($timelineData);

// Cálculo das estatísticas do resumo (agora mais limpo)
$finalizadas_count = $statusData['finalizada'] ?? 0;
$em_andamento_count = ($statusData['em desenvolvimento'] ?? 0) +
                      ($statusData['liberado para teste'] ?? 0) +
                      ($statusData['aprovação qualidade'] ?? 0) +
                      ($statusData['cri. guia usuário/ti'] ?? 0) +
                      ($statusData['aprov. qualid. guia'] ?? 0);
$pendentes_indeferidas_count = ($statusData['pendente'] ?? 0) +
                               ($statusData['em análise'] ?? 0) +
                               ($statusData['indeferida'] ?? 0) +
                               ($statusData['cancelada'] ?? 0);


// Variáveis de Sessão - Verificar se existem ou usar padrões seguros
$usuario_logado_id = $_SESSION['usuario_id'] ?? null;
// Usar placeholder em caso de falta de imagem ou URL inválida
$usuario_logado_imagem = $_SESSION['usuario_imagem'] ?? 'https://ui-avatars.com/api/?name=User&background=random&size=40';
$usuario_logado_nome = $_SESSION['usuario_nome'] ?? 'Usuário Anônimo';
$nivel_acesso_usuario = $_SESSION['nivel_acesso'] ?? '';


// Fechar conexão
sqlsrv_close($conn);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Solicitações</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
        }
        
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 20px;
        }
        
        header {
            background: linear-gradient(135deg, #2c3e50, #1a2530);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .header-controls {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .header-btn {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .header-btn:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .dashboard-header {
            background: linear-gradient(90deg, var(--primary-color) 0%, #2a3e9d 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .card {
            border-radius: 8px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 20px;
            border: none;
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 600;
            color: #4e73df;
            padding: 15px 20px;
        }
        
        .stat-card {
            color: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 2rem;
            opacity: 0.8;
        }
        
        .bg-primary { background: linear-gradient(90deg, var(--primary-color) 0%, #2a3e9d 100%); }
        .bg-success { background: linear-gradient(90deg, var(--success-color) 0%, #13855c 100%); }
        .bg-warning { background: linear-gradient(90deg, var(--warning-color) 0%, #dda20a 100%); }
        .bg-danger { background: linear-gradient(90deg, var(--danger-color) 0%, #be2617 100%); }
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .small-chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }
        
        .table-container {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }
        
        .export-btn {
            background: linear-gradient(90deg, var(--success-color) 0%, #13855c 100%);
            border: none;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            transition: all 0.3s;
        }
        
        .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        /* Definir estilos para cada status com base no map */
        <?php foreach ($statusColorsMap as $statusKey => $colors): ?>
            /* Remove espaços e caracteres especiais, substitui por '_' para nome da classe */
            .status-<?php echo str_replace([' ', '/', '.'], '_', strtolower($statusKey)); ?> {
                background-color: <?php echo $colors['background']; ?>;
                color: <?php echo $colors['color']; ?>;
            }
        <?php endforeach; ?>
        /* Classe genérica para status não mapeados ou desconhecidos */
        .status-desconhecido, .status-pendente-padrao { /* Adicionei um nome específico se 'pendente' for usado para outros fins */
            background-color: #fff3cd; /* Cor padrão para pendente/desconhecido */
            color: #856404;
        }

        .chart-controls {
            margin-bottom: 15px;
        }
        
        .chart-type-btn {
            background-color: #f8f9fc;
            border: 1px solid #e3e6f0;
            padding: 5px 10px;
            margin-right: 5px;
            border-radius: 4px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .chart-type-btn:hover {
            background-color: #e9ecef;
        }
        
        .chart-type-btn.active {
            background-color: #4e73df;
            color: white;
            border-color: #4e73df;
        }
        
        .connection-status {
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            text-align: center;
            font-weight: bold;
        }
        
        .connection-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .connection-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .table-responsive {
            max-height: 500px;
            overflow-y: auto;
        }
        
        .table th {
            position: sticky;
            top: 0;
            background-color: #f8f9fa;
            z-index: 10;
        }
        
        .loading-spinner {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 200px;
        }
        
        .spinner-border {
            width: 3rem;
            height: 3rem;
        }
        
        @media (max-width: 768px) {
            .stat-card {
                margin-bottom: 15px;
            }
            
            .header-controls {
                flex-direction: column;
                gap: 10px;
            }
            
            .chart-container {
                height: 250px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            </div>
        <div class="header-controls">
            <a href="consulta.php" class="header-btn back-btn">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
            <div class="user-profile ms-3">
                <img src="<?= htmlspecialchars($usuario_logado_imagem); ?>" alt="Avatar" class="user-avatar">
                <div>
                    <div class="fw-bold"><?= htmlspecialchars($usuario_logado_nome); ?></div>
                    <div class="small"><?= htmlspecialchars($nivel_acesso_usuario); ?></div>
                </div>
            </div>
            <a href="logout.php" class="header-btn logout">
                <i class="fas fa-sign-out-alt"></i> Sair
            </a>
        </div>
    </header>

    <div class="dashboard-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1><i class="fas fa-chart-pie me-2"></i>Relatório de Solicitações</h1>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="connection-status connection-success">
            <i class="fas fa-database me-2"></i> Conectado ao SQL Server com sucesso! Dados carregados: <?php echo $total_registros; ?> registros.
        </div>

        <div class="row">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card bg-primary">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="text-uppercase mb-1">Total Solicitações</div>
                            <div class="h4 font-weight-bold"><?php echo $total_registros; ?></div>
                        </div>
                        <div><i class="fas fa-clipboard-list"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card bg-success">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="text-uppercase mb-1">Finalizadas</div>
                            <div class="h4 font-weight-bold" id="finalizadas-count"><?php echo $finalizadas_count; ?></div>
                        </div>
                        <div><i class="fas fa-check-circle"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card bg-warning">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="text-uppercase mb-1">Em Andamento</div>
                            <div class="h4 font-weight-bold" id="andamento-count"><?php echo $em_andamento_count; ?></div>
                        </div>
                        <div><i class="fas fa-spinner"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card bg-danger">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="text-uppercase mb-1">Pendentes/Indeferidas</div>
                            <div class="h4 font-weight-bold" id="pendentes-count"><?php echo $pendentes_indeferidas_count; ?></div>
                        </div>
                        <div><i class="fas fa-exclamation-circle"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Status das Solicitações</span>
                        <div class="chart-controls">
                            <button class="chart-type-btn active" data-chart-id="statusChart" data-chart-type="doughnut">
                                <i class="fas fa-chart-pie"></i> Pizza
                            </button>
                            <button class="chart-type-btn" data-chart-id="statusChart" data-chart-type="bar">
                                <i class="fas fa-chart-bar"></i> Barras
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Distribuição por Prioridade</span>
                        <div class="chart-controls">
                            <button class="chart-type-btn active" data-chart-id="priorityChart" data-chart-type="doughnut">
                                <i class="fas fa-chart-pie"></i> Pizza
                            </button>
                            <button class="chart-type-btn" data-chart-id="priorityChart" data-chart-type="bar">
                                <i class="fas fa-chart-bar"></i> Barras
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="priorityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Solicitações por Data de Criação</span>
                        </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="timelineChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Solicitações por Solicitante (Top 10)</span>
                        <div class="chart-controls">
                            <button class="chart-type-btn active" data-chart-id="requesterChart" data-chart-type="bar">
                                <i class="fas fa-chart-bar"></i> Barras
                            </button>
                            <button class="chart-type-btn" data-chart-id="requesterChart" data-chart-type="horizontalBar">
                                <i class="fas fa-bars"></i> Horizontal
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="requesterChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3>Últimas Solicitações</h3>
                        <button class="export-btn" id="exportBtn">
                            <i class="fas fa-file-export me-1"></i> Exportar para Excel
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Descrição</th>
                                    <th>Prioridade</th>
                                    <th>Solicitante</th>
                                    <th>Status</th>
                                    <th>Data de Inclusão</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($dados_tabela)) { ?>
                                    <?php foreach ($dados_tabela as $row) {
                                        // Mapeia o status do banco para o label e a classe CSS correta
                                        $status_key_db = strtolower(trim($row['status']));
                                        $status_info = $statusColorsMap[$status_key_db] ?? $statusColorsMap['pendente']; // Usa 'pendente' como fallback
                                        
                                        $status_text = $status_info['label'];
                                        $status_class = 'status-' . str_replace([' ', '/', '.'], '_', $status_key_db);

                                        // Se o status do banco não foi encontrado no map, usar uma classe genérica e o label de 'Pendente'
                                        if (!isset($statusColorsMap[$status_key_db])) {
                                            $status_class = 'status-desconhecido'; // Ou 'status-pendente-padrao'
                                            $status_text = 'Desconhecido'; // Ou manter o que veio do DB, mas com visual de pendente
                                        }
                                        
                                        $data_criacao_formatada = formatar_data($row['data_criacao'] ?? '');
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['codigo'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($row['descricao'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars(ucfirst($row['prioridade'] ?? 'N/A')); ?></td>
                                            <td><?php echo htmlspecialchars($row['solicitante_nome'] ?? 'N/A'); ?></td>
                                            <td><span class='status-badge <?php echo htmlspecialchars($status_class); ?>'><?php echo htmlspecialchars($status_text); ?></span></td>
                                            <td><?php echo htmlspecialchars($data_criacao_formatada); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan='6' class='text-center'>Nenhuma solicitação encontrada</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Injetar dados do PHP de forma segura e estruturada
    const statusData = <?php echo json_encode($statusData); ?>;
    const priorityData = <?php echo json_encode($priorityData); ?>;
    const requesterData = <?php echo json_encode($requesterData); ?>;
    const timelineData = <?php echo json_encode($timelineData); ?>;
    const totalRegistros = <?php echo $total_registros; ?>;
    const statusColorsMap = <?php echo json_encode($statusColorsMap); ?>; // Para usar as cores definidas no PHP

    // Configuração global do Chart.js
    Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
    Chart.defaults.color = '#858796';

    const chartInstances = {}; // Objeto para armazenar instâncias dos gráficos

    // Função para obter cores de status do PHP, mapeando o status para a cor
    function getStatusColors(labels) {
        return labels.map(label => {
            // Normaliza o label para encontrar no map (ex: "Em Análise" -> "em_analise")
            const normalizedLabel = label.toLowerCase().replace(/[^a-z0-9]/g, '_'); 
            // Tenta encontrar a cor, se não encontrar usa uma cor padrão (como a de pendente)
            return statusColorsMap[normalizedLabel]?.background || statusColorsMap['pendente'].background;
        });
    }

    // Função para criar ou atualizar um gráfico
    function createOrUpdateChart(chartId, type, data, options) {
        const ctx = document.getElementById(chartId).getContext('2d');
        // Destroi a instância anterior se ela existir, para evitar sobreposição
        if (chartInstances[chartId]) {
            chartInstances[chartId].destroy();
        }
        // Cria a nova instância do gráfico
        chartInstances[chartId] = new Chart(ctx, { type, data, options });
    }

    // Função para alternar entre tipos de gráfico (pizza/barra)
    function switchChart(button, chartId) {
        const chartType = button.dataset.chartType; // Pega o tipo de gráfico desejado
        const parent = button.closest('.card-header'); // Encontra o contêiner do header do card

        // Remove a classe 'active' de todos os botões no mesmo grupo
        parent.querySelectorAll('.chart-type-btn').forEach(btn => btn.classList.remove('active'));
        // Adiciona a classe 'active' ao botão clicado
        button.classList.add('active');

        let chartData = {};
        let chartOptions = {};

        // Lógica específica para cada ID de gráfico
        switch (chartId) {
            case 'statusChart':
                // Preparar dados para o gráfico de status
                const statusLabels = Object.keys(statusData).map(key => statusColorsMap[key]?.label || key.charAt(0).toUpperCase() + key.slice(1)); // Usa label do map ou capitaliza a chave
                const statusValues = Object.values(statusData);
                const statusBgColors = getStatusColors(Object.keys(statusData)); // Usa a função para obter as cores corretas

                chartData = {
                    labels: statusLabels,
                    datasets: [{
                        label: 'Quantidade',
                        data: statusValues,
                        backgroundColor: statusBgColors,
                        borderWidth: chartType === 'doughnut' ? 1 : 0 // Bordas apenas para gráficos de pizza
                    }]
                };
                
                chartOptions = {
                    maintainAspectRatio: false, // Permite que o gráfico preencha o contêiner
                    plugins: { 
                        legend: { 
                            // Posição da legenda varia dependendo do tipo de gráfico
                            position: chartType === 'doughnut' ? 'bottom' : 'top', 
                            labels: {
                                boxWidth: 15,
                                font: { size: 10 }
                            }
                        },
                        tooltip: { // Configurações para as tooltips (dicas ao passar o mouse)
                            callbacks: {
                                label: function(context) {
                                    // Exibe o label, o valor e a porcentagem
                                    const value = context.raw;
                                    const percentage = (value / totalRegistros) * 100;
                                    return `${context.label}: ${value} (${percentage.toFixed(1)}%)`;
                                }
                            }
                        }
                    }
                };
                
                // Configurações específicas para gráfico de barras
                if (chartType === 'bar') {
                    chartOptions.scales = { y: { beginAtZero: true, ticks: { precision: 0 } } }; // Eixo Y com valor inicial em 0 e sem decimais
                    chartOptions.plugins.legend.display = false; // Esconde a legenda se for gráfico de barras
                }
                
                createOrUpdateChart(chartId, chartType === 'doughnut' ? 'doughnut' : 'bar', chartData, chartOptions);
                break;

            case 'priorityChart':
                chartData = {
                    labels: ['Baixa', 'Média', 'Alta'],
                    datasets: [{
                        label: 'Quantidade',
                        data: [priorityData.baixa, priorityData.media, priorityData.alta],
                        // Cores fixas para prioridades
                        backgroundColor: ['#4e73df', '#1cc88a', '#f6c23e'], 
                        hoverBackgroundColor: ['#2a3e9d', '#13855c', '#dda20a'], // Cores ao passar o mouse
                        borderWidth: chartType === 'doughnut' ? 1 : 0
                    }]
                };
                chartOptions = {
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { position: chartType === 'doughnut' ? 'bottom' : 'top' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const value = context.raw;
                                    const percentage = (value / totalRegistros) * 100;
                                    return `${context.label}: ${value} (${percentage.toFixed(1)}%)`;
                                }
                            }
                        }
                    }
                };
                
                if (chartType === 'bar') {
                    chartOptions.indexAxis = 'x'; // Define o eixo principal como X para barras verticais
                    chartOptions.scales = {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    };
                    chartOptions.plugins.legend.display = false;
                }
                createOrUpdateChart(chartId, chartType === 'doughnut' ? 'doughnut' : 'bar', chartData, chartOptions);
                break;

            case 'requesterChart':
                const requesterLabels = Object.keys(requesterData);
                const requesterValues = Object.values(requesterData);
                
                // Gera cores aleatórias para os solicitantes, se necessário
                const backgroundColors = requesterLabels.map(() => 
                    `rgba(${Math.floor(Math.random() * 255)}, ${Math.floor(Math.random() * 255)}, ${Math.floor(Math.random() * 255)}, 0.7)`
                );
                const hoverBackgroundColors = requesterLabels.map(() => 
                    `rgba(${Math.floor(Math.random() * 255)}, ${Math.floor(Math.random() * 255)}, ${Math.floor(Math.random() * 255)}, 1)`
                );

                chartData = {
                    labels: requesterLabels,
                    datasets: [{
                        label: 'Quantidade',
                        data: requesterValues,
                        backgroundColor: backgroundColors,
                        borderColor: backgroundColors.map(color => color.replace('0.7', '1')), // Cor da borda um pouco mais opaca
                        borderWidth: 1
                    }]
                };
                chartOptions = {
                    maintainAspectRatio: false,
                    indexAxis: chartType === 'horizontalBar' ? 'y' : 'x', // Define o eixo horizontal para barras horizontais
                    plugins: { 
                        legend: { display: false }, // Não precisa de legenda para este gráfico
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `${context.label}: ${context.raw}`;
                                }
                            }
                        }
                    },
                    scales: {
                        // Configura escalas para ambos os eixos (dependendo do indexAxis)
                        x: { beginAtZero: true, ticks: { precision: 0 } },
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                };
                // O Chart.js 4+ usa 'bar' para ambos os tipos, a orientação é controlada por indexAxis
                createOrUpdateChart(chartId, 'bar', chartData, chartOptions); 
                break;
        }
    }

    // Inicializa os gráficos na página
    document.addEventListener('DOMContentLoaded', () => {
        // Gráfico de Status
        const statusChartButton = document.querySelector('#statusChart').closest('.card').querySelector('.chart-type-btn.active');
        switchChart(statusChartButton, 'statusChart');

        // Gráfico de Prioridade
        const priorityChartButton = document.querySelector('#priorityChart').closest('.card').querySelector('.chart-type-btn.active');
        switchChart(priorityChartButton, 'priorityChart');

        // Gráfico de Solicitante
        const requesterChartButton = document.querySelector('#requesterChart').closest('.card').querySelector('.chart-type-btn.active');
        switchChart(requesterChartButton, 'requesterChart');

        // Gráfico de Linha do Tempo (Timeline)
        const timelineLabels = Object.keys(timelineData);
        const timelineValues = Object.values(timelineData);

        createOrUpdateChart('timelineChart', 'bar', { // Usando gráfico de barras para timeline
            labels: timelineLabels,
            datasets: [{
                label: 'Solicitações Criadas',
                data: timelineValues,
                backgroundColor: 'rgba(78, 117, 223, 0.7)', // Cor primária com opacidade
                borderColor: 'rgba(78, 117, 223, 1)',
                borderWidth: 1
            }]
        }, {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { autoSkip: true, maxRotation: 45, minRotation: 45 } }, // Melhorar legibilidade das datas
                y: { beginAtZero: true, ticks: { precision: 0 } }
            }
        });

        // Adiciona listeners para os botões de troca de tipo de gráfico
        document.querySelectorAll('.chart-type-btn').forEach(button => {
            button.addEventListener('click', () => {
                const chartId = button.dataset.chartId;
                switchChart(button, chartId);
            });
        });

        // Lógica para exportar para Excel (requer implementação adicional ou biblioteca)
        document.getElementById('exportBtn').addEventListener('click', () => {
            alert('Funcionalidade de exportação para Excel não implementada neste exemplo.');
            // Para implementar, seria necessário gerar um arquivo CSV ou usar bibliotecas JS para criar arquivos .xlsx
            // Exemplo básico para CSV:
            /*
            let csvContent = "data:text/csv;charset=utf-8,";
            csvContent += "Código,Descrição,Prioridade,Solicitante,Status,Data de Inclusão\n";
            <?php foreach ($dados_tabela as $row): ?>
                // Precisaria formatar corretamente cada campo, especialmente status
                const statusText = "<?php echo htmlspecialchars($status_info['label']); ?>"; // Precisa ser recuperado aqui
                const formattedDate = "<?php echo htmlspecialchars($data_criacao_formatada); ?>"; // Precisa ser recuperado aqui

                csvContent += `"${escapeCsvField('<?php echo htmlspecialchars($row['codigo'] ?? 'N/A'); ?>')}",` +
                              `"${escapeCsvField('<?php echo htmlspecialchars($row['descricao'] ?? 'N/A'); ?>')}",` +
                              `"${escapeCsvField(capitalize('<?php echo htmlspecialchars($row['prioridade'] ?? 'N/A'); ?>'))}",` +
                              `"${escapeCsvField('<?php echo htmlspecialchars($row['solicitante_nome'] ?? 'N/A'); ?>')}",` +
                              `"${escapeCsvField(statusText)}",` +
                              `"${escapeCsvField(formattedDate)}"\n`;
            <?php endforeach; ?>
            
            const link = document.createElement("a");
            link.setAttribute("href", encodeURI(csvContent));
            link.setAttribute("download", "relatorio_solicitacoes.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            */
        });
    });
    
    // Função auxiliar para escapar campos CSV (se for implementar exportação)
    function escapeCsvField(field) {
        if (field.includes(',') || field.includes('"') || field.includes('\n')) {
            return '"' + field.replace(/"/g, '""') + '"';
        }
        return field;
    }
    function capitalize(str) { return str.charAt(0).toUpperCase() + str.slice(1); } // Função auxiliar
    
    </script>
</body>
</html>