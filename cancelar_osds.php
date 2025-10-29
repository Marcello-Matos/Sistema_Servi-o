<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codOSDS = $_POST['codOSDS'];
    $motivo = $_POST['motivo'];
    
    // Verificar se o usuário tem permissão
    if ($_SESSION['nTipoUsuarioOSDS'] != 1) {
        echo json_encode(['success' => false, 'message' => 'Sem permissão para cancelar']);
        exit;
    }
    
    // Verificar se a OSDS pode ser cancelada
    $sql = "SELECT TOP 1 A.CodTipoItem_OSDS 
            FROM tbl_Item_OSDS A 
            WHERE A.CodOSDS = $codOSDS 
            ORDER BY A.Dt_Incl DESC";
    
    $result = executaConsulta($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $codTipoItem = $row['CodTipoItem_OSDS'];
        
        if ($codTipoItem > 6) {
            echo json_encode(['success' => false, 'message' => 'OSDS já está finalizada/indeferida/cancelada']);
            exit;
        }
    }
    
    // Executar cancelamento
    $desc = "A OSDS foi Cancelada pelo Solicitante.\nDesenvolvedor, por favor não de continuidade a esse atendimento.";
    
    $sql = "INSERT INTO tbl_Item_OSDS (CodOSDS, CodTipoItem_OSDS, MotivoRecusa, Dt_Rec) 
            VALUES ($codOSDS, 9, '$motivo', GETDATE()); 
            
            INSERT INTO tbl_Comentario_Item_OSDS (Comentario, CodItemOSDS, CodUsuario) 
            VALUES ('$desc', SCOPE_IDENTITY(), NULL)";
    
    if (executaConsulta($sql)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro no banco de dados']);
    }
}
?>