<?php
// Configuração de conexão
$serverName = "192.168.0.8,1433";
$connectionOptions = [
    "Database" => "dbkalpa", 
    "Uid" => "sa", 
    "PWD" => "aplak2904&",
    "CharacterSet" => "UTF-8", 
    "TrustServerCertificate" => true, 
    "Encrypt" => false
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if (!$conn) { 
    die(json_encode(["success" => false, "message" => "Erro na conexão: " . print_r(sqlsrv_errors(), true)]));
}

// Coletar dados do POST
$dados = [
    'DtInic' => $_POST['DtInic'] ?? date('Y-m-d H:i:s'),
    'TipoManutencao' => $_POST['TipoManutencao'] ?? 0,
    'TipoServico' => $_POST['TipoServico'] ?? 3,
    'CodMaquina' => $_POST['CodMaquina'] ?? NULL,
    'DescEquipServ' => $_POST['DescEquipServ'] ?? '',
    'CodEmpresa' => $_POST['CodEmpresa'] ?? 1,
    'CodCelula' => $_POST['CodCelula'] ?? NULL,
    'CodCCusto' => $_POST['CodCCusto'] ?? NULL,
    'Identificacao' => $_POST['Identificacao'] ?? '',
    'CodUsuario' => $_POST['CodUsuario'] ?? NULL,
    'CodUserAtend' => $_POST['CodUserAtend'] ?? NULL,
    'DescProblema' => $_POST['DescProblema'] ?? '',
    'DescAcoes' => $_POST['DescAcoes'] ?? NULL,
    'DescPecasTroc' => $_POST['DescPecasTroc'] ?? NULL,
    'Obs' => $_POST['Obs'] ?? NULL,
    'CodOrdemCompra' => $_POST['CodOrdemCompra'] ?? NULL
];

// Converter datas se fornecidas
if (!empty($_POST['DtServIni'])) {
    $dados['DtServIni'] = date('Y-m-d H:i:s', strtotime($_POST['DtServIni']));
}
if (!empty($_POST['DtServFim'])) {
    $dados['DtServFim'] = date('Y-m-d H:i:s', strtotime($_POST['DtServFim']));
}
if (!empty($_POST['DtServAceite'])) {
    $dados['DtServAceite'] = date('Y-m-d H:i:s', strtotime($_POST['DtServAceite']));
}

// Preparar SQL
$campos = implode(', ', array_keys($dados));
$placeholders = implode(', ', array_fill(0, count($dados), '?'));

$sql = "INSERT INTO dbo.tbl_OSM ($campos) VALUES ($placeholders)";

// Executar inserção
$stmt = sqlsrv_prepare($conn, $sql, array_values($dados));

if (sqlsrv_execute($stmt)) {
    echo json_encode([
        "success" => true, 
        "message" => "OSM salva com sucesso!",
        "id" => sqlsrv_get_field($stmt, 0) // Retorna o ID inserido se disponível
    ]);
} else {
    echo json_encode([
        "success" => false, 
        "message" => "Erro ao salvar: " . print_r(sqlsrv_errors(), true)
    ]);
}

sqlsrv_close($conn);
?>