<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("conexao.php");

// COLOQUE SEU USUÁRIO REAL AQUI
$login_test = "seu_usuario"; 

echo "🔍 Testando usuário: $login_test<br><br>";

$sql = "SELECT CodUsuario, Usuario, Nome, senha, Email 
        FROM Usuario 
        WHERE Usuario = ? OR Email = ?";
$params = array($login_test, $login_test);
$stmt = executeQuery($sql, $params);

if ($stmt && hasRows($stmt)) {
    $usuario = fetchArray($stmt);
    echo "✅ USUÁRIO ENCONTRADO:<br>";
    echo "Código: " . $usuario['CodUsuario'] . "<br>";
    echo "Usuário: " . $usuario['Usuario'] . "<br>";
    echo "Nome: " . $usuario['Nome'] . "<br>";
    echo "Email: " . $usuario['Email'] . "<br>";
    echo "Senha (como está no BD): " . $usuario['senha'] . "<br>";
    
    // Verifica o tipo de senha
    if (password_verify('teste', $usuario['senha'])) {
        echo "🔐 SENHA ESTÁ HASHADA<br>";
    } else {
        echo "🔓 SENHA PROVAVELMENTE EM TEXTO PURO<br>";
    }
} else {
    echo "❌ USUÁRIO NÃO ENCONTRADO!";
}
?>