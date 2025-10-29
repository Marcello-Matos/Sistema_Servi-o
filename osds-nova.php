<?php
// --- Configurações de Conexão com o Banco de Dados ---
$serverName = "192.168.0.8,1433";
$connectionOptions = [
    "Database" => "dbkalpa",
    "Uid" => "sa",
    "PWD" => "aplak2904&",
    "CharacterSet" => "UTF-8",
    "LoginTimeout" => 5,
    "ReturnDatesAsStrings" => true
];

// Tenta estabelecer a conexão
$conn = sqlsrv_connect($serverName, $connectionOptions);
if (!$conn) {
    die("Erro na conexão com o banco de dados: " . print_r(sqlsrv_errors(), true));
}

// Funções auxiliares
function fetchArray($stmt) {
    return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
}
function hasRows($stmt) {
    return sqlsrv_has_rows($stmt);
}

// --- Processamento Principal ---
$codOSDS = isset($_GET['id']) ? intval($_GET['id']) : 0;
$osdsData = [];
$etapasData = [];

// Busca OSDS
if ($codOSDS > 0) {
    $sql = "SELECT
                A.CodOSDS,
                A.Sistema,
                A.DescSolicitacao,
                A.CodUsuario,
                B.Usuario + ' - ' + B.Nome AS Solicitante,
                ISNULL(C.Usuario + ' - ' + C.Nome, ' - ') AS Desenvolvedor,
                ISNULL(A.CodUserAtend, 0) AS CodDesenv,
                CONVERT(VARCHAR, A.Dt_Incl, 120) AS Inclusao
            FROM tbl_OSDS A
            LEFT JOIN tbl_Usuarios B ON B.CodUsuario = A.CodUsuario
            LEFT JOIN tbl_Usuarios C ON C.CodUsuario = A.CodUserAtend
            WHERE A.CodOSDS = ?";
    $stmt = sqlsrv_query($conn, $sql, [$codOSDS]);
    if ($stmt && hasRows($stmt)) {
        $osdsData = fetchArray($stmt);
    }

    // Busca Etapas
    $sqlEtapas = "SELECT
                    A.CodItem AS Codigo,
                    B.Descricao AS Etapa,
                    CONVERT(VARCHAR, A.Dt_Incl, 120) AS Inclusao
                  FROM tbl_Item_OSDS A
                  JOIN tbl_Tipo_Item_OSDS B ON B.CodTipo = A.CodTipoItem_OSDS
                  WHERE A.CodOSDS = ?
                  ORDER BY A.Dt_Incl DESC";
    $stmtEtapas = sqlsrv_query($conn, $sqlEtapas, [$codOSDS]);
    if ($stmtEtapas) {
        while ($row = fetchArray($stmtEtapas)) {
            $etapasData[] = $row;
        }
    }
}

// Busca Solicitantes
$solicitantes = [];
$sqlSolicitantes = "SELECT B.CodUsuario AS ID, B.Usuario + ' - ' + B.Nome AS ITEM
                    FROM tbl_Solicitantes A
                    INNER JOIN tbl_Usuarios B ON B.CodUsuario = A.CodUsuario
                    WHERE A.Solic_OSDS = 1 AND B.Desligado = 0
                    ORDER BY B.Nome";
$stmtSolicitantes = sqlsrv_query($conn, $sqlSolicitantes);
if ($stmtSolicitantes) {
    while ($row = fetchArray($stmtSolicitantes)) {
        $solicitantes[$row['ID']] = $row['ITEM'];
    }
}

// Fecha conexão
if ($conn) {
    sqlsrv_close($conn);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro OSDS | Embaquim</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <style>
        /* Estilos mantidos iguais do seu código original */
        :root {
            --primary-blue: #2700CB;
            --dark-blue: #000171;
            --orange: #FF4713;
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #343a40;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --border-radius: 10px;
            --box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            color: #333;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .app-container {
            width: 100%;
            max-width: 800px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .app-header {
            background: linear-gradient(120deg, var(--dark-blue) 0%, var(--primary-blue) 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: var(--primary-blue);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .app-title {
            font-family: 'Quicksand', sans-serif;
            font-weight: 700;
            font-size: 28px;
        }

        .app-actions {
            display: flex;
            gap: 10px;
        }

        .btn-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .btn-icon:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }

        .app-content {
            padding: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 100px 1fr;
            gap: 25px;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .section-title {
            font-family: 'Quicksand', sans-serif;
            font-size: 18px;
            color: var(--orange);
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--medium-gray);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            font-size: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .form-input, .form-textarea, .form-select {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid var(--medium-gray);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            transition: var(--transition);
            background-color: white;
        }

        .form-input:focus, .form-textarea:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(39, 0, 203, 0.1);
        }

        .form-input[readonly] {
            background-color: var(--light-gray);
            color: #6c757d;
            cursor: not-allowed;
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }

        .etapas-container {
            background: var(--light-gray);
            border-radius: var(--border-radius);
            overflow: hidden;
            margin-top: 15px;
        }

        .etapas-table {
            width: 100%;
            border-collapse: collapse;
        }

        .etapas-table th {
            background: var(--primary-blue);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 500;
        }

        .etapas-table td {
            padding: 15px;
            border-bottom: 1px solid var(--medium-gray);
        }

        .etapas-table tr:last-child td {
            border-bottom: none;
        }

        .etapas-table tr:nth-child(even) {
            background-color: rgba(39, 0, 203, 0.03);
        }

        .no-data {
            text-align: center;
            color: #6c757d;
            padding: 30px;
            font-style: italic;
        }

        .etapa-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 15px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary-blue);
            color: white;
        }

        .btn-primary:hover {
            background: var(--dark-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(39, 0, 203, 0.2);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--medium-gray);
            color: var(--dark-gray);
        }

        .btn-outline:hover {
            border-color: var(--primary-blue);
            color: var(--primary-blue);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--medium-gray);
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            background: var(--success);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateX(100%);
            opacity: 0;
            transition: transform 0.3s ease, opacity 0.3s ease;
            z-index: 1000;
        }

        .notification.show {
            transform: translateX(0);
            opacity: 1;
        }

        .notification.error {
            background: var(--danger);
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(39, 0, 203, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(39, 0, 203, 0); }
            100% { box-shadow: 0 0 0 0 rgba(39, 0, 203, 0); }
        }

        .pulse {
            animation: pulse 1.5s infinite;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .app-content {
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-badge[data-status="Concluído"] {
            background-color: var(--success);
            color: white;
        }

        .status-badge[data-status="Em Andamento"] {
            background-color: var(--warning);
            color: var(--dark-gray);
        }

        .status-badge[data-status="Pendente"] {
            background-color: var(--danger);
            color: white;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <header class="app-header">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-project-diagram"></i> </div>
                <h1 class="app-title">Cadastro OSDS</h1>
            </div>
            <div class="app-actions">
                <button class="btn-icon" id="btnHelp" title="Ajuda">
                    <i class="fas fa-question"></i>
                </button>
                <button class="btn-icon" id="btnClose" title="Fechar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </header>

        <div class="app-content">
            <form id="osdsForm" method="post" action="salvar_osds.php">
                <input type="hidden" name="codOSDS" value="<?php echo $codOSDS; ?>">

                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-file-alt"></i>
                        Dados da Solicitação
                    </h2>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="cod-osds">
                                <i class="fas fa-hashtag"></i>
                                Código:
                            </label>
                            <input type="text" id="cod-osds" class="form-input" readonly
                                   value="<?php echo $codOSDS > 0 ? 'OSDS-' . htmlspecialchars($codOSDS) : 'NOVO'; ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="sistema">
                                <i class="fas fa-cube"></i>
                                Sistema:
                            </label>
                            <input type="text" id="sistema" name="sistema" class="form-input"
                                   placeholder="Nome do sistema" autocomplete="off" required
                                   value="<?php echo isset($osdsData['Sistema']) ? htmlspecialchars($osdsData['Sistema']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="solicitante">
                            <i class="fas fa-user"></i>
                            Solicitante:
                        </label>
                        <select id="solicitante" name="solicitante" class="form-select" required>
                            <option value="">Selecione um solicitante</option>
                            <?php foreach ($solicitantes as $id => $nome): ?>
                                <option value="<?php echo $id; ?>"
                                        <?php
                                        // Correção na lógica de seleção do solicitante
                                        $selected = '';
                                        if (isset($osdsData['CodUsuario']) && $osdsData['CodUsuario'] == $id) {
                                            $selected = 'selected';
                                        }
                                        echo $selected;
                                        ?>>
                                    <?php echo htmlspecialchars($nome); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="descricao">
                            <i class="fas fa-align-left"></i>
                            Descrição:
                        </label>
                        <textarea id="descricao" name="descricao" class="form-textarea"
                                  placeholder="Descreva detalhadamente a solicitação..." required><?php
                            echo isset($osdsData['DescSolicitacao']) ? htmlspecialchars($osdsData['DescSolicitacao']) : '';
                            ?></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-tasks"></i>
                        Etapas do Processo
                    </h2>

                    <div class="etapas-container">
                        <table class="etapas-table">
                            <thead>
                                <tr>
                                    <th>Cód.</th>
                                    <th>Etapa</th>
                                    <th>Inclusão</th>
                                </tr>
                            </thead>
                            <tbody id="etapa-tbody">
                                <?php if (count($etapasData) > 0): ?>
                                    <?php foreach ($etapasData as $etapa): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($etapa['Codigo']); ?></td>
                                            <td><?php echo htmlspecialchars($etapa['Etapa']); ?></td>
                                            <td><?php echo htmlspecialchars($etapa['Inclusao']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="no-data">Nenhuma etapa registrada</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($codOSDS > 0): ?>
                    <div class="etapa-actions">
                        <button type="button" class="btn btn-outline" id="btnAddEtapa">
                            <i class="fas fa-plus"></i>
                            Adicionar Etapa
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-outline" id="btnCancel">
                        <i class="fas fa-times"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnSave">
                        <i class="fas fa-save"></i>
                        <?php echo $codOSDS > 0 ? 'Atualizar OSDS' : 'Salvar OSDS'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="notification" id="notification">
        <i class="fas fa-check-circle"></i> <span id="notification-message"></span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const osdsForm = document.getElementById('osdsForm');
            const btnClose = document.getElementById('btnClose');
            const btnHelp = document.getElementById('btnHelp');
            const btnCancel = document.getElementById('btnCancel');
            const btnSave = document.getElementById('btnSave');
            const btnAddEtapa = document.getElementById('btnAddEtapa');
            const notification = document.getElementById('notification');
            const notificationMessage = document.getElementById('notification-message');
            const codOsdsInput = document.getElementById('cod-osds');

            function showNotification(message, type = 'success') {
                notificationMessage.textContent = message;
                notification.className = 'notification';
                if (type === 'error') {
                    notification.classList.add('error');
                    notification.querySelector('i').className = 'fas fa-times-circle';
                } else {
                    notification.querySelector('i').className = 'fas fa-check-circle';
                }
                notification.classList.add('show');

                setTimeout(() => {
                    notification.classList.remove('show');
                }, 3000);
            }

            function toggleSaveButton(saving) {
                if (saving) {
                    btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
                    btnSave.disabled = true;
                } else {
                    btnSave.innerHTML = `<i class="fas fa-save"></i> <?php echo $codOSDS > 0 ? 'Atualizar OSDS' : 'Salvar OSDS'; ?>`;
                    btnSave.disabled = false;
                }
            }

            function markInvalidInput(inputElement) {
                inputElement.style.borderColor = 'var(--danger)';
            }

            function clearInvalidInput(inputElement) {
                inputElement.style.borderColor = '';
            }

            btnClose.addEventListener('click', () => {
                if (document.referrer && document.referrer !== window.location.href) {
                    window.history.back();
                } else {
                    window.location.href = 'solicitante.php';
                }
            });

            btnHelp.addEventListener('click', () => {
                showNotification('Para mais detalhes sobre como usar esta tela, consulte o manual do sistema.', 'success');
            });

            btnCancel.addEventListener('click', () => {
                window.location.href = 'solicitante.php';
            });

            if (btnAddEtapa) {
                btnAddEtapa.addEventListener('click', function() {
                    window.location.href = `adicionar_etapa.php?osds=${codOsdsInput.value.replace('OSDS-', '')}`;
                });
            }

            osdsForm.addEventListener('submit', function(e) {
                e.preventDefault();

                const sistema = document.getElementById('sistema');
                const solicitante = document.getElementById('solicitante');
                const descricao = document.getElementById('descricao');

                let isValid = true;

                [sistema, solicitante, descricao].forEach(field => clearInvalidInput(field));

                if (!sistema.value.trim()) {
                    markInvalidInput(sistema);
                    showNotification('O campo "Sistema" é obrigatório.', 'error');
                    isValid = false;
                }

                if (!solicitante.value) {
                    markInvalidInput(solicitante);
                    showNotification('Por favor, selecione um "Solicitante".', 'error');
                    isValid = false;
                }

                if (!descricao.value.trim()) {
                    markInvalidInput(descricao);
                    showNotification('O campo "Descrição" é obrigatório.', 'error');
                    isValid = false;
                }

                if (!isValid) {
                    return;
                }

                toggleSaveButton(true);

                const formData = new FormData(osdsForm);

                fetch(osdsForm.action, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => {
                            throw new Error(`Erro HTTP ${response.status}: ${text}`);
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        setTimeout(() => {
                            window.location.href = 'solicitante.php';
                        }, 1500);
                    } else {
                        showNotification('Erro: ' + data.message, 'error');
                        toggleSaveButton(false);
                    }
                })
                .catch(error => {
                    console.error('Erro ao processar a solicitação:', error);
                    showNotification('Ocorreu um erro inesperado: ' + error.message, 'error');
                    toggleSaveButton(false);
                });
            });

            const formFields = [document.getElementById('sistema'), document.getElementById('solicitante'), document.getElementById('descricao')];
            formFields.forEach(field => {
                field.addEventListener('input', function() {
                    clearInvalidInput(this);
                });
                field.addEventListener('change', function() {
                    clearInvalidInput(this);
                });
            });
        });
    </script>
</body>
</html>