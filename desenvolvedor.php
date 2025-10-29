<?php
session_start();

// --- Configurações de fuso horário (se necessário para data/hora) ---
date_default_timezone_set('America/Sao_Paulo'); // Fuso horário de São Paulo

// --- Conexão com SQL Server ---
$serverName = "192.168.0.8, 1433"; // IP e porta do servidor SQL
$connectionOptions = array(
    "Database" => "dbkalpa", // Nome do banco de dados
    "Uid" => "sa",          // Usuário
    "PWD" => "aplak2904&",  // Senha
    "CharacterSet" => "UTF-8",
    "LoginTimeout" => 5,
    "ReturnDatesAsStrings" => true // Tenta retornar datas como strings para simplificar o PHP
);

// Utilizando sqlsrv_connect para conectar ao SQL Server
$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    // Se a conexão falhar, exibe o erro e para a execução
    // Em produção, considere logar este erro em vez de exibi-lo diretamente.
    $errors = sqlsrv_errors();
    $error_message = "Falha na conexão com o SQL Server: ";
    if ($errors) {
        foreach ($errors as $error) {
            $error_message .= "SQLSTATE: " . $error['SQLSTATE'] . ", Code: " . $error['code'] . ", Message: " . $error['message'] . "<br>";
        }
    }
    die($error_message);
}

// --- Variáveis de sessão para usuário logado ---
$usuario_logado_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$usuario_logado_imagem = isset($_SESSION['usuario_imagem']) ? $_SESSION['usuario_imagem'] : 'imagem/perfil.png';
$usuario_logado_nome = isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : 'Usuário Anônimo'; // Variável usada no HTML

// --- Funções de formatação de data (se necessárias para o HTML/CSV) ---
function fmt_date_only($date) {
    if ($date instanceof DateTime) {
        return $date->format('d/m/Y');
    } elseif (is_string($date)) {
        // Tenta converter a string do banco para DateTime se necessário
        $dateObj = DateTime::createFromFormat('Y-m-d H:i:s', $date); // Formato comum do SQL Server
        if ($dateObj) {
            return $dateObj->format('d/m/Y');
        } else {
            // Se não for o formato esperado, tenta usar strtotime como fallback
            $timestamp = strtotime($date);
            if ($timestamp) {
                return date('d/m/Y', $timestamp);
            } else {
                return $date; // Mantém a string original se não conseguir converter
            }
        }
    }
    return 'N/A';
}

function fmt_datetime_utc_to_sp($datetime_str) {
    if (empty($datetime_str)) {
        return 'N/A';
    }
    try {
        // Assume que a string pode ser UTC e converte para São Paulo
        $date_obj = new DateTime($datetime_str, new DateTimeZone('UTC'));
        $date_obj->setTimezone(new DateTimeZone('America/Sao_Paulo'));
        return $date_obj->format('d/m/Y H:i:s');
    } catch (Exception $e) {
        // Fallback se a string não for um formato reconhecível ou a zona não existir
        return $datetime_str;
    }
}

// --- Processamento de Exportação para CSV ---
if (isset($_POST['exportar_excel'])) {
    // Configura cabeçalhos para download CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment;filename="solicitacoes_' . date('Y-m-d') . '.csv"');

    // Cria um buffer de saída para escrever o CSV
    $output = fopen('php://output', 'w');

    // Escreve a linha de cabeçalho no CSV
    fputcsv($output, [
        'Cód',
        'Descrição',
        'Solicitante',
        'Desenvolvedor',
        'Etapa',
        'Inclusão'
    ], ';'); // Usa ponto e vírgula como delimitador

    // --- Consulta SQL para exportação ---
    $sSQL_export = "
        SELECT
            A.CodOSDS AS [Cód],
            A.Sistema + ' - ' + A.DescSolicitacao as [Descrição],
            B.Usuario + ' - ' + B.Nome AS [Solicitante],
            ISNULL(C.Usuario + ' - ' + C.Nome, ' - ') AS [Desenvolvedor],
            ISNULL(X.Descricao, 'Aguardando Início') AS Etapa,
            A.Dt_Incl AS [Inclusão]
        FROM tbl_OSDS A
        LEFT JOIN tbl_Usuarios B ON B.CodUsuario = A.CodUsuario
        LEFT JOIN tbl_Usuarios C ON C.CodUsuario = A.CodUserAtend
        OUTER APPLY (
            SELECT TOP 1
                BB.Descricao
            FROM tbl_Item_OSDS AA
            JOIN tbl_Tipo_Item_OSDS BB ON BB.CodTipo = AA.CodTipoItem_OSDS
            WHERE AA.CodOSDS = A.CodOSDS
            ORDER BY AA.Dt_Incl DESC
        ) X
        ORDER BY A.CodOSDS DESC
    ";

    // Executa a consulta para exportação
    $result_export = sqlsrv_query($conn, $sSQL_export);

    if ($result_export === false) {
        // Se houver erro na consulta, exibe o erro e para
        die("Erro ao executar consulta para exportação: " . print_r(sqlsrv_errors(), true));
    }

    // --- Preenche o CSV com os dados ---
    while ($row = sqlsrv_fetch_array($result_export, SQLSRV_FETCH_ASSOC)) {
        // Formata a data corretamente usando a função auxiliar
        $data_inclusao_formatada = fmt_date_only($row['Inclusão']);

        fputcsv($output, [
            $row['Cód'] ?? 'N/A',
            $row['Descrição'] ?? 'N/A',
            $row['Solicitante'] ?? 'N/A',
            $row['Desenvolvedor'] ?? 'N/A',
            $row['Etapa'] ?? 'N/A',
            $data_inclusao_formatada
        ], ';');
    }

    // Fecha o buffer e encerra o script
    fclose($output);
    sqlsrv_free_stmt($result_export); // Libera o resultado da consulta de exportação
    sqlsrv_close($conn); // Fecha a conexão
    exit;
}

// --- Consulta SQL principal para exibição na tela ---
$sSQL = "
    SELECT
        A.CodOSDS AS [Cód],
        A.Sistema + ' - ' + A.DescSolicitacao as [Descrição],
        B.Usuario + ' - ' + B.Nome AS [Solicitante],
        ISNULL(C.Usuario + ' - ' + C.Nome, ' - ') AS [Desenvolvedor],
        ISNULL(X.Descricao, 'Aguardando Início') AS Etapa, -- Assumindo que Etapa é o status
        A.Dt_Incl AS [Inclusão]
        -- Adicione aqui outros campos que o HTML espera (ex: Prioridade, Data_Prevista)
        -- Exemplo: , A.Prioridade AS [Prioridade], A.Data_Prevista AS [data_prevista]
    FROM tbl_OSDS A
    LEFT JOIN tbl_Usuarios B ON B.CodUsuario = A.CodUsuario
    LEFT JOIN tbl_Usuarios C ON C.CodUsuario = A.CodUserAtend
    OUTER APPLY (
        SELECT TOP 1
            BB.Descricao
        FROM tbl_Item_OSDS AA
        JOIN tbl_Tipo_Item_OSDS BB ON BB.CodTipo = AA.CodTipoItem_OSDS
        WHERE AA.CodOSDS = A.CodOSDS
        ORDER BY AA.Dt_Incl DESC
    ) X
    -- OUTER APPLY ( ... ) X2 -- Este OUTER APPLY parece que é para buscar o CodUsuarioQualidade, se necessário para outra lógica.
    ORDER BY A.CodOSDS DESC
";

// Executa a consulta principal
$result = sqlsrv_query($conn, $sSQL);

$total_registros = 0; // Inicializa o contador

if ($result === false) {
    // Em caso de erro na consulta principal, exibe o erro e define result como null para o HTML
    $error_message = "Erro na consulta SQL: ";
    $errors = sqlsrv_errors();
    if ($errors) {
        foreach ($errors as $error) {
            $error_message .= "SQLSTATE: " . $error['SQLSTATE'] . ", Error Code: " . $error['code'] . ", Message: " . $error['message'] . "<br>";
        }
    }
    // Você pode querer registrar $error_message em um log
    $result = null; // Define como null para o HTML saber que houve erro
} else {
    // Conta o número total de registros retornados para exibição
    $countSQL = "SELECT COUNT(*) AS Total FROM tbl_OSDS A LEFT JOIN tbl_Usuarios B ON B.CodUsuario = A.CodUsuario LEFT JOIN tbl_Usuarios C ON C.CodUsuario = A.CodUserAtend OUTER APPLY (SELECT TOP 1 BB.Descricao FROM tbl_Item_OSDS AA JOIN tbl_Tipo_Item_OSDS BB ON BB.CodTipo = AA.CodTipoItem_OSDS WHERE AA.CodOSDS = A.CodOSDS ORDER BY AA.Dt_Incl DESC) X"; // Simplifiquei a contagem, remova OUTER APPLY X2 se não for necessário para a contagem
    $countResult = sqlsrv_query($conn, $countSQL);
    if ($countResult) {
        $countRow = sqlsrv_fetch_array($countResult, SQLSRV_FETCH_ASSOC);
        $total_registros = $countRow['Total'] ?? 0;
        sqlsrv_free_stmt($countResult);
    } else {
        // Erro ao contar registros, o total ficará 0 ou exiba um erro se desejar
        // echo "Erro ao contar registros: " . print_r(sqlsrv_errors(), true);
    }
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
        /* ... seu CSS permanece o mesmo ... */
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
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        header {
            background: #000171; /* Pantone 2747 C - Azul escuro */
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
            min-width: 1000px;
        }
        
        th {
            background-color: #2700CB; /* Pantone 283 C - Azul principal */
            color: white;
            text-align: left;
            padding: 12px 15px;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        tr:hover {
            background-color: rgba(39, 0, 203, 0.05); /* Azul muito claro */
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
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
                <h1><i class="fas fa-laptop-code" ></i> <a href="dashboard.php"> Consulta de Solicitação de Desenv. Software: Módulo - Desenvolvedor</a></h1>
            </div>
            <div class="header-controls">
                <div class="user-info">
                    <span><?php echo htmlspecialchars($usuario_logado_nome); ?></span>
                </div>
                <a href="login.php" class="header-btn logout">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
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
                    <a href="#" class="action-btn" onclick="document.getElementById('form-excluir').submit(); return confirm('Tem certeza que deseja excluir as solicitações selecionadas?')">
                        <i class="fas fa-trash"></i> Excluir
                    </a>
                    <a href="dashboard.php" class="action-btn">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>
            
            <div class="content">
                <div class="filters">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="codigo">Código OSDS</label>
                            <input type="text" id="codigo" placeholder="Digite o código" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label style="visibility: hidden;">Checkbox</label> <div class="checkbox-group">
                                <input type="checkbox" id="minhas-solicitacoes" onchange="filtrarTabela()">
                                <label for="minhas-solicitacoes">Minhas Solic.</label>
                            </div>
                        </div>
                        <div class="filter-group">
                            <label for="data-inicio">Por período</label>
                            <div style="display: flex; gap: 5px; align-items: center;">
                                <input type="date" id="data-inicio" value="<?php echo date('Y-m-d'); ?>" onchange="filtrarTabela()">
                                <span>a</span>
                                <input type="date" id="data-fim" value="<?php echo date('Y-m-d'); ?>" onchange="filtrarTabela()">
                            </div>
                        </div>
                        <div class="filter-group">
                            <label for="etapa">Etapa</label>
                            <select id="etapa" onchange="filtrarTabela()">
                                <option value="todas">Todas</option>
                                <option value="em_andamento">Em Andamento</option>
                                <option value='pendente'>Pendente</option>
                                <option value='concluida'>Concluída</option>
                                </select>
                        </div>
                        <div class="filter-group">
                            <label for="descricao">Descrição</label>
                            <input type="text" id="descricao" placeholder="Buscar por descrição" onkeyup="filtrarTabela()">
                        </div>
                    </div>
                </div>
                
                <?php if ($result === null): // Verifica se houve erro na consulta principal ?>
                <div class="error-info">
                    <i class="fas fa-exclamation-triangle"></i> Erro ao carregar os dados do banco de dados. Por favor, tente novamente mais tarde.
                </div>
                <?php else: ?>
                <div class="results-info">
                    <i class="fas fa-filter"></i> Filtros para Procura - <span id="total-registros"><?php echo $total_registros; ?></span> registro(s) encontrado(s)
                </div>
                <?php endif; ?>
                
                <div class="table-container">
                    <form method="post" id="form-excluir" action="" onsubmit="return confirm('Tem certeza que deseja excluir as solicitações selecionadas?')">
                        <input type="hidden" name="excluir_solicitacoes" value="1"> <table id="tabela-solicitacoes">
                            <thead>
                                <tr>
                                    <th width="50"><input type="checkbox" id="select-all"></th>
                                    <th>Cód</th>
                                    <th>Descrição</th>
                                    <th>Etapa/Status</th>
                                    <th>Solicitante</th>
                                    <th>Desenvolvedor</th>
                                    <th>Inclusão</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($result) { // Verifica se $result é um recurso SQL válido
                                    while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
                                        // Lógica para definir a classe de status e texto
                                        $status_class = 'status-waiting';
                                        $status_text = $row['Etapa'] ?? 'Aguardando Início'; // Usa o campo Etapa como status

                                        switch (strtolower($status_text)) {
                                            case 'em andamento': // Ajuste estes valores para corresponder aos que VEM DO BANCO
                                                $status_class = 'status-analysis';
                                                break;
                                            case 'concluída':
                                                $status_class = 'status-finished';
                                                break;
                                            case 'pendente':
                                                $status_class = 'status-waiting';
                                                break;
                                            case 'liberado para teste': // Se existir este status, use .status-test
                                                $status_class = 'status-test';
                                                break;
                                            // Adicione mais casos conforme necessário para outros status no DB
                                        }
                                        
                                        // Formatação de datas para exibição
                                        $data_inclusao_formatada = fmt_date_only($row['Inclusão']);
                                        // Se você adicionou 'data_prevista' na query:
                                        // $data_prevista_formatada = fmt_date_only($row['data_prevista']);
                                    ?>
                                    <tr>
                                        <td><input type="checkbox" name="solicitacoes[]" value="<?php echo htmlspecialchars($row['Cód']); ?>" class="solicitacao-checkbox"></td>
                                        <td><?php echo htmlspecialchars($row['Cód']); ?></td>
                                        <td><?php echo htmlspecialchars($row['Descrição']); ?></td>
                                        <td><span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($status_text); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['Solicitante']); ?></td>
                                        <td><?php echo htmlspecialchars($row['Desenvolvedor']); ?></td>
                                        <td><?php echo $data_inclusao_formatada; ?></td>
                                    </tr>
                                    <?php
                                    }
                                } else {
                                    // Se $result foi null (erro na query) ou não trouxe resultados
                                    echo "<tr><td colspan='8'>Nenhuma solicitação encontrada ou erro ao carregar dados.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </form>
                </div>
                
                <div class="legend">
                    <h3>Como interpretar a lista:</h3>
                    <div class="legend-items">
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-verde"></div>
                            <span>Em Andamento - Solicitação sendo desenvolvida</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-azul"></div>
                            <span>Pendente - Aguardando início ou informações</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-laranja"></div>
                            <span>Liberado para Teste - Desenvolvimento concluído, em testes</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-azul-escuro"></div>
                            <span>Finalizada - Concluída e entregue</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Função para filtrar a tabela (ajustada para os dados atuais)
        function filtrarTabela() {
            const filtroCodigo = document.getElementById('codigo').value.toUpperCase();
            const filtroDescricao = document.getElementById('descricao').value.toUpperCase();
            const filtroEtapa = document.getElementById('etapa').value.toLowerCase(); // Filtro de etapa do select
            const minhasSolicitacoes = document.getElementById('minhas-solicitacoes').checked;
            
            // Implementar filtro por data se necessário:
            // const dataInicio = document.getElementById('data-inicio').value;
            // const dataFim = document.getElementById('data-fim').value;

            const tabela = document.getElementById('tabela-solicitacoes');
            const linhas = tabela.getElementsByTagName('tr');
            let totalVisiveis = 0;
            
            // Mapeamento de valores do select para os status no HTML (ajuste conforme o que é exibido)
            const statusMapeado = {
                'em_andamento': 'EM ANDAMENTO',
                'pendente': 'PENDENTE',
                'concluida': 'CONCLUÍDA',
                // Adicione outros mapeamentos se houver
            };
            const statusParaFiltrar = filtroEtapa === 'todas' ? '' : (statusMapeado[filtroEtapa] || '');


            // Começa do índice 1 para pular o cabeçalho
            for (let i = 1; i < linhas.length; i++) {
                const linha = linhas[i];
                const celulas = linha.cells; // Obtém todas as células da linha

                // Certifica-se de que a linha tem células suficientes para evitar erros
                if (celulas.length < 7) continue; 

                const colunaCodigo = celulas[1].textContent || celulas[1].innerText;
                const colunaDescricao = celulas[2].textContent || celulas[2].innerText;
                const colunaStatusElemento = celulas[3].querySelector('.status-badge'); // A célula com o badge
                const colunaStatus = colunaStatusElemento ? colunaStatusElemento.textContent.toUpperCase() : '';
                const colunaSolicitante = celulas[5].textContent || celulas[5].innerText; // A coluna do solicitante

                let deveMostrar = true;
                
                // Filtro por código
                if (filtroCodigo && colunaCodigo.toUpperCase().indexOf(filtroCodigo) === -1) {
                    deveMostrar = false;
                }
                
                // Filtro por descrição
                if (deveMostrar && filtroDescricao && colunaDescricao.toUpperCase().indexOf(filtroDescricao) === -1) {
                    deveMostrar = false;
                }
                
                // Filtro por etapa/status (usando o valor mapeado)
                if (deveMostrar && statusParaFiltrar && colunaStatus.indexOf(statusParaFiltrar) === -1) {
                    deveMostrar = false;
                }

                // Filtro "Minhas Solicitações" - Precisa do ID do usuário logado
                // Este filtro requer que o ID do usuário esteja disponível no escopo do JS ou que você o envie via PHP.
                // Assumindo que você tem uma variável global JS `usuario_logado_id` ou a pode obter.
                // Se não, você precisaria adicionar um input hidden con o ID do usuário logado no HTML.
                // Exemplo: <input type="hidden" id="usuario-atual-id" value="<?php echo $usuario_logado_id; ?>">
                if (deveMostrar && minhasSolicitacoes) {
                    // Esta parte requer a lógica para comparar com o solicitante atual.
                    // Se o ID do usuário logado estiver disponível (ex: $usuario_logado_id), você pode compará-lo.
                    // Ou se o nome do solicitante for conhecido e puder ser comparado.
                    // Para simplificar, vamos assumir que a comparação é possível com base no conteúdo da célula.
                    // const usuarioAtualId = document.getElementById('usuario-atual-id').value; // Se você adicionar este input
                    // const solicitanteDaLinha = celulas[5].textContent; // A coluna solicitante precisa conter o nome/ID
                    // if (solicitanteDaLinha.indexOf(usuarioAtualId) === -1) { // Exemplo: comparando IDs
                    //     deveMostrar = false;
                    // }
                    // Sem o ID do usuário logado no JS, este filtro pode não funcionar como esperado.
                    // Se você tiver o nome do usuário logado, pode tentar comparar com a coluna de solicitante.
                    // const nomeUsuarioLogado = "<?php echo htmlspecialchars($usuario_logado_nome); ?>"; // Exemplo
                    // if (colunaSolicitante.indexOf(nomeUsuarioLogado) === -1) {
                    //     deveMostrar = false;
                    // }
                }
                
                // Filtro por Data (ainda não implementado completamente no JS)
                // if (deveMostrar && dataInicio && dataFim) {
                //     const dataCel = celulas[7].textContent; // Assumindo que Inclusão é a coluna 7
                //     if (!dataCel || dataCel === 'N/A') {
                //         deveMostrar = false;
                //     } else {
                //         const [dia, mes, ano] = dataCel.split('/').map(Number);
                //         const dataLinha = new Date(ano, mes - 1, dia); // Mês é 0-indexado
                //         const inicio = new Date(dataInicio);
                //         const fim = new Date(dataFim);
                //
                //         if (dataLinha < inicio || dataLinha > fim) {
                //             deveMostrar = false;
                //         }
                //     }
                // }

                linha.style.display = deveMostrar ? '' : 'none';
                if (deveMostrar) {
                    totalVisiveis++;
                }
            }
            // Atualiza a contagem de registros visíveis
            document.getElementById('total-registros').textContent = totalVisiveis;
        }

        // Selecionar/Deselecionar todos os checkboxes
        document.getElementById('select-all').addEventListener('change', function() {
            const checkboxes = document.getElementsByClassName('solicitacao-checkbox');
            for (let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = this.checked;
            }
        });

        // Ao carregar a página, aplica os filtros (se houver valores nos inputs)
        document.addEventListener('DOMContentLoaded', function() {
            filtrarTabela(); // Chama a função para inicializar a visibilidade baseada nos filtros já preenchidos
        });

    </script>
</body>
</html>