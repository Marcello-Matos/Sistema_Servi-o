<?php
require_once 'funcoes_osm.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $osm = new OSMFunctions();
    
    $dados = array(
        'tipo_servico' => $_POST['maintenanceType'],
        'cod_maquina' => $_POST['equipmentService'],
        'identificacao' => $_POST['identification'],
        'desc_problema' => $_POST['problemDescription'],
        'cod_usuario' => $_POST['userSelect'],
        'desc_equip_serv' => $_POST['equipmentService'],
        'opcao' => 0 // Ou lógica para definir isso
    );
    
    // Se for edição
    if (!empty($_POST['codOSM'])) {
        $sucesso = $osm->atualizarOSM($_POST['codOSM'], $dados);
    } else {
        // Se for nova OSM
        $sucesso = $osm->salvarOSM($dados);
    }
    
    if ($sucesso) {
        header('Location: index.php?sucesso=1');
    } else {
        header('Location: index.php?erro=1');
    }
    exit;
}
?>