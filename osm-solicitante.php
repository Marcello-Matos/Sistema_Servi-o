<?php
// Inicia a sessão para gerenciar dados do usuário
session_start();

// --- Configurações de Conexão com SQL Server ---
$serverName = "192.168.0.8, 1433";
$connectionOptions = [
    "Database" => "dbkalpa",
    "Uid" => "sa",
    "PWD" => "aplak2904&",
    "CharacterSet" => "UTF-8",
    "LoginTimeout" => 5,
    "ReturnDatesAsStrings" => true
];

// Cria a conexão com o SQL Server
$conn = sqlsrv_connect($serverName, $connectionOptions);

// Verifica se a conexão falhou
if ($conn === false) {
    // Se a conexão falhar, a página para aqui com um erro claro.
    die("ERRO CRÍTICO: Falha na conexão com o SQL Server. Verifique o IP, usuário e senha. Detalhes: " . print_r(sqlsrv_errors(), true));
}

// --- Variáveis de Sessão ---
$usuario_logado_id = $_SESSION['usuario_id'] ?? null;
$usuario_logado_imagem = $_SESSION['usuario_imagem'] ?? 'imagem/perfil.png';
$usuario_logado_nome = $_SESSION['usuario_nome'] ?? 'Usuário Anônimo';
$nivel_acesso_usuario = $_SESSION['nivel_acesso'] ?? '';

// Função para formatar data/hora UTC para formato brasileiro
function fmt_datetime_utc_to_sp($datetime) {
    if (!$datetime) return 'N/A';
    
    // Se já é uma string, tenta converter
    if (is_string($datetime)) {
        $datetime = strtotime($datetime);
    }
    
    // Se é um objeto DateTime (do SQL Server)
    if (is_object($datetime) && method_exists($datetime, 'format')) {
        return $datetime->format('d/m/Y H:i');
    }
    
    // Se é um timestamp
    if (is_numeric($datetime)) {
        return date('d/m/Y H:i', $datetime);
    }
    
    return 'N/A';
}

// --- Processamento de Exportação para Excel ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['exportar_excel'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="solicitacoes_osm_' . date('Y-m-d') . '.xls"');
    
    // Construir a query para exportação (sem limites)
    $export_query = construirQueryOSM();
    $export_result = sqlsrv_query($conn, $export_query);
    
    if ($export_result === false) {
        die("Erro na consulta de exportação: " . print_r(sqlsrv_errors(), true));
    }
    
    // Cabeçalhos do Excel
    echo "OSM\tÁrea Atendimento\tCélula\tProblema\tAndamento\tPrioridade\tStatus\tInclusão\tAtualização\n";
    
    while ($row = sqlsrv_fetch_array($export_result, SQLSRV_FETCH_ASSOC)) {
        $status_text = obterStatusTexto($row['status'] ?? '');
        
        echo $row['codigo'] . "\t";
        echo $row['area_atendimento'] . "\t";
        echo $row['celula'] . "\t";
        echo $row['descricao'] . "\t";
        echo $row['andamento'] . "\t";
        echo ($row['prioridade'] ?? 'N/A') . "\t";
        echo $status_text . "\t";
        echo fmt_datetime_utc_to_sp($row['created_at'] ?? null) . "\t";
        echo fmt_datetime_utc_to_sp($row['updated_at'] ?? null) . "\n";
    }
    
    sqlsrv_free_stmt($export_result);
    exit();
}

// --- Função para construir a query principal ---
function construirQueryOSM() {
    $query = "
        SELECT 
            A.CodOSM AS codigo,
            CONVERT(VARCHAR, A.DtIncl, 120) AS created_at,
            CONVERT(VARCHAR, A.DtServIni, 120) AS updated_at,
            CASE 
                WHEN A.TipoServico = 0 THEN 'Mecânica'
                WHEN A.TipoServico = 1 THEN 'Elétrica'
                WHEN A.TipoServico = 2 THEN 'Predial'
                WHEN A.TipoServico = 3 THEN 'Informática'
                WHEN A.TipoServico = 4 THEN 'Serviço 3º'
                WHEN A.TipoServico = 5 THEN 'Ferramentaria'
            END AS area_atendimento,
            ISNULL(D.Descricao, F.Sistema) AS celula,
            CASE 
                WHEN A.Opcao = 0 THEN B.Descricao  
                ELSE A.DescEquipServ  
            END + ' - ' + A.DescProblema + ' - ' + A.Identificacao AS descricao,
            CASE 
                WHEN A.DtServAceite IS NOT NULL THEN '100% - Finalizada'
                WHEN A.DtServFim IS NOT NULL THEN '75% - Manut. terminada'
                WHEN A.DtServIni IS NOT NULL AND H.CodPausa IS NULL THEN '50% - Manut. iniciada'
                WHEN A.DtServIni IS NOT NULL AND H.CodPausa IS NOT NULL THEN '50% - Manut. Pausada'
                ELSE '25% - Aguard. início'
            END AS andamento,
            'media' AS prioridade, -- Valor padrão, pois não há campo de prioridade na TBL_OSM
            CASE 
                WHEN A.DtServAceite IS NOT NULL THEN 'concluida'
                WHEN A.DtServFim IS NOT NULL THEN 'liberado_teste'
                WHEN A.DtServIni IS NOT NULL THEN 'em_andamento'
                ELSE 'pendente'
            END AS status
        FROM TBL_OSM A
        LEFT JOIN tbl_Maquina B ON B.CodMaquina = A.CodMaquina AND B.CodEmpresa = A.CodEmpresa  
        LEFT JOIN tbl_CelulaMaquina C ON C.CodMaquina = B.CodMaquina
        LEFT JOIN tbl_Celulas D ON D.CodCelula = C.CodCelula
        LEFT JOIN tbl_Usuarios E ON E.CodUsuario = A.CodUsuario
        LEFT JOIN tbl_CentroCusto F ON F.CodCentroCusto = E.CodCentroCusto
        LEFT JOIN tbl_Usuarios G ON G.CodUsuario = A.CodUserAtend
        LEFT JOIN TBL_OSM_PAUSA H ON H.CodOSM = A.CodOSM AND H.Dt_Fim IS NULL
        WHERE 1=1
    ";
    
    // Adicionar filtros se aplicável
    if (isset($_GET['filtro_osm']) && !empty($_GET['filtro_osm'])) {
        $query .= " AND A.CodOSM LIKE '%" . $_GET['filtro_osm'] . "%'";
    }
    
    // Adicionar mais filtros conforme necessário...
    
    $query .= " ORDER BY A.CodOSM DESC";
    
    return $query;
}

// --- Função para obter texto do status ---
function obterStatusTexto($status) {
    switch ($status) {
        case 'em_andamento': return 'Em Andamento';
        case 'pendente': return 'Pendente';
        case 'concluida': return 'Concluída';
        case 'liberado_teste': return 'Liberado para Teste';
        default: return 'Desconhecido';
    }
}

// --- Consulta principal para exibição na tabela ---
$query_principal = construirQueryOSM();
$result = sqlsrv_query($conn, $query_principal);

if ($result === false) {
    die("Erro na consulta principal: " . print_r(sqlsrv_errors(), true));
}

// Contar o total de registros
$total_registros = 0;
$count_query = "SELECT COUNT(*) as total FROM (" . construirQueryOSM() . ") AS subquery";
$count_result = sqlsrv_query($conn, $count_query);
if ($count_result) {
    $row = sqlsrv_fetch_array($count_result, SQLSRV_FETCH_ASSOC);
    $total_registros = $row['total'];
    sqlsrv_free_stmt($count_result);
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema SamKalpa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="imagem/favicon.png">
    <style>
        /* Estilos CSS fornecidos - COM AJUSTES PARA CABER NA TELA */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background-color: #f5f7f9;
            color: #333;
            padding: 10px; /* Reduzido de 20px */
            overflow-x: hidden; /* Impede scroll horizontal no body */
        }
        .container {
            max-width: 100%; /* Alterado para 100% */
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        header {
            background: #000171; /* Pantone 2747 C - Azul escuro */
            color: white;
            padding: 15px 20px; /* Reduzido vertical padding */
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo h1 {
            font-size: 20px; /* Reduzido de 24px */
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
            border: 2px solid #2700CB; /* Pantone 283 C - Azul principal */
        }
        .header-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: #2700CB; /* Pantone 283 C - Azul principal */
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 14px;
            text-decoration: none;
        }
        .header-btn:hover {
            background: #000171; /* Pantone 2747 C - Azul escuro */
        }
        .header-btn.logout {
            background: #FF4713; /* Pantone 172 C - Laranja */
        }
        .header-btn.logout:hover {
            background: #d13a0b; /* Laranja mais escuro para hover */
        }
        .main-content {
            display: flex;
            min-height: 600px;
        }
        .sidebar {
            width: 220px;
            background: #34495e;
            color: white;
            padding: 20px 0;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 0 15px;
        }
        .action-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            text-align: left;
            font-size: 15px;
            text-decoration: none;
            width: 100%;
            justify-content: flex-start;
        }
        .action-btn:hover {
            background: #2700CB; /* Pantone 283 C - Azul principal */
        }
        /* Estilo específico para o formulário de exportação */
        .export-form {
            display: flex;
            width: 100%;
        }
        .export-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            text-align: left;
            font-size: 15px;
            width: 100%;
            justify-content: flex-start;
        }
        .export-btn:hover {
            background: #2700CB; /* Pantone 283 C - Azul principal */
        }
        .content {
            flex: 1;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }
        .filters {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-group label {
            font-weight: 500;
            font-size: 14px;
        }
        .filter-group input, .filter-group select {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .checkbox-group input {
            width: auto;
        }
        .results-info {
            background: #91F534; /* Pantone 2291 C - Verde */
            color: #000; /* Texto preto para melhor contraste */
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-weight: 500;
        }
        .error-info {
            background: #FF4713; /* Pantone 172 C - Laranja */
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-weight: 500;
        }
        .table-container {
            overflow-x: auto;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            flex: 1;
            max-height: 400px;
            overflow-y: auto;
        }
        .table-container::-webkit-scrollbar {
            width: 8px;
        }
        .table-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        .table-container::-webkit-scrollbar-thumb {
            background: #2700CB; /* Pantone 283 C - Azul principal */
            border-radius: 4px;
        }
        .table-container::-webkit-scrollbar-thumb:hover {
            background: #000171; /* Pantone 2747 C - Azul escuro */
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed; /* ADIÇÃO IMPORTANTE: Força layout fixo */
        }
        th {
            background-color: #2700CB; /* Pantone 283 C - Azul principal */
            color: white;
            text-align: left;
            padding: 8px 10px; /* Reduzido de 12px 15px */
            position: sticky;
            top: 0;
            z-index: 10;
        }
        td {
            padding: 8px 10px; /* Reduzido de 12px 15px */
            border-bottom: 1px solid #dee2e6;
            white-space: nowrap; /* Impede quebra de linha */
            overflow: hidden; /* Esconde conteúdo excedente */
            text-overflow: ellipsis; /* Adiciona "..." se texto for muito longo */
        }
        /* Definindo larguras específicas para as colunas */
        th:nth-child(1), td:nth-child(1) { width: 70px; } /* OSM */
        th:nth-child(2), td:nth-child(2) { width: 120px; } /* Área Atendimento */
        th:nth-child(3), td:nth-child(3) { width: 120px; } /* Célula */
        th:nth-child(4), td:nth-child(4) { width: 300px; } /* Problema - Largura aumentada */
        th:nth-child(5), td:nth-child(5) { width: 150px; } /* Andamento */
        th:nth-child(6), td:nth-child(6) { width: 90px; } /* Prioridade */
        th:nth-child(7), td:nth-child(7) { width: 130px; } /* Status */
        th:nth-child(8), td:nth-child(8) { width: 120px; } /* Inclusão */
        th:nth-child(9), td:nth-child(9) { width: 120px; } /* Atualização */
        
        /* Ajustes para a coluna Problema - permite quebra controlada */
        td:nth-child(4) {
            white-space: normal; /* Permite quebra de linha */
            word-wrap: break-word; /* Quebra palavras longas */
            max-width: 300px; /* Largura máxima */
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: rgba(39, 0, 203, 0.05); /* Azul muito claro */
            cursor: pointer;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap; /* CORREÇÃO: Impede quebra de linha */
        }
        /* Atualizando as cores dos status para usar as cores da EMBAQUIM */
        .status-analysis {
            background-color: #91F534; /* Pantone 2291 C - Verde */
            color: #000;
        }
        .status-waiting {
            background-color: #2700CB; /* Pantone 283 C - Azul principal */
            color: white;
        }
        .status-test {
            background-color: #FF4713; /* Pantone 172 C - Laranja */
            color: white;
        }
        .status-finished {
            background-color: #000171; /* Pantone 2747 C - Azul escuro */
            color: white;
        }
        .legend {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        .legend h3 {
            margin-bottom: 10px;
            color: #2c3e50;
        }
        .legend-items {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        .legend-color {
            width: 15px;
            height: 15px;
            border-radius: 50%;
        }
        /* Adicionando as cores específicas da EMBAQUIM */
        .color-embaquim-azul {
            background-color: #2700CB; /* Pantone 283 C */
        }
        .color-embaquim-azul-escuro {
            background-color: #000171; /* Pantone 2747 C */
        }
        .color-embaquim-branco {
            background-color: #ffffff;
            border: 1px solid #ddd;
        }
        .color-embaquim-verde {
            background-color: #91F534; /* Pantone 2291 C */
        }
        .color-embaquim-laranja {
            background-color: #FF4713; /* Pantone 172 C */
        }
        @media (max-width: 992px) {
            .main-content {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                padding: 15px;
            }
            .actions {
                flex-direction: row;
                overflow-x: auto;
                padding-bottom: 10px;
            }
            .action-btn, .export-btn {
                white-space: nowrap;
                width: auto;
                min-width: 120px;
            }
            .header-controls {
                flex-direction: column;
                align-items: flex-end;
                gap: 10px;
            }
        }
        @media (max-width: 768px) {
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
            .actions {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <h1><i class="fas fa-user-plus"></i> <a href="dashboard.php"> Consulta de Solicitação de Desenv. Software: Módulo - Solicitante</a></h1>
            </div>
            <div class="header-controls">
                <div class="user-info">
                    <?php if (isset($_SESSION['usuario_nome'])): ?>
                        <span> <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>!</span>
                        <!--<img src="<?php echo htmlspecialchars($usuario_logado_imagem); ?>" alt="Avatar do Usuário">-->
                    <?php endif; ?>
                </div>
                </div>
        </header>

        <div class="main-content">
            <div class="sidebar">
                <div class="actions">
                    <a href="nova-solicitacao.php" class="action-btn">
                        <i class="fas fa-plus"></i> Novo
                    </a>
                    <form method="post" class="export-form">
                        <button type="submit" name="exportar_excel" class="export-btn">
                            <i class="fas fa-file-export"></i> Exportar
                        </button>
                    </form>
                    <a href="dashboard.php" class="action-btn">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                    <a href="login.php" class="action-btn logout">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                </div>
            </div>

            <div class="content">
                <div class="filters">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="osm">Código OSM</label>
                            <input type="text" id="osm" placeholder="Digite o código" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="area_atendimento">Área de Atendimento</label>
                            <input type="text" id="area_atendimento" placeholder="Área" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="celula">Célula</label>
                            <input type="text" id="celula" placeholder="Célula" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="problema">Problema</label>
                            <input type="text" id="problema" placeholder="Problema" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="andamento">Andamento</label>
                            <input type="text" id="andamento" placeholder="Andamento" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="prioridade">Prioridade</label>
                            <select id="prioridade" onchange="filtrarTabela()">
                                <option value="todas">Todas</option>
                                <option value="baixa">Baixa</option>
                                <option value="media">Média</option>
                                <option value="alta">Alta</option>
                                <option value="urgente">Urgente</option>
                            </select>
                        </div>
                                                <div class="filter-group">
                            <label for="status">Status</label>
                            <select id="status" onchange="filtrarTabela()">
                                <option value="todos">Todos</option>
                                <option value="pendente">Pendente</option>
                                <option value="em_andamento">Em Andamento</option>
                                <option value="liberado_teste">Liberado para Teste</option>
                                <option value="concluida">Concluída</option>
                            </select>
                        </div>
                    </div>
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="data_inicio">Data de Início</label>
                            <input type="date" id="data_inicio" onchange="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="data_fim">Data de Fim</label>
                            <input type="date" id="data_fim" onchange="filtrarTabela()">
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="minhas_solicitacoes" onchange="filtrarTabela()">
                            <label for="minhas_solicitacoes">Apenas minhas solicitações</label>
                        </div>
                    </div>
                </div>

                <?php if ($total_registros > 0): ?>
                    <div class="results-info">
                        <i class="fas fa-info-circle"></i> 
                        <?php echo $total_registros; ?> solicitação(ões) encontrada(s)
                    </div>
                <?php else: ?>
                    <div class="error-info">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Nenhuma solicitação encontrada com os filtros aplicados
                    </div>
                <?php endif; ?>

                <div class="table-container">
                    <table id="tabela-osm">
                        <thead>
                            <tr>
                                <th>OSM</th>
                                <th>Área Atendimento</th>
                                <th>Célula</th>
                                <th>Problema</th>
                                <th>Andamento</th>
                                <th>Prioridade</th>
                                <th>Status</th>
                                <th>Inclusão</th>
                                <th>Atualização</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)): ?>
                                <?php 
                                $status_class = '';
                                switch ($row['status']) {
                                    case 'pendente': $status_class = 'status-waiting'; break;
                                    case 'em_andamento': $status_class = 'status-analysis'; break;
                                    case 'liberado_teste': $status_class = 'status-test'; break;
                                    case 'concluida': $status_class = 'status-finished'; break;
                                }
                                ?>
                                <tr onclick="window.location='detalhes-osm.php?codigo=<?php echo $row['codigo']; ?>'">
                                    <td><?php echo htmlspecialchars($row['codigo']); ?></td>
                                    <td><?php echo htmlspecialchars($row['area_atendimento']); ?></td>
                                    <td><?php echo htmlspecialchars($row['celula']); ?></td>
                                    <td><?php echo htmlspecialchars($row['descricao']); ?></td>
                                    <td><?php echo htmlspecialchars($row['andamento']); ?></td>
                                    <td><?php echo htmlspecialchars($row['prioridade']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo obterStatusTexto($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo fmt_datetime_utc_to_sp($row['created_at']); ?></td>
                                    <td><?php echo fmt_datetime_utc_to_sp($row['updated_at']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="legend">
                    <h3>Legenda de Status</h3>
                    <div class="legend-items">
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-azul"></div>
                            <span>Pendente</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-verde"></div>
                            <span>Em Andamento</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-laranja"></div>
                            <span>Liberado para Teste</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-azul-escuro"></div>
                            <span>Concluída</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function filtrarTabela() {
            // Obter valores dos filtros
            const osm = document.getElementById('osm').value.toLowerCase();
            const areaAtendimento = document.getElementById('area_atendimento').value.toLowerCase();
            const celula = document.getElementById('celula').value.toLowerCase();
            const problema = document.getElementById('problema').value.toLowerCase();
            const andamento = document.getElementById('andamento').value.toLowerCase();
            const prioridade = document.getElementById('prioridade').value;
            const status = document.getElementById('status').value;
            const dataInicio = document.getElementById('data_inicio').value;
            const dataFim = document.getElementById('data_fim').value;
            const minhasSolicitacoes = document.getElementById('minhas_solicitacoes').checked;

            const tabela = document.getElementById('tabela-osm');
            const linhas = tabela.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            // Contador de resultados
            let resultadosEncontrados = 0;

            for (let i = 0; i < linhas.length; i++) {
                const celulas = linhas[i].getElementsByTagName('td');
                
                // Verificar filtros de texto
                const textoOSM = celulas[0].textContent.toLowerCase();
                const textoArea = celulas[1].textContent.toLowerCase();
                const textoCelula = celulas[2].textContent.toLowerCase();
                const textoProblema = celulas[3].textContent.toLowerCase();
                const textoAndamento = celulas[4].textContent.toLowerCase();
                const textoPrioridade = celulas[5].textContent.toLowerCase();
                const textoStatus = celulas[6].textContent.toLowerCase();
                const textoDataInclusao = celulas[7].textContent;
                
                let exibir = true;

                // Aplicar filtros
                if (osm && !textoOSM.includes(osm)) exibir = false;
                if (areaAtendimento && !textoArea.includes(areaAtendimento)) exibir = false;
                if (celula && !textoCelula.includes(celula)) exibir = false;
                if (problema && !textoProblema.includes(problema)) exibir = false;
                if (andamento && !textoAndamento.includes(andamento)) exibir = false;
                
                // Filtro de prioridade
                if (prioridade !== 'todas' && textoPrioridade !== prioridade) exibir = false;
                
                // Filtro de status
                if (status !== 'todos') {
                    const statusMap = {
                        'pendente': 'pendente',
                        'em_andamento': 'em andamento',
                        'liberado_teste': 'liberado para teste',
                        'concluida': 'concluída'
                    };
                    
                    if (!textoStatus.includes(statusMap[status])) exibir = false;
                }
                
                // Filtro de data (simplificado)
                if (dataInicio && textoDataInclusao) {
                    const dataInclusao = textoDataInclusao.split(' ')[0].split('/').reverse().join('-');
                    if (dataInclusao < dataInicio) exibir = false;
                }
                
                if (dataFim && textoDataInclusao) {
                    const dataInclusao = textoDataInclusao.split(' ')[0].split('/').reverse().join('-');
                    if (dataInclusao > dataFim) exibir = false;
                }

                // Exibir ou ocultar linha conforme os filtros
                linhas[i].style.display = exibir ? '' : 'none';
                
                if (exibir) resultadosEncontrados++;
            }

            // Atualizar contador de resultados
            const infoElement = document.querySelector('.results-info, .error-info');
            if (resultadosEncontrados > 0) {
                if (infoElement.classList.contains('error-info')) {
                    infoElement.className = 'results-info';
                }
                infoElement.innerHTML = `<i class="fas fa-info-circle"></i> ${resultadosEncontrados} solicitação(ões) encontrada(s)`;
            } else {
                if (infoElement.classList.contains('results-info')) {
                    infoElement.className = 'error-info';
                }
                infoElement.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Nenhuma solicitação encontrada com os filtros aplicados`;
            }
        }

        // Inicializar a tabela com todos os dados visíveis
        document.addEventListener('DOMContentLoaded', function() {
            filtrarTabela(); // Aplicar filtros iniciais se houver valores padrão
        });

         // ... (as outras funções como initializeFlatpickr, etc., continuam aqui) ...

 async function salvarSolicitacao() {
     const form = document.getElementById('formOSM');
     
     // Validação no lado do cliente (opcional, mas recomendado)
     if (!form.checkValidity()) {
         showNotification('Por favor, preencha todos os campos obrigatórios.', 'warning');
         form.reportValidity(); // Mostra quais campos estão faltando
         return;
     }

     const formData = new FormData(form);

     // Pega o valor dos radios manualmente para garantir
     const tipoManutencao = document.querySelector('input[name="tipo"]:checked');
     if (tipoManutencao) formData.set('tipo', tipoManutencao.value);

     const areaAtendimento = document.querySelector('input[name="area"]:checked');
     if (areaAtendimento) formData.set('area', areaAtendimento.value);

     const saveButton = document.querySelector('button[onclick="salvarSolicitacao()"]');
     saveButton.disabled = true;
     saveButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';

     try {
         const response = await fetch('salvar-osm.php', {
             method: 'POST',
             body: formData
         });

         // Verifica se a resposta do servidor é OK antes de tentar ler o JSON
         if (!response.ok) {
             throw new Error(`Erro do servidor: ${response.status} ${response.statusText}`);
         }

         const result = await response.json();

         if (result.success) {
             showNotification(result.message, 'success');
             setTimeout(() => {
                 window.location.href = 'osm-solicitante.php';
             }, 2000);
         } else {
             // Mostra a mensagem de erro vinda do PHP
             showNotification('Erro: ' + result.message, 'danger');
         }

     } catch (error) {
         showNotification('Erro de comunicação. Verifique o console para detalhes.', 'danger');
         console.error('Erro na função salvarSolicitacao:', error);
     } finally {
         saveButton.disabled = false;
         saveButton.innerHTML = '<i class="fas fa-save"></i> Salvar Solicitação';
     }
 }

 // ... (as outras funções como salvar, imprimir, etc., continuam aqui) ...

    </script>
</body>
</html>

<?php
// Liberar recursos
sqlsrv_free_stmt($result);
sqlsrv_close($conn);
?>