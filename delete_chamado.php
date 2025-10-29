<?php
session_start();

// --- Verifica se usuário está logado ---
if (!isset($_SESSION['usuario_id'])) {
    die("Acesso não autorizado!");
}

// --- Configurações de Conexão ---
$serverName = "192.168.0.8, 1433";
$connectionOptions = [
    "Database" => "dbkalpa",
    "Uid" => "sa",
    "PWD" => "aplak2904&",
    "CharacterSet" => "UTF-8",
    "LoginTimeout" => 5,
    "ReturnDatesAsStrings" => true
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) {
    die("Falha na conexão: " . print_r(sqlsrv_errors(), true));
}

// --- Pega o ID para excluir ---
$id = $_POST['id'] ?? '';
if (empty($id)) {
    die("ID não informado!");
}

// --- INÍCIO DA TRANSAÇÃO ---
sqlsrv_begin_transaction($conn);

try {
    // 1. Primeiro exclui os itens da OSDS (devido à chave estrangeira)
    $sql_delete_itens = "DELETE FROM tbl_Item_OSDS WHERE CodOSDS = ?";
    $params_delete_itens = array($id);
    $result_itens = sqlsrv_query($conn, $sql_delete_itens, $params_delete_itens);
    
    if ($result_itens === false) {
        throw new Exception("Erro ao excluir itens: " . print_r(sqlsrv_errors(), true));
    }
    
    // 2. Depois exclui a OSDS principal
    $sql_delete_osds = "DELETE FROM tbl_OSDS WHERE CodOSDS = ?";
    $params_delete_osds = array($id);
    $result_osds = sqlsrv_query($conn, $sql_delete_osds, $params_delete_osds);
    
    if ($result_osds === false) {
        throw new Exception("Erro ao excluir OSDS: " . print_r(sqlsrv_errors(), true));
    }
    
    // --- COMMITA SE TUDO OK ---
    sqlsrv_commit($conn);
    echo "success";
    
} catch (Exception $e) {
    sqlsrv_rollback($conn);
    echo "Erro: " . $e->getMessage();
}

sqlsrv_close($conn);
?>