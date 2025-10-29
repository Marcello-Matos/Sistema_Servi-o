<?php
// VERSÃO CORRIGIDA - USANDO A COLUNA CORRETA: CodUsuarioQualidade

// 1. MOSTRAR TODOS OS ERROS POSSÍVEIS
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// 2. CONFIGURAÇÕES DE CONEXÃO
$serverName = "192.168.0.8, 1433";
$connectionOptions = [
    "Database" => "dbkalpa", 
    "Uid" => "sa", 
    "PWD" => "aplak2904&", 
    "CharacterSet" => "UTF-8", 
    "LoginTimeout" => 5, 
    "ReturnDatesAsStrings" => true
];

// 3. FUNÇÃO DE ERRO DETALHADA
function send_error($message) {
    header("HTTP/1.1 500 Internal Server Error");
    $sql_errors = sqlsrv_errors();
    $error_details = $message . "\n\n";
    
    if ($sql_errors) {
        $error_details .= "DETALHES DO BANCO:\n";
        foreach ($sql_errors as $error) {
            $error_details .= "SQLSTATE: " . $error['SQLSTATE'] . "; Code: " . $error['code'] . "; Message: " . $error['message'] . "\n";
        }
    } else {
        $error_details .= "Sem detalhes adicionais do SQL Server.\n";
    }
    
    die($error_details);
}

// 4. CONEXÃO
$conn = sqlsrv_connect($serverName, $connectionOptions);
if (!$conn) {
    send_error("Falha CRÍTICA na conexão com o SQL Server.");
}

// 5. PEGAR AÇÃO E ID
$action = $_REQUEST['action'] ?? null;
$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : null;

if (!$action) { send_error("Ação não especificada."); }
if (!$id) { send_error("ID do chamado é obrigatório."); }

// 6. EXECUTAR AÇÃO
switch ($action) {
    case 'view':
        $sql = "SELECT A.CodOSDS, A.DescSolicitacao, B.Nome AS Solicitante, ISNULL(X.Descricao, 'Aguardando Início') AS Etapa 
                FROM tbl_OSDS A 
                LEFT JOIN tbl_Usuarios B ON A.CodUsuario = B.CodUsuario 
                OUTER APPLY (
                    SELECT TOP 1 T.Descricao 
                    FROM tbl_Item_OSDS I 
                    JOIN tbl_Tipo_Item_OSDS T ON I.CodTipoItem_OSDS = T.CodTipo 
                    WHERE I.CodOSDS = A.CodOSDS 
                    ORDER BY I.Dt_Incl DESC
                ) X 
                WHERE A.CodOSDS = ?";
        $stmt = sqlsrv_query($conn, $sql, [$id]);
        if (!$stmt) { send_error("Falha na consulta de visualização."); }
        
        $data = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if ($data) {
            echo "<p><strong>Cód:</strong> {$data['CodOSDS']}</p>";
            echo "<p><strong>Solicitante:</strong> " . htmlspecialchars($data['Solicitante'] ?? 'N/A') . "</p>";
            echo "<p><strong>Etapa Atual:</strong> " . htmlspecialchars($data['Etapa']) . "</p>";
            echo "<div class='mt-3'><strong>Descrição:</strong><p class='readonly-field p-2'>" . nl2br(htmlspecialchars($data['DescSolicitacao'])) . "</p></div>";
        } else { 
            echo "<div class='alert alert-warning'>Chamado #{$id} não encontrado.</div>"; 
        }
        break;

    case 'edit':
        $sql = "SELECT A.DescSolicitacao, ISNULL(X.Descricao, 'Aguardando Início') AS Etapa 
                FROM tbl_OSDS A 
                OUTER APPLY (
                    SELECT TOP 1 T.Descricao 
                    FROM tbl_Item_OSDS I 
                    JOIN tbl_Tipo_Item_OSDS T ON I.CodTipoItem_OSDS = T.CodTipo 
                    WHERE I.CodOSDS = A.CodOSDS 
                    ORDER BY I.Dt_Incl DESC
                ) X 
                WHERE A.CodOSDS = ?";
        $stmt = sqlsrv_query($conn, $sql, [$id]);
        if (!$stmt) { send_error("Falha na consulta de edição."); }

        $data = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if ($data) {
            // Nova lógica: buscar os status dinamicamente do banco de dados
            $sql_status = "SELECT Descricao FROM tbl_Tipo_Item_OSDS ORDER BY CodTipo";
            $stmt_status = sqlsrv_query($conn, $sql_status);
            if (!$stmt_status) { send_error("Falha ao buscar a lista de status."); }

            $options_html = "";
            while ($status = sqlsrv_fetch_array($stmt_status, SQLSRV_FETCH_ASSOC)) {
                $option = $status['Descricao'];
                $selected = (strcasecmp($data['Etapa'], $option) == 0) ? 'selected' : '';
                $options_html .= "<option value='" . htmlspecialchars($option) . "' {$selected}>" . htmlspecialchars($option) . "</option>";
            }

            echo "<form>
                    <input type='hidden' name='id' value='{$id}'>
                    <input type='hidden' name='action' value='update'>
                    <div class='mb-3'>
                        <label class='form-label'>Descrição</label>
                        <textarea class='form-control' rows='4' readonly>" . htmlspecialchars($data['DescSolicitacao']) . "</textarea>
                    </div>
                    <div class='mb-3'>
                        <label for='etapa' class='form-label'><strong>Alterar Etapa para:</strong></label>
                        <select class='form-select' id='etapa' name='etapa' required>{$options_html}</select>
                    </div>
                  </form>";
        } else { 
            echo "<div class='alert alert-warning'>Chamado #{$id} não encontrado.</div>"; 
        }
        break;

    case 'update':
        $nova_etapa = $_POST['etapa'] ?? null;
        if (!$nova_etapa) { send_error("Nenhuma etapa foi selecionada."); }
        
        $usuario_id = $_SESSION['usuario_id'] ?? 1;

        // Buscar o CodTipo correspondente
        $sql_tipo = "SELECT CodTipo FROM tbl_Tipo_Item_OSDS WHERE Descricao = ?";
        $stmt_tipo = sqlsrv_query($conn, $sql_tipo, [$nova_etapa]);
        if (!$stmt_tipo) { send_error("Falha ao buscar o código do tipo de item."); }
        
        $tipo = sqlsrv_fetch_array($stmt_tipo, SQLSRV_FETCH_ASSOC);
        if (!$tipo) { send_error("A etapa '{$nova_etapa}' não é uma etapa válida no banco de dados."); }
        $cod_tipo_item = $tipo['CodTipo'];

        // Corrigido: usar a coluna CodUsuarioQualidade
        $sql_insert = "INSERT INTO tbl_Item_OSDS (CodOSDS, CodTipoItem_OSDS, CodUsuarioQualidade, Dt_Incl) 
                       VALUES (?, ?, ?, GETDATE())";
        $params_insert = [$id, $cod_tipo_item, $usuario_id];
        $stmt_insert = sqlsrv_query($conn, $sql_insert, $params_insert);
        
        if (!$stmt_insert) {
            send_error("Falha ao inserir o novo status no banco de dados.");
        }
        
        echo "success";
        break;

    case 'delete':
        sqlsrv_begin_transaction($conn);
        $stmt1 = sqlsrv_query($conn, "DELETE FROM tbl_Item_OSDS WHERE CodOSDS = ?", [$id]);
        $stmt2 = sqlsrv_query($conn, "DELETE FROM tbl_OSDS WHERE CodOSDS = ?", [$id]);
        if ($stmt1 && $stmt2) {
            sqlsrv_commit($conn);
            echo "success";
        } else {
            sqlsrv_rollback($conn);
            send_error("Falha ao excluir o chamado.");
        }
        break;

    default:
        send_error("Ação '{$action}' é inválida.");
}

sqlsrv_close($conn);
exit;
?>