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

// --- Obtenção das Contagens Totais ---
$total_registros = 0;
$total_pendentes = 0;
$total_andamento = 0;
$total_concluidos = 0;

// A query original, que está correta.
$sSQL_total_counts = "
    SELECT
        SUM(CASE WHEN ISNULL(X.Descricao, 'Aguardando Início') IN ('Aguardando Início', 'Pendente') THEN 1 ELSE 0 END) as TotalPendente,
        SUM(CASE WHEN X.Descricao IN ('Em Análise', 'Em Desenvolvimento', 'Em Progresso') THEN 1 ELSE 0 END) as TotalAndamento,
        SUM(CASE WHEN X.Descricao IN ('Finalizada', 'Concluída', 'Liberado para Teste') THEN 1 ELSE 0 END) as TotalConcluido,
        COUNT(A.CodOSDS) as TotalGeral
    FROM tbl_OSDS A
    OUTER APPLY (
        SELECT TOP 1 BB.Descricao FROM tbl_Item_OSDS AA JOIN tbl_Tipo_Item_OSDS BB ON BB.CodTipo = AA.CodTipoItem_OSDS
        WHERE AA.CodOSDS = A.CodOSDS ORDER BY AA.Dt_Incl DESC
    ) X
";
$result_counts = sqlsrv_query($conn, $sSQL_total_counts);
// Adicionada verificação de falha para evitar o erro fatal.
if ($result_counts === false) {
    die("ERRO FATAL na consulta de totais. A página não pode ser carregada. Detalhes: " . print_r(sqlsrv_errors(), true));
}
$row_counts = sqlsrv_fetch_array($result_counts, SQLSRV_FETCH_ASSOC);
$total_pendentes = $row_counts['TotalPendente'] ?? 0;
$total_andamento = $row_counts['TotalAndamento'] ?? 0;
$total_concluidos = $row_counts['TotalConcluido'] ?? 0;
$total_registros = $row_counts['TotalGeral'] ?? 0;
sqlsrv_free_stmt($result_counts);


// --- Consulta para Obter as Etapas do Filtro ---
$sSQL_etapas = "SELECT DISTINCT BB.Descricao AS Etapa FROM tbl_Item_OSDS AA JOIN tbl_Tipo_Item_OSDS BB ON BB.CodTipo = AA.CodTipoItem_OSDS ORDER BY BB.Descricao";
$result_etapas = sqlsrv_query($conn, $sSQL_etapas);
$etapas_dropdown = [];
if ($result_etapas) {
    while ($row_etapa = sqlsrv_fetch_array($result_etapas, SQLSRV_FETCH_ASSOC)) {
        $etapas_dropdown[] = $row_etapa['Etapa'];
    }
    sqlsrv_free_stmt($result_etapas);
}

// --- Lógica de Busca e Exibição ---
$chamados = [];
$filters_applied = false;
$show_no_results = false;
$params = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filtrar'])) {
    $search_term = trim($_POST['search_term'] ?? '');
    $status_filter = trim($_POST['status_filter'] ?? '');
    $date_filter = trim($_POST['date_filter'] ?? '');

    if (!empty($search_term) || !empty($status_filter) || !empty($date_filter)) {
        $filters_applied = true;
        $sSQL_main_base = "
            SELECT
                A.CodOSDS AS [Cód], A.Sistema + ' - ' + A.DescSolicitacao as [Descrição],
                ISNULL(B.Nome, 'N/A') AS [Solicitante],
                ISNULL(C.Nome, 'N/A') AS [Desenvolvedor],
                ISNULL(X.Descricao, 'Aguardando Início') AS Etapa,
                A.Dt_Incl AS [Inclusão]
            FROM tbl_OSDS A
            LEFT JOIN tbl_Usuarios B ON B.CodUsuario = A.CodUsuario
            LEFT JOIN tbl_Usuarios C ON C.CodUsuario = A.CodUserAtend
            OUTER APPLY (
                SELECT TOP 1 BB.Descricao FROM tbl_Item_OSDS AA JOIN tbl_Tipo_Item_OSDS BB ON BB.CodTipo = AA.CodTipoItem_OSDS
                WHERE AA.CodOSDS = A.CodOSDS ORDER BY AA.Dt_Incl DESC
            ) X
        ";
        $where_clauses = [];
        if (!empty($search_term)) {
            $where_clauses[] = "(A.CodOSDS LIKE ? OR A.DescSolicitacao LIKE ?)";
            $params[] = '%' . $search_term . '%';
            $params[] = '%' . $search_term . '%';
        }
        if (!empty($status_filter)) {
            $where_clauses[] = "X.Descricao = ?";
            $params[] = $status_filter;
        }
        if (!empty($date_filter)) {
            $where_clauses[] = "CONVERT(date, A.Dt_Incl) = ?";
            $params[] = $date_filter;
        }
        
        $sSQL_main = $sSQL_main_base;
        if(!empty($where_clauses)){
            $sSQL_main .= " WHERE " . implode(' AND ', $where_clauses);
        }
        $sSQL_main .= " ORDER BY A.CodOSDS DESC";

        $result_display = sqlsrv_query($conn, $sSQL_main, $params);
        if ($result_display === false) { die("Erro na consulta de busca: " . print_r(sqlsrv_errors(), true)); }
        
        while ($row = sqlsrv_fetch_array($result_display, SQLSRV_FETCH_ASSOC)) { $chamados[] = $row; }
        sqlsrv_free_stmt($result_display);
        if (count($chamados) === 0) { $show_no_results = true; }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestão de Chamados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="imagem/favicon.png">
    <style>
        :root{--primary-color:#2c3e50;--secondary-color:#3498db;--success-color:#2ecc71;--warning-color:#f39c12;--danger-color:#e74c3c;--light-bg:#f8f9fa;--sidebar-width:250px;--navbar-height:60px}body{margin:0;background-color:var(--light-bg  );min-height:100vh;display:flex}.sidebar{width:var(--sidebar-width);background-color:#000;color:#fff;position:fixed;height:100vh;top:0;left:0;box-shadow:2px 0 5px rgba(0,0,0,.1);overflow-y:auto;transition:margin-left .3s ease;z-index:1000}.sidebar.active{margin-left:0}.sidebar-header{padding:15px 20px;background-color:#000;text-align:center}.sidebar-menu{padding:0;list-style:none}.sidebar-menu li{margin:0}.sidebar-menu a{padding:12px 20px;display:block;color:#b8c7ce;text-decoration:none;transition:all .3s;border-left:3px solid transparent}.sidebar-menu a:hover{color:#fff;background-color:#000;border-left-color:var(--secondary-color)}.sidebar-menu i{margin-right:10px;width:20px;text-align:center}.main-content{margin-left:var(--sidebar-width);width:calc(100% - var(--sidebar-width));min-height:100vh;display:flex;flex-direction:column;transition:margin-left .3s ease}.main-content.active{margin-left:0;width:100%}.main-content>.container{flex:1}.navbar-custom{background-color:#000;color:#fff;height:var(--navbar-height);position:sticky;top:0;z-index:999}.navbar-brand{font-weight:700}.navbar-custom .dropdown-menu{background-color:#000;border:none}.navbar-custom .dropdown-item{color:#ccc}.navbar-custom .dropdown-item:hover{background-color:#000;color:#fff}.toggle-sidebar{display:none}@media (max-width:768px){.sidebar{margin-left:-var(--sidebar-width)}.sidebar.active{margin-left:0}.main-content{margin-left:0;width:100%}.main-content.active{margin-left:var(--sidebar-width);width:calc(100% - var(--sidebar-width))}.toggle-sidebar{display:block!important}}.stats-box{text-align:center;padding:15px;border-radius:8px;color:#fff;margin-bottom:20px;transition:transform .2s ease-in-out}.stats-box:hover{transform:translateY(-5px)}.stats-pendente{background-color:var(--warning-color)}.stats-andamento{background-color:var(--secondary-color)}.stats-concluida{background-color:var(--success-color)}.stats-total{background-color:var(--primary-color)}.stats-box h3{font-size:2rem;margin-bottom:.5rem;font-weight:700}.stats-box p{font-size:1rem;margin-bottom:0;text-transform:uppercase;letter-spacing:.5px}.filters{background-color:#fff;border-radius:10px;padding:20px;box-shadow:0 4px 6px rgba(0,0,0,.05)}.filters label{font-weight:500;margin-bottom:.5rem}.search-icon{position:absolute;right:15px;top:50%;transform:translateY(-50%);color:#6c757d}.card-header{border-bottom:none;background-color:#fff!important;padding:15px 20px;border-top-left-radius:10px;border-top-right-radius:10px}.card-body{padding:20px}.table{margin-bottom:0}.table thead th{background-color:#e9ecef;border-color:#dee2e6;font-weight:600;vertical-align:middle}.table tbody td{vertical-align:middle;font-size:.9rem}.table td:nth-child(2){white-space:normal!important;max-width:350px;word-wrap:break-word}.table-hover tbody tr:hover{background-color:rgba(52,152,219,.1)}.status-badge{display:inline-block;white-space:nowrap;padding:5px 10px;border-radius:20px;font-size:.8rem;font-weight:500}.status-pendente{background-color:#fff3cd;color:#856404}.status-andamento{background-color:#d1ecf1;color:#0c5460}.status-concluida{background-color:#d4edda;color:#155724}.action-btn{padding:4px 8px;margin:0 2px;border-radius:4px;font-size:.8rem;line-height:1;transition:background-color .2s}.action-buttons{white-space:nowrap;text-align:center}.modal-content{border-radius:10px;border:none}.modal-header{background-color:#000;color:#fff;border-top-left-radius:10px;border-top-right-radius:10px;border-bottom:none}.modal-title{font-weight:600}.modal-body{padding:25px}.modal-footer{border-top:none;padding:15px 25px}.readonly-field{background-color:#f8f9fa;cursor:not-allowed;border:1px solid #ced4da;border-radius:.375rem;padding:.375rem .75rem}.search-hint,.no-results{text-align:center;padding:30px;color:#6c757d}.search-hint i,.no-results i{margin-bottom:15px}footer{margin-top:auto!important;padding:1rem 0}
    </style>
</head>
<body>
    <!-- SEU HTML ORIGINAL - INTACTO -->
    <div class="sidebar">
        <div class="sidebar-header"><h5>Menu</h5></div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="relatorios.php"><i class="fas fa-chart-line"></i> Relatórios</a></li>
            <li><a href="index.php"><i class="fas fa-tools"></i> Gestão Chamados</a></li>
            <li><a href="login.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
        </ul>
    </div>
    <div class="main-content">
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
            <div class="container-fluid">
                <button class="navbar-toggler toggle-sidebar d-md-none" type="button"><span class="navbar-toggler-icon"></span></button>
                <a class="navbar-brand" href="#"><i class="fas fa-tools me-2"></i> Sistema de Gestão de Chamados</a>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?= htmlspecialchars($usuario_logado_imagem); ?>" alt="Avatar" class="rounded-circle me-2" width="30" height="30">
                            <?= htmlspecialchars($usuario_logado_nome); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="logout.php">Sair</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
        <div class="container mt-4">
            <div class="row mb-4">
                <div class="col-md-3"><div class="stats-box stats-total"><h3><?= htmlspecialchars($total_registros); ?></h3><p>Total de Chamados</p></div></div>
                <div class="col-md-3"><div class="stats-box stats-pendente"><h3><?= htmlspecialchars($total_pendentes); ?></h3><p>Pendentes</p></div></div>
                <div class="col-md-3"><div class="stats-box stats-andamento"><h3><?= htmlspecialchars($total_andamento); ?></h3><p>Em Andamento</p></div></div>
                <div class="col-md-3"><div class="stats-box stats-concluida"><h3><?= htmlspecialchars($total_concluidos); ?></h3><p>Concluídos</p></div></div>
            </div>
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="filters">
                        <form method="POST" action="" id="filterForm">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label for="search_term" class="form-label">Pesquisar</label>
                                    <div class="position-relative">
                                        <input type="text" class="form-control" id="search_term" name="search_term" placeholder="Digite para buscar..." value="<?= isset($_POST['search_term']) ? htmlspecialchars($_POST['search_term']) : ''; ?>">
                                        <span class="search-icon"><i class="fas fa-search"></i></span>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="status_filter" class="form-label">Filtrar por Etapa</label>
                                    <select class="form-select" id="status_filter" name="status_filter">
                                        <option value="">Todas as Etapas</option>
                                        <?php
                                        if (!empty($etapas_dropdown)) {
                                            foreach ($etapas_dropdown as $etapa_nome) {
                                                $selected = (isset($_POST['status_filter']) && $_POST['status_filter'] === $etapa_nome) ? 'selected' : '';
                                                echo "<option value='" . htmlspecialchars($etapa_nome) . "' $selected>" . htmlspecialchars($etapa_nome) . "</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="date_filter" class="form-label">Data de Inclusão</label>
                                    <input type="date" class="form-control" id="date_filter" name="date_filter" value="<?= isset($_POST['date_filter']) ? htmlspecialchars($_POST['date_filter']) : ''; ?>">
                                </div>
                                <div class="col-md-2 text-end">
                                    <button type="submit" name="filtrar" class="btn btn-primary w-100">Filtrar</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Lista de Solicitações</h5>
                            <div>
                                <span class="badge bg-secondary me-2" id="resultsCount"><?= htmlspecialchars(count($chamados)); ?> resultados</span>
                                <form method="POST" action="" style="display:inline;">
                                    <button type="submit" name="exportar_excel" class="btn btn-success btn-sm"><i class="fas fa-file-csv me-1"></i> Exportar CSV</button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (!$filters_applied && empty($chamados)): ?>
                                <div class="search-hint"><i class="fas fa-keyboard fa-3x mb-3"></i><h4>Digite para buscar chamados</h4><p>Use palavras-chave como código, descrição, solicitante ou status</p></div>
                            <?php elseif ($show_no_results): ?>
                                <div class="no-results" style="display: block;"><i class="fas fa-search fa-3x mb-3"></i><h4>Nenhum resultado encontrado</h4><p>Tente usar outros termos de busca ou remover filtros.</p></div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr><th>Cód</th><th>Descrição</th><th>Solicitante</th><th>Desenvolvedor</th><th>Etapa</th><th>Inclusão</th><th class="text-center">Ações</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($chamados as $row): ?>
                                                <?php
                                                $data_inclusao_display = 'N/A';
                                                if (!empty($row['Inclusão'])) {
                                                    $date_obj = DateTime::createFromFormat('Y-m-d H:i:s.u', $row['Inclusão']) ?: DateTime::createFromFormat('Y-m-d H:i:s', $row['Inclusão']);
                                                    if ($date_obj) { $data_inclusao_display = $date_obj->format('d/m/Y'); } else { $data_inclusao_display = 'Data inválida'; }
                                                }
                                                $etapa_display = $row['Etapa'] ?? 'Aguardando Início';
                                                $status_class = 'status-pendente';
                                                if (in_array($etapa_display, ['Em Análise', 'Em Desenvolvimento', 'Em Progresso'])) { $status_class = 'status-andamento'; }
                                                elseif (in_array($etapa_display, ['Finalizada', 'Concluída', 'Liberado para Teste'])) { $status_class = 'status-concluida'; }
                                                ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($row['Cód'] ?? 'N/A'); ?></td>
                                                    <td><?= htmlspecialchars($row['Descrição'] ?? 'N/A'); ?></td>
                                                    <td><?= htmlspecialchars($row['Solicitante'] ?? 'N/A'); ?></td>
                                                    <td><?= htmlspecialchars($row['Desenvolvedor'] ?? 'N/A'); ?></td>
                                                    <td><span class="status-badge <?= $status_class; ?>"><?= htmlspecialchars($etapa_display); ?></span></td>
                                                    <td><?= htmlspecialchars($data_inclusao_display); ?></td>
                                                    <td class="text-center action-buttons">
                                                        <a href="#" class="btn btn-sm btn-info text-white action-btn" title="Visualizar" data-bs-toggle="modal" data-bs-target="#viewModal" data-id="<?= htmlspecialchars($row['Cód']); ?>"><i class="fas fa-eye"></i></a>
                                                        <a href="#" class="btn btn-sm btn-warning text-white action-btn" title="Editar" data-bs-toggle="modal" data-bs-target="#editModal" data-id="<?= htmlspecialchars($row['Cód']); ?>"><i class="fas fa-edit"></i></a>
                                                        <a href="#" class="btn btn-sm btn-danger action-btn" title="Excluir" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="<?= htmlspecialchars($row['Cód']); ?>"><i class="fas fa-trash-alt"></i></a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <footer class="bg-dark text-white text-center"><div class="container"><p class="mb-0">&copy; 2024 Seu Sistema. Todos os direitos reservados.</p></div></footer>
    </div>

    <!-- SEUS MODAIS ORIGINAIS - INTACTOS -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="viewModalLabel">Visualizar Chamado</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div id="viewModalContent"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button></div></div></div></div>
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="editModalLabel">Editar Chamado</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div id="editModalContent"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="button" class="btn btn-primary" id="saveChangesBtn">Salvar Alterações</button></div></div></div></div>
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="deleteModalLabel">Confirmar Exclusão</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><p>Tem certeza que deseja excluir este chamado?</p><p><strong>ID:</strong> <span id="deleteId"></span></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="button" class="btn btn-danger" id="confirmDeleteBtn">Excluir</button></div></div></div></div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // JAVASCRIPT CORRIGIDO E À PROVA DE FALHAS
    $(document ).ready(function() {
        const spinner = '<div class="d-flex justify-content-center p-5"><div class="spinner-border" role="status"><span class="visually-hidden">Carregando...</span></div></div>';

        function ajaxError(modalBody, xhr) {
            console.error("ERRO AJAX:", xhr.status, xhr.responseText);
            let errorMsg = '<h4>FALHA NA OPERAÇÃO</h4>';
            if (xhr.responseText) {
                errorMsg += '<p>O servidor retornou um erro:</p><pre style="background-color: #f8d7da; padding: 10px; border-radius: 5px; white-space: pre-wrap; word-wrap: break-word;">' + xhr.responseText + '</pre>';
            } else {
                errorMsg += '<p>Não foi possível conectar ao servidor. Verifique a rede e o console (F12).</p>';
            }
            modalBody.html('<div class="alert alert-danger">' + errorMsg + '</div>');
        }

        // Unifica a lógica para abrir os modais de view e edit
        $('#viewModal, #editModal').on('show.bs.modal', function(event) {
            const action = $(this).attr('id') === 'viewModal' ? 'view' : 'edit';
            const modalContent = $(this).find('.modal-body > div');
            const id = $(event.relatedTarget).data('id');
            
            modalContent.html(spinner);
            
            $.ajax({
                url: 'get_chamado.php',
                type: 'GET',
                data: { id: id, action: action },
                success: function(response) { modalContent.html(response); },
                error: function(xhr) { ajaxError(modalContent, xhr); }
            });
        });

        // Lógica para salvar
        $('#saveChangesBtn').on('click', function() {
            const form = $('#editModalContent form');
            if (form.length === 0) { return; }

            const modalBody = $('#editModal .modal-body');
            modalBody.html(spinner);
            
            $.ajax({
                url: 'get_chamado.php',
                type: 'POST',
                data: form.serialize(),
                success: function(response) {
                    if (response.trim() === "success") {
                        modalBody.html('<div class="alert alert-success text-center"><h4>Sucesso!</h4>Chamado atualizado.</div>');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        ajaxError(modalBody, { responseText: response });
                    }
                },
                error: function(xhr) { ajaxError(modalBody, xhr); }
            });
        });

        // Lógica para deletar
        $('#deleteModal').on('show.bs.modal', function(event) {
            const id = $(event.relatedTarget).data('id');
            $(this).find('#deleteId').text(id);
        });

        $('#confirmDeleteBtn').on('click', function() {
            const id = $('#deleteModal #deleteId').text();
            const modalBody = $('#deleteModal .modal-body');
            modalBody.html(spinner);

            $.ajax({
                url: 'get_chamado.php',
                type: 'POST',
                data: { id: id, action: 'delete' },
                success: function(response) {
                    if (response.trim() === "success") {
                        modalBody.html('<div class="alert alert-success text-center"><h4>Sucesso!</h4>Chamado excluído.</div>');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        ajaxError(modalBody, { responseText: response });
                    }
                },
                error: function(xhr) { ajaxError(modalBody, xhr); }
            });
        });
    });
    </script>
</body>
</html>
