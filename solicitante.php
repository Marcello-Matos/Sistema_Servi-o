<?php
session_start();

// --- Conexão com SQL Server ---
$serverName = "192.168.0.8, 1433"; // IP e porta do servidor SQL
$connectionOptions = array(
    "Database" => "dbkalpa", // Nome do banco de dados
    "Uid" => "sa",           // Usuário
    "PWD" => "aplak2904&",   // Senha
    "CharacterSet" => "UTF-8",
    "LoginTimeout" => 5,
    "ReturnDatesAsStrings" => true
);

// Utilizando sqlsrv_connect para conectar ao SQL Server
$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    // Se a conexão falhar, exibe o erro e para a execução
    die("Falha na conexão com o SQL Server: " . print_r(sqlsrv_errors(), true));
}

// --- Variáveis de sessão para usuário logado (se aplicável) ---
$usuario_logado_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$usuario_logado_imagem = isset($_SESSION['usuario_imagem']) ? $_SESSION['usuario_imagem'] : 'imagem/perfil.png';
$usuario_logado_nome = isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : 'Usuário Anônimo'; // Adicione esta linha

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
    // A consulta de exportação deve ser a mesma que a de exibição principal,
    // garantindo que os mesmos dados sejam exportados.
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
        // Formata a data corretamente
        $data_inclusao = 'N/A';
        if ($row['Inclusão'] !== null) {
            if (is_object($row['Inclusão']) && get_class($row['Inclusão']) === 'DateTime') {
                $data_inclusao = $row['Inclusão']->format('d/m/Y');
            } else {
                $data_inclusao = date('d/m/Y', strtotime($row['Inclusão']));
            }
        }
        
        fputcsv($output, [
            $row['Cód'] ?? 'N/A',
            $row['Descrição'] ?? 'N/A',
            $row['Solicitante'] ?? 'N/A',
            $row['Desenvolvedor'] ?? 'N/A',
            $row['Etapa'] ?? 'N/A',
            $data_inclusao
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
        ISNULL(X.Descricao, 'Aguardando Início') AS Etapa,
        ISNULL(A.CodUsuario,0) AS CodUsuario,
        X2.CodUsuarioQualidade,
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
    OUTER APPLY (
        SELECT TOP 1
            CC.CodOSDS,
            CC.CodUsuarioQualidade
        FROM tbl_Item_OSDS CC
        WHERE CC.CodOSDS = A.CodOSDS
            AND CC.CodUsuarioQualidade IS NOT NULL
    ) X2
    ORDER BY A.CodOSDS DESC
";

// Executa a consulta principal
$result = sqlsrv_query($conn, $sSQL);

if ($result === false) {
    // Em caso de erro na consulta principal, exibe o erro
    $error_message = "Erro na consulta SQL: ";
    $errors = sqlsrv_errors();
    if ($errors) {
        foreach ($errors as $error) {
            $error_message .= "SQLSTATE: " . $error['SQLSTATE'] . ", Error Code: " . $error['code'] . ", Message: " . $error['message'] . "<br>";
        }
    }
    die($error_message);
}

// Conta o número total de registros retornados para exibição
$total_registros = 0;
if ($result) {
    // Primeiro, executamos uma consulta separada para contar o total de registros
    $countSQL = "
        SELECT COUNT(*) AS Total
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
        OUTER APPLY (
            SELECT TOP 1
                CC.CodOSDS,
                CC.CodUsuarioQualidade
            FROM tbl_Item_OSDS CC
            WHERE CC.CodOSDS = A.CodOSDS
                AND CC.CodUsuarioQualidade IS NOT NULL
        ) X2
    ";
    
    $countResult = sqlsrv_query($conn, $countSQL);
    if ($countResult) {
        $countRow = sqlsrv_fetch_array($countResult, SQLSRV_FETCH_ASSOC);
        $total_registros = $countRow['Total'] ?? 0;
        sqlsrv_free_stmt($countResult);
    } else {
        // Se a consulta de contagem falhar, exibe o erro (opcional)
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
        /* --- Estilos CSS (mantidos do seu código original) --- */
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
            cursor: pointer;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        /* Atualizando as cores dos status para usar as cores da EMBAQUIM */
        .status-analysis { /* Cor para "Em Andamento" */
            background-color: #91F534; /* Pantone 2291 C - Verde */
            color: #000;
        }

        .status-waiting { /* Cor para "Pendente" */
            background-color: #2700CB; /* Pantone 283 C - Azul principal */
            color: white;
        }

        .status-test { /* Cor para "Liberado para Teste" ou similar */
            background-color: #FF4713; /* Pantone 172 C - Laranja */
            color: white;
        }

        .status-finished { /* Cor para "Concluída" */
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
        /* --- Fim dos Estilos CSS --- */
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
                    <a href="osds-nova.php" class="action-btn">
                        <i class="fas fa-plus"></i> Novo
                    </a>
                    <form method="post" class="export-form">
                        <button type="submit" name="exportar_excel" class="export-btn">
                            <i class="fas fa-file-export"></i> Exportar CSV
                        </button>
                    </form>
                    <a href="dashboard.php" class="action-btn">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>

            <div class="content">
                <div class="filters">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="filtro-codigo">Código OSDS</label>
                            <input type="text" id="filtro-codigo" placeholder="Digite o código" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="filtro-solicitante">Solicitante</label>
                            <input type="text" id="filtro-solicitante" placeholder="Nome do solicitante" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="filtro-desenvolvedor">Desenvolvedor</label>
                            <input type="text" id="filtro-desenvolvedor" placeholder="Nome do dev" onkeyup="filtrarTabela()">
                        </div>
                        <div class="filter-group">
                            <label for="filtro-etapa">Etapa</label>
                            <select id="filtro-etapa" onchange="filtrarTabela()">
                                <option value="todas">Todas</option>
                                <option value="Aguardando Início">Aguardando Início</option>
                                <option value="Em Desenvolvimento">Em Desenvolvimento</option>
                                <option value="Em Testes">Em Testes</option>
                                <option value="Concluída">Concluída</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="filtro-data-inclusao">Por período (Inclusão)</label>
                            <div style="display: flex; gap: 5px; align-items: center;">
                                <input type="date" id="filtro-data-inclusao-inicio" onchange="filtrarTabela()">
                                <span>a</span>
                                <input type="date" id="filtro-data-inclusao-fim" onchange="filtrarTabela()">
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($result === false): ?>
                <div class="error-info">
                    <i class="fas fa-exclamation-triangle"></i> Erro no banco de dados. Por favor, verifique os logs ou contate o administrador.
                </div>
                <?php else: ?>
                <div class="results-info">
                    <i class="fas fa-filter"></i> Total de registros: <span id="total-registros"><?php echo $total_registros; ?></span>
                </div>
                <?php endif; ?>

                <div class="table-container">
                    <table id="tabela-solicitacoes">
                        <thead>
                            <tr>
                                <th>Cód</th>
                                <th>Descrição</th>
                                <th>Solicitante</th>
                                <th>Desenvolvedor</th>
                                <th>Etapa</th>
                                <th>Inclusão</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $contador_linhas = 0;
                            if ($result && $total_registros > 0) {
                                while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
                                    $contador_linhas++;
                                    // --- Mapeamento de Status para Classes CSS ---
                                    $etapa = $row['Etapa'];
                                    $status_class = 'status-waiting'; // Padrão
                                    $status_text = $etapa; // Usa a descrição da etapa como texto

                                    // Mapeamento das etapas para as classes CSS
                                    switch (strtolower($etapa)) {
                                        case 'em andamento':
                                        case 'em desenvolvimento':
                                            $status_class = 'status-analysis';
                                            break;
                                        case 'aguardando início':
                                        case 'pendente':
                                            $status_class = 'status-waiting';
                                            break;
                                        case 'em testes':
                                        case 'liberado para teste': // Exemplo, ajuste se necessário
                                            $status_class = 'status-test';
                                            break;
                                        case 'concluída':
                                            $status_class = 'status-finished';
                                            break;
                                        default:
                                            // Se a etapa não for reconhecida, mantém o padrão ou usa outra classe
                                            $status_class = 'status-waiting'; // Ou outra classe padrão
                                            break;
                                    }

                                    // --- Formatação de Datas ---
                                    $data_inclusao_formatada = 'N/A';
                                    if ($row['Inclusão'] !== null) {
                                        if (is_object($row['Inclusão']) && get_class($row['Inclusão']) === 'DateTime') {
                                            $data_inclusao_formatada = $row['Inclusão']->format('d/m/Y');
                                        } else {
                                            $data_inclusao_formatada = date('d/m/Y', strtotime($row['Inclusão']));
                                        }
                                    }

                                    // --- Formatação do Solicitante e Desenvolvedor ---
                                    $solicitante_display = $row['Solicitante'] ?? 'N/A';
                                    $desenvolvedor_display = $row['Desenvolvedor'] ?? 'N/A';

                                    // --- Obter ID da solicitação para link (se aplicável) ---
                                    $solicitacao_id = $row['Cód'] ?? '';
                                    ?>
                                    <tr data-osds-id="<?php echo htmlspecialchars($solicitacao_id); ?>">
                                        <td><?php echo htmlspecialchars($row['Cód'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['Descrição'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($solicitante_display); ?></td>
                                        <td><?php echo htmlspecialchars($desenvolvedor_display); ?></td>
                                        <td><span class='status-badge <?php echo $status_class; ?>'><?php echo htmlspecialchars($status_text); ?></span></td>
                                        <td><?php echo $data_inclusao_formatada; ?></td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                echo "<tr><td colspan='6'>Nenhuma solicitação encontrada.</td></tr>";
                            }
                            
                            // Fechar a conexão após o uso
                            sqlsrv_free_stmt($result);
                            sqlsrv_close($conn);
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="legend">
                    <h3>Como interpretar a lista:</h3>
                    <div class="legend-items">
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-verde"></div>
                            <span>Em Desenvolvimento - Solicitação sendo desenvolvida</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-azul"></div>
                            <span>Pendente / Aguardando Início - Aguardando desenvolvimento ou informações</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-laranja"></div>
                            <span>Em Testes - Desenvolvimento concluído, em fase de testes</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color color-embaquim-azul-escuro"></div>
                            <span>Concluída - Desenvolvimento finalizado e aprovado</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // --- Funcionalidade de Filtro (JavaScript) ---
        function filtrarTabela() {
            const inputCodigo = document.getElementById('filtro-codigo').value.toLowerCase();
            const inputSolicitante = document.getElementById('filtro-solicitante').value.toLowerCase();
            const inputDesenvolvedor = document.getElementById('filtro-desenvolvedor').value.toLowerCase();
            const selectEtapa = document.getElementById('filtro-etapa').value.toLowerCase();
            const inputDataInicio = document.getElementById('filtro-data-inclusao-inicio').value;
            const inputDataFim = document.getElementById('filtro-data-inclusao-fim').value;

            const table = document.getElementById('tabela-solicitacoes');
            const tbody = table.getElementsByTagName('tbody')[0];
            const rows = tbody.getElementsByTagName('tr');
            let count = 0;

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');

                // Pula a linha de "Nenhuma solicitação encontrada"
                if (cells.length < 6) continue;

                const codigo = cells[0].textContent.toLowerCase();
                const descricao = cells[1].textContent.toLowerCase(); // Busca também na descrição
                const solicitante = cells[2].textContent.toLowerCase();
                const desenvolvedor = cells[3].textContent.toLowerCase();
                const etapaBadge = cells[4].querySelector('.status-badge'); // Pega o span do status
                const etapa = etapaBadge ? etapaBadge.textContent.toLowerCase() : ''; // Obtém o texto do status
                const inclusaoText = cells[5].textContent; // Data de inclusão como texto

                // Verifica se a linha deve ser exibida com base nos filtros
                let matchesFilters = true;

                // Filtro por Código
                if (inputCodigo && !codigo.includes(inputCodigo)) {
                    matchesFilters = false;
                }

                // Filtro por Descrição (opcional, mas útil)
                if (matchesFilters && inputCodigo && !descricao.includes(inputCodigo)) {
                     // Se o código não estiver na descrição, desconsidera
                     // Pode ser que você queira que o filtro de código *apenas* no campo código
                     // Se for o caso, remova esta condição.
                }
                
                // Filtro por Solicitante
                if (matchesFilters && inputSolicitante && !solicitante.includes(inputSolicitante)) {
                    matchesFilters = false;
                }

                // Filtro por Desenvolvedor
                if (matchesFilters && inputDesenvolvedor && !desenvolvedor.includes(inputDesenvolvedor)) {
                    matchesFilters = false;
                }

                // Filtro por Etapa
                if (matchesFilters && selectEtapa !== 'todas' && !etapa.includes(selectEtapa.toLowerCase())) {
                    matchesFilters = false;
                }

                // Filtro por Data de Inclusão
                if (matchesFilters && (inputDataInicio || inputDataFim)) {
                    // Formato da data na tabela é DD/MM/YYYY
                    const partesData = inclusaoText.split('/');
                    if (partesData.length === 3 && inclusaoText !== 'N/A') {
                        const dataInclusao = new Date(partesData[2], partesData[1] - 1, partesData[0]);
                        const startDate = inputDataInicio ? new Date(inputDataInicio) : null;
                        const endDate = inputDataFim ? new Date(inputDataFim) : null;

                        // Ajusta o horário para garantir a comparação correta do dia
                        if (startDate) startDate.setHours(0, 0, 0, 0);
                        if (endDate) endDate.setHours(23, 59, 59, 999);

                        if (startDate && endDate) {
                            if (!(dataInclusao >= startDate && dataInclusao <= endDate)) {
                                matchesFilters = false;
                            }
                        } else if (startDate && !endDate) {
                            if (dataInclusao < startDate) {
                                matchesFilters = false;
                            }
                        } else if (!startDate && endDate) {
                            if (dataInclusao > endDate) {
                                matchesFilters = false;
                            }
                        }
                    } else if (inclusaoText !== 'N/A') {
                        // Se a data na tabela for 'N/A' e houver filtro de data, não corresponde
                        matchesFilters = false;
                    }
                }

                // Exibe ou oculta a linha
                if (matchesFilters) {
                    row.style.display = '';
                    count++;
                } else {
                    row.style.display = 'none';
                }
            }

            // Atualiza a contagem total de registros visíveis
            document.getElementById('total-registros').textContent = count;
        }

        // Chamada inicial para garantir que os filtros aplicados na página sejam refletidos
        document.addEventListener('DOMContentLoaded', filtrarTabela);

        // Adicionar um pequeno ajuste no JavaScript para lidar melhor com as datas no filtro.
        // A lógica já está lá, mas vamos garantir que ela seja robusta.
        // Se você encontrar algum problema avec a filtragem de datas, pode ser necessário ajustar
        // a criação dos objetos Date ou o formato esperado.
    </script>
</body>
</html>