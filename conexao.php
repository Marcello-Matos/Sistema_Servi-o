<?php
// conexao.php
//$host = 'localhost';
//$dbuser = 'root';
//$dbpass = 'root';
//$dbname = 'sistemaservico';

// Criar conexão MySQLi
//$mysqli = new mysqli($host, $dbuser, $dbpass, $dbname);

// Verificar erros
//if ($mysqli->connect_error) {
//    die("Erro de conexão: " . $mysqli->connect_error);
//}

// Definir charset para UTF-8
//$mysqli->set_charset("utf8");
//?>




<?php

// conexao.php - Conexão com SQL Server
$serverName = "192.168.0.8, 1433";
$connectionOptions = array(
    "Database" => "dbkalpa",
    "Uid" => "sa",
    "PWD" => "aplak2904&",
    "CharacterSet" => "UTF-8",
    "LoginTimeout" => 5,
    "ReturnDatesAsStrings" => true
);

// Fazer conexão com SQL Server
$conn = sqlsrv_connect($serverName, $connectionOptions);

if (!$conn) {
    echo "Não foi possível conectar.<br>";
    die(print_r(sqlsrv_errors(), true));
}

// O restante do seu código está OK
// ...


// Função para buscar resultados
function fetchArray($stmt) {
    return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
}

// Função para verificar se há linhas
function hasRows($stmt) {
    return sqlsrv_has_rows($stmt);
}

// Função para fechar conexão (opcional, pois PHP fecha automaticamente)
function closeConnection() {
    global $conn;
    if ($conn) {
        sqlsrv_close($conn);
    }
}

// Fechar conexão automaticamente no final do script
register_shutdown_function('closeConnection');
?>