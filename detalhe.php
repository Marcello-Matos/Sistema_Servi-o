<?php
session_start();

include 'conexao.php';

// Verificar se o ID foi passado na URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID da OSDS não especificado.");
}

$osds_id = intval($_GET['id']);

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "root", "sistemaservico");

// Verificar conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

// Buscar os detalhes da OSDS
$sql = "SELECT 
            s.*,
            u.nome as solicitante_nome,
            t.nome as tecnico_nome,
            d.nome as departamento_nome
        FROM solicitacoes s
        LEFT JOIN usuarios u ON s.solicitante_id = u.id
        LEFT JOIN usuarios t ON s.tecnico_id = t.id
        LEFT JOIN departamentos d ON s.departamento_id = d.id
        WHERE s.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $osds_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("OSDS não encontrada.");
}

$osds = $result->fetch_assoc();

// Buscar histórico/comentários da OSDS
$sql_historico = "SELECT 
                    h.*,
                    u.nome as usuario_nome
                  FROM historico_osds h
                  LEFT JOIN usuarios u ON h.usuario_id = u.id
                  WHERE h.osds_id = ?
                  ORDER BY h.data_criacao DESC";
                  
$stmt_historico = $conn->prepare($sql_historico);
$stmt_historico->bind_param("i", $osds_id);
$stmt_historico->execute();
$result_historico = $stmt_historico->get_result();
$historico = [];

if ($result_historico->num_rows > 0) {
    while($row = $result_historico->fetch_assoc()) {
        $historico[] = $row;
    }
}

// Formatar datas
function fmt_datetime_utc_to_sp($utcDatetime) {
    if (empty($utcDatetime)) return 'N/A';
    try {
        $dt = new DateTime($utcDatetime, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'));
        return $dt->format('d/m/Y H:i');
    } catch (Exception $e) {
        return 'N/A';
    }
}

function fmt_date_only($dateStr) {
    if (empty($dateStr)) return 'N/A';
    $ts = strtotime($dateStr);
    return $ts ? date('d/m/Y', $ts) : 'N/A';
}

// Formatar status
$status_text = 'Desconhecido';
$status_class = 'status-unknown';
switch($osds['status']) {
    case 'em_andamento':
        $status_text = 'Em Andamento';
        $status_class = 'status-analysis';
        break;
    case 'pendente':
        $status_text = 'Pendente';
        $status_class = 'status-waiting';
        break;
    case 'concluida':
        $status_text = 'Concluída';
        $status_class = 'status-finished';
        break;
    default:
        $status_text = ucfirst($osds['status']);
        $status_class = 'status-unknown';
}

// Formatar prioridade
$prioridade_class = '';
switch($osds['prioridade']) {
    case 'alta':
        $prioridade_class = 'prioridade-alta';
        break;
    case 'media':
        $prioridade_class = 'prioridade-media';
        break;
    case 'baixa':
        $prioridade_class = 'prioridade-baixa';
        break;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da OSDS #<?php echo $osds_id; ?> - Sistema SamKalpa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            max-width: 1200px;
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
            flex-wrap: wrap;
            gap: 15px;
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
            flex-wrap: wrap;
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
        
        .btn-secondary {
            background: #95a5a6;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .btn-print {
            background: #27ae60;
        }
        
        .btn-print:hover {
            background: #219653;
        }
        
        .content {
            padding: 30px;
        }
        
        .osds-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .osds-codigo {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .status-analysis {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-waiting {
            background-color: #e2e3e5;
            color: #383d41;
        }
        
        .status-finished {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-unknown {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .detail-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .detail-label {
            font-size: 12px;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 16px;
            font-weight: 500;
        }
        
        .prioridade-alta {
            color: #dc3545;
            font-weight: bold;
        }
        
        .prioridade-media {
            color: #fd7e14;
            font-weight: bold;
        }
        
        .prioridade-baixa {
            color: #28a745;
            font-weight: bold;
        }
        
        .descricao-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .descricao-card h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .descricao-texto {
            line-height: 1.6;
            white-space: pre-wrap;
            background: white;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #e9ecef;
        }
        
        .historico-section {
            margin-top: 30px;
        }
        
        .historico-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .historico-list {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .historico-item {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            gap: 15px;
        }
        
        .historico-item:last-child {
            border-bottom: none;
        }
        
        .historico-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .historico-content {
            flex-grow: 1;
        }
        
        .historico-usuario {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .historico-data {
            font-size: 12px;
            color: #6c757d;
            margin-bottom: 8px;
        }
        
        .historico-texto {
            line-height: 1.5;
        }
        
        .sem-historico {
            text-align: center;
            padding: 30px;
            color: #6c757d;
            font-style: italic;
        }
        
        .acoes {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            flex-wrap: wrap;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        @media (max-width: 768px) {
            .osds-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .header-controls {
                justify-content: center;
            }
            
            .acoes {
                flex-direction: column;
            }
            
            .acoes .header-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media print {
            .header-controls,
            .acoes {
                display: none !important;
            }
            
            body {
                background: white;
                padding: 0;
            }
            
            .container {
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <h1><i class="fas fa-tasks"></i> Detalhes da OSDS</h1>
            </div>
            <div class="header-controls">
                <div class="user-info">
                    <img src="<?php echo isset($_SESSION['usuario_imagem']) ? $_SESSION['usuario_imagem'] : 'imagem/perfil.png'; ?>" alt="Usuário">
                    <span><?php echo isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : 'Usuário Não Logado'; ?></span>
                </div>
                <a href="consulta-osds.php" class="header-btn">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <button onclick="window.print()" class="header-btn btn-print">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </header>
        
        <div class="content">
            <div class="osds-header">
                <div class="osds-codigo">OSDS #<?php echo $osds['id']; ?> - <?php echo htmlspecialchars($osds['titulo']); ?></div>
                <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
            </div>
            
            <div class="details-grid">
                <div class="detail-card">
                    <div class="detail-label">Prioridade</div>
                    <div class="detail-value <?php echo $prioridade_class; ?>"><?php echo ucfirst(htmlspecialchars($osds['prioridade'])); ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">Data Prevista</div>
                    <div class="detail-value"><?php echo fmt_date_only($osds['data_prevista']); ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">Solicitante</div>
                    <div class="detail-value"><?php echo htmlspecialchars($osds['solicitante_nome']); ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">Departamento</div>
                    <div class="detail-value"><?php echo !empty($osds['departamento_nome']) ? htmlspecialchars($osds['departamento_nome']) : 'N/A'; ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">Técnico Responsável</div>
                    <div class="detail-value"><?php echo !empty($osds['tecnico_nome']) ? htmlspecialchars($osds['tecnico_nome']) : 'Não atribuído'; ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">Data de Criação</div>
                    <div class="detail-value"><?php echo fmt_datetime_utc_to_sp($osds['data_criacao']); ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">Data de Atualização</div>
                    <div class="detail-value"><?php echo !empty($osds['data_atualizacao']) ? fmt_datetime_utc_to_sp($osds['data_atualizacao']) : 'N/A'; ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">Data de Conclusão</div>
                    <div class="detail-value"><?php echo !empty($osds['data_conclusao']) ? fmt_datetime_utc_to_sp($osds['data_conclusao']) : 'N/A'; ?></div>
                </div>
            </div>
            
            <div class="descricao-card">
                <h3><i class="fas fa-align-left"></i> Descrição da Solicitação</h3>
                <div class="descricao-texto"><?php echo nl2br(htmlspecialchars($osds['descricao'])); ?></div>
            </div>
            
            <?php if (!empty($osds['solucao'])): ?>
            <div class="descricao-card">
                <h3><i class="fas fa-check-circle"></i> Solução Aplicada</h3>
                <div class="descricao-texto"><?php echo nl2br(htmlspecialchars($osds['solucao'])); ?></div>
            </div>
            <?php endif; ?>
            
            <div class="historico-section">
                <div class="historico-header">
                    <h3><i class="fas fa-history"></i> Histórico da OSDS</h3>
                </div>
                
                <div class="historico-list">
                    <?php if (!empty($historico)): ?>
                        <?php foreach ($historico as $item): ?>
                            <div class="historico-item">
                                <div class="historico-avatar">
                                    <?php echo strtoupper(substr($item['usuario_nome'], 0, 1)); ?>
                                </div>
                                <div class="historico-content">
                                    <div class="historico-usuario"><?php echo htmlspecialchars($item['usuario_nome']); ?></div>
                                    <div class="historico-data"><?php echo fmt_datetime_utc_to_sp($item['data_criacao']); ?></div>
                                    <div class="historico-texto"><?php echo nl2br(htmlspecialchars($item['comentario'])); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="sem-historico">
                            <i class="fas fa-info-circle"></i> Nenhum histórico registrado para esta OSDS.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="acoes">
                <a href="consulta-osds.php" class="header-btn btn-secondary">
                    <i class="fas fa-list"></i> Voltar para a Lista
                </a>
                <a href="editar-osds.php?id=<?php echo $osds_id; ?>" class="header-btn">
                    <i class="fas fa-edit"></i> Editar OSDS
                </a>
                <button onclick="window.print()" class="header-btn btn-print">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Função para melhorar a experiência de impressão
        function beforePrint() {
            document.body.classList.add('printing');
        }
        
        function afterPrint() {
            document.body.classList.remove('printing');
        }
        
        if (window.matchMedia) {
            let mediaQueryList = window.matchMedia('print');
            mediaQueryList.addListener(function(mql) {
                if (mql.matches) {
                    beforePrint();
                } else {
                    afterPrint();
                }
            });
        }
        
        window.onbeforeprint = beforePrint;
        window.onafterprint = afterPrint;
    </script>
</body>
</html>

<?php
// Fechar as conexões
$stmt->close();
if (isset($stmt_historico)) {
    $stmt_historico->close();
}
$conn->close();
?>