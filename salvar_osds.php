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
    die(json_encode(['success' => false, 'message' => 'Erro na conexão com o banco de dados: ' . print_r(sqlsrv_errors(), true)]));
}

// Função para retornar resposta JSON
function sendResponse($success, $message, $codOSDS = 0) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'codOSDS' => $codOSDS
    ]);
    exit;
}

// Verifica se os dados foram enviados via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método de requisição inválido.');
}

// Obtém os dados do formulário
$codOSDS = isset($_POST['codOSDS']) ? intval($_POST['codOSDS']) : 0;
$sistema = isset($_POST['sistema']) ? trim($_POST['sistema']) : '';
$solicitante = isset($_POST['solicitante']) ? intval($_POST['solicitante']) : 0;
$descricao = isset($_POST['descricao']) ? trim($_POST['descricao']) : '';

// Validações básicas
if (empty($sistema)) {
    sendResponse(false, 'O campo Sistema é obrigatório.');
}

if ($solicitante <= 0) {
    sendResponse(false, 'Selecione um solicitante válido.');
}

if (empty($descricao)) {
    sendResponse(false, 'O campo Descrição é obrigatório.');
}

try {
    // Primeiro, precisamos descobrir qual valor usar para CodEmpresa
    // Vamos buscar o CodEmpresa padrão da empresa do usuário ou um valor fixo
    $codEmpresa = 1; // Valor padrão inicial
    
    // Tenta buscar o CodEmpresa do usuário solicitante
    $sqlEmpresa = "SELECT TOP 1 CodEmpresa FROM tbl_Usuarios WHERE CodUsuario = ?";
    $stmtEmpresa = sqlsrv_query($conn, $sqlEmpresa, [$solicitante]);
    
    if ($stmtEmpresa && $rowEmpresa = sqlsrv_fetch_array($stmtEmpresa, SQLSRV_FETCH_ASSOC)) {
        $codEmpresa = $rowEmpresa['CodEmpresa'];
    }
    // Se não encontrar, mantém o valor padrão 1

    if ($codOSDS > 0) {
        // Atualização de OSDS existente
        $sql = "UPDATE tbl_OSDS 
                SET Sistema = ?, DescSolicitacao = ?, CodUsuario = ?, CodEmpresa = ?
                WHERE CodOSDS = ?";
        $params = [$sistema, $descricao, $solicitante, $codEmpresa, $codOSDS];
        $stmt = sqlsrv_query($conn, $sql, $params);
        
        if ($stmt) {
            sendResponse(true, 'OSDS atualizada com sucesso!', $codOSDS);
        } else {
            sendResponse(false, 'Erro ao atualizar OSDS: ' . print_r(sqlsrv_errors(), true));
        }
    } else {
        // Inserção de nova OSDS - incluindo CodEmpresa obrigatório
        $sql = "INSERT INTO tbl_OSDS (Sistema, DescSolicitacao, CodUsuario, CodEmpresa, Dt_Incl) 
                VALUES (?, ?, ?, ?, GETDATE())";
        $params = [$sistema, $descricao, $solicitante, $codEmpresa];
        $stmt = sqlsrv_query($conn, $sql, $params);
        
        if ($stmt) {
            // Obtém o ID da OSDS recém-inserida
            $sqlLastID = "SELECT SCOPE_IDENTITY() AS NewID";
            $stmtLastID = sqlsrv_query($conn, $sqlLastID);
            if ($stmtLastID && $row = sqlsrv_fetch_array($stmtLastID, SQLSRV_FETCH_ASSOC)) {
                $newCodOSDS = $row['NewID'];
                sendResponse(true, 'OSDS criada com sucesso!', $newCodOSDS);
            } else {
                sendResponse(true, 'OSDS criada com sucesso! (ID não recuperado)');
            }
        } else {
            sendResponse(false, 'Erro ao criar OSDS: ' . print_r(sqlsrv_errors(), true));
        }
    }
} catch (Exception $e) {
    sendResponse(false, 'Erro: ' . $e->getMessage());
}

// Fecha a conexão
sqlsrv_close($conn);
?>