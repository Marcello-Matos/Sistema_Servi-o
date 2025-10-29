<?php
require_once 'funcoes_osm.php';

$osm = new OSMFunctions();
$filtro = $_GET['filtro'] ?? '';
$resultados = $osm->buscarOSM($filtro);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Lista de OSM</title>
</head>
<body>
    <h1>Ordens de Serviço de Manutenção</h1>
    
    <form method="GET">
        <input type="text" name="filtro" value="<?php echo htmlspecialchars($filtro); ?>" placeholder="Filtrar...">
        <button type="submit">Buscar</button>
    </form>
    
    <table border="1">
        <tr>
            <th>Código</th>
            <th>Data</th>
            <th>Área</th>
            <th>Descrição</th>
            <th>Andamento</th>
            <th>Ações</th>
        </tr>
        <?php foreach ($resultados as $osm): ?>
        <tr>
            <td><?php echo $osm['codigo']; ?></td>
            <td><?php echo $osm['created_at']; ?></td>
            <td><?php echo $osm['area_atendimento']; ?></td>
            <td><?php echo $osm['descricao']; ?></td>
            <td><?php echo $osm['andamento']; ?></td>
            <td>
                <a href="index.php?codOSM=<?php echo $osm['codigo']; ?>">Editar</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>