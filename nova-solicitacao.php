<?php
// #1. CONFIGURAÇÃO DE CONEXÃO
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
    die("Erro na conexão com o banco: " . print_r(sqlsrv_errors(), true)); 
}

// #2. FUNÇÃO DE AUXÍLIO
function fetchAll($stmt) {
    if (!$stmt) return [];
    $rows = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) { 
        $rows[] = $row; 
    }
    return $rows;
}

// #3. BUSCAS NO BANCO DE DADOS (CORRIGIDAS)
$sqlUsuarios = "SELECT CodUsuario, CONCAT(Usuario, ' - ', Nome) AS NomeCompleto FROM dbo.tbl_Usuarios WHERE Desligado = 0 ORDER BY Nome";
$stmtUsuarios = sqlsrv_query($conn, $sqlUsuarios);
$usuarios = fetchAll($stmtUsuarios);

$sqlMaquina = "SELECT CodMaquina, Descricao AS NomeMaquina FROM dbo.tbl_Maquina ORDER BY Descricao";
$stmtMaquina = sqlsrv_query($conn, $sqlMaquina);
$maquinas = fetchAll($stmtMaquina);

$sqlCelulas = "SELECT CodCelula, Descricao AS NomeCelula FROM dbo.tbl_Celulas ORDER BY Descricao";
$stmtCelulas = sqlsrv_query($conn, $sqlCelulas);
$celulas = fetchAll($stmtCelulas);

$sqlCentros = "SELECT CodCentroCusto AS CodCentro, Descricao AS NomeCentro FROM dbo.tbl_CentroCusto ORDER BY Descricao";
$stmtCentros = sqlsrv_query($conn, $sqlCentros);
$centros = fetchAll($stmtCentros);

$sqlSolicitantes = "SELECT s.CodUsuario, CONCAT(u.Usuario, ' - ', u.Nome) AS NomeCompleto FROM dbo.tbl_Solicitantes s INNER JOIN dbo.tbl_Usuarios u ON s.CodUsuario = u.CodUsuario WHERE u.Desligado = 0 ORDER BY u.Nome";
$stmtSolicitantes = sqlsrv_query($conn, $sqlSolicitantes);
$solicitantes = fetchAll($stmtSolicitantes);

sqlsrv_close($conn);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>MÓDULO Manutenção - OSM | Sistema Kalpa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css"> 
    <style>
       :root {
            --primary: #0f1b33;
            --secondary: #1a2d4d;
            --accent: #00c8ff;
            --accent-dark: #0099cc;
            --text: #e0e0e0;
            --text-light: #a0aec0;
            --success: #00d26a;
            --warning: #ff9f43;
            --danger: #ff6b6b;
            --card-bg: rgba(15, 27, 51, 0.7);
            --glow: 0 0 15px rgba(0, 200, 255, 0.5);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0a1525 0%, #152642 100%);
            color: var(--text);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 10% 20%, rgba(0, 200, 255, 0.1) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(0, 200, 255, 0.05) 0%, transparent 20%);
            z-index: -1;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 
                0 10px 30px rgba(0, 0, 0, 0.3),
                var(--glow);
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
            position: relative;
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--accent), var(--success), var(--warning));
        }

        .header-main {
            padding: 20px 30px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            font-size: 2.5rem;
            color: var(--accent);
            filter: drop-shadow(0 0 5px var(--accent));
        }

        .title-section h1 {
            font-size: 1.8rem;
            font-weight: 600;
            background: linear-gradient(90deg, var(--accent), var(--text-light));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 5px;
        }

        .title-section span {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .user-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-selector {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-selector label {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .user-selector select {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            padding: 8px 12px;
            color: var(--text);
            min-width: 250px;
            transition: all 0.3s;
        }

        .user-selector select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(0, 200, 255, 0.2);
        }

        .os-number {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            padding: 8px 15px;
            font-weight: 600;
            color: var(--accent);
        }

        .form-container {
            padding: 30px;
        }

        .form-section {
            margin-bottom: 30px;
            background: rgba(10, 20, 35, 0.5);
            border-radius: 15px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }

        .form-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--accent), var(--success));
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--accent);
        }

        .section-title i {
            font-size: 1.5rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 0.9rem;
            color: var(--text-light);
            font-weight: 500;
        }

        .form-group input, 
        .form-group select, 
        .form-group textarea {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            padding: 12px 15px;
            color: var(--text);
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .form-group input:focus, 
        .form-group select:focus, 
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(0, 200, 255, 0.2);
        }

        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        .radio-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 5px;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .radio-option input[type="radio"] {
            appearance: none;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            position: relative;
            cursor: pointer;
            transition: all 0.3s;
        }

        .radio-option input[type="radio"]:checked {
            border-color: var(--accent);
        }

        .radio-option input[type="radio"]:checked::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 8px;
            height: 8px;
            background: var(--accent);
            border-radius: 50%;
        }

        .progress-section {
            background: rgba(10, 20, 35, 0.7);
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
        }

        .progress-bar {
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent), var(--success));
            width: 0%;
            border-radius: 4px;
            transition: width 0.5s ease;
            position: relative;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 25px;
            justify-content: flex-end;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 200, 255, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #00b359);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #e68a00);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #ff5252);
            color: white;
        }

        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .status-active {
            background: var(--success);
            box-shadow: 0 0 5px var(--success);
        }

        .floating-elements {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            z-index: 100;
        }

        .floating-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            cursor: pointer;
            transition: all 0.3s;
        }

        .floating-btn:hover {
            transform: scale(1.1);
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .header-main {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .button-group {
                justify-content: center;
            }
            
            .btn {
                flex: 1;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-main">
            <div class="logo-section">
                <i class="fas fa-cogs logo-icon"></i>
                <div class="title-section">
                    <h1>MÓDULO Manutenção - OSM</h1>
                    <span>Sistema Kalpa | FQ 179 - Rev. 5</span>
                </div>
            </div>
            <div class="user-section">
                <div class="os-number"><i class="fas fa-hashtag"></i> OSM-<?= date('Y') ?>-001</div>
                <div class="user-selector">
                    <label for="selectUsuario"><i class="fas fa-user status-indicator status-active"></i> Usuário:</label>
                    <select id="selectUsuario">
                        <option value="">Selecione o usuário</option>
                        <?php foreach($usuarios as $usuario): ?>
                            <option value="<?= htmlspecialchars($usuario['CodUsuario']) ?>"><?= htmlspecialchars($usuario['NomeCompleto']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-container">
            <form id="formOSM" method="POST" action="salvar-novasolicitacao.php">
                <!-- CAMPOS HIDDEN PARA DADOS ADICIONAIS -->
                <input type="hidden" name="identificacao" id="identificacao" value="">
                <input type="hidden" name="CodEmpresa" value="1"> <!-- Valor padrão conforme tabela -->
                <input type="hidden" name="TipoServico" id="TipoServico" value="3"> <!-- Valor padrão conforme tabela -->
                
                <div class="form-section">
                    <div class="section-title"><i class="fas fa-user-hard-hat"></i><span>Solicitante</span></div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="DtInic"><i class="far fa-calendar-alt"></i> Data e hora cadastro:</label>
                            <input type="text" id="DtInic" name="DtInic" readonly>
                        </div>
                        <div class="form-group">
                            <label for="TipoManutencao"><i class="fas fa-tools"></i> Tipo Manutenção: *</label>
                            <div class="radio-group">
                                <div class="radio-option">
                                    <input type="radio" name="TipoManutencao" value="0" id="tipoCorretiva" required>
                                    <label for="tipoCorretiva">Corretiva</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="TipoManutencao" value="1" id="tipoPreventiva">
                                    <label for="tipoPreventiva">Preventiva</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="TipoManutencao" value="2" id="tipoSetUp">
                                    <label for="tipoSetUp">Set Up</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="TipoManutencao" value="3" id="tipoSeguranca">
                                    <label for="tipoSeguranca">Segurança</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="TipoManutencao" value="4" id="tipoMelhoria">
                                    <label for="tipoMelhoria">Melhoria</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> Área de atendimento: *</label>
                            <div class="radio-group">
                                <div class="radio-option"><input type="radio" name="area" value="Mecânica" id="areaMecanica" required><label for="areaMecanica">Mecânica</label></div>
                                <div class="radio-option"><input type="radio" name="area" value="Elétrica" id="areaEletrica"><label for="areaEletrica">Elétrica</label></div>
                                <div class="radio-option"><input type="radio" name="area" value="Predial" id="areaPredial"><label for="areaPredial">Predial</label></div>
                                <div class="radio-option"><input type="radio" name="area" value="Informática" id="areaInformatica"><label for="areaInformatica">Informática</label></div>
                                <div class="radio-option"><input type="radio" name="area" value="Serviço 3º" id="areaServico3"><label for="areaServico3">Serviço 3º</label></div>
                                <div class="radio-option"><input type="radio" name="area" value="Ferramentaria" id="areaFerramentaria"><label for="areaFerramentaria">Ferramentaria</label></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="selectMaquinaEquipamento"><i class="fas fa-industry"></i> Máquina/Equipamento/Serviço:</label>
                            <select id="selectMaquinaEquipamento" name="tipo_equipamento">
                                <option value="">Selecione</option>
                                <option value="Máquina">Máquina</option>
                                <option value="Equipamento">Equipamento</option>
                                <option value="Serviço">Serviço</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="DescEquipServ"><i class="fas fa-fingerprint"></i> Descrição Equipamento/Serviço: *</label>
                            <input type="text" name="DescEquipServ" id="DescEquipServ" placeholder="Descrição do equipamento ou serviço" required>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="CodMaquina"><i class="fas fa-cog"></i> Máquina:</label>
                            <select id="CodMaquina" name="CodMaquina">
                                <option value="">Selecione</option>
                                <?php foreach($maquinas as $maquina): ?>
                                    <option value="<?= htmlspecialchars($maquina['CodMaquina']) ?>"><?= htmlspecialchars($maquina['NomeMaquina']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="CodCelula"><i class="fas fa-th-large"></i> Célula:</label>
                            <select id="CodCelula" name="CodCelula">
                                <option value="">Selecione</option>
                                <?php foreach($celulas as $celula): ?>
                                    <option value="<?= htmlspecialchars($celula['CodCelula']) ?>"><?= htmlspecialchars($celula['NomeCelula']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="CodCCusto"><i class="fas fa-money-bill-wave"></i> Centro de Custo: *</label>
                            <select id="CodCCusto" name="CodCCusto" required>
                                <option value="">Selecione</option>
                                <?php foreach($centros as $centro): ?>
                                    <option value="<?= htmlspecialchars($centro['CodCentro']) ?>"><?= htmlspecialchars($centro['NomeCentro']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="Identificacao"><i class="fas fa-barcode"></i> Identificação: *</label>
                            <input type="text" name="Identificacao" id="Identificacao" placeholder="Identificação do equipamento" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="DescProblema"><i class="fas fa-clipboard-list"></i> Descrição do problema: *</label>
                        <textarea name="DescProblema" id="DescProblema" rows="3" required placeholder="Descreva detalhadamente o problema..."></textarea>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="CodUserAtend"><i class="fas fa-user-tie"></i> Solicitante: *</label>
                            <select id="CodUserAtend" name="CodUserAtend" required>
                                <option value="">Selecione</option>
                                <?php foreach($solicitantes as $solicitante): ?>
                                    <option value="<?= htmlspecialchars($solicitante['CodUsuario']) ?>"><?= htmlspecialchars($solicitante['NomeCompleto']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="CodUsuario"><i class="fas fa-user-cog"></i> Usuário Responsável: *</label>
                            <select id="CodUsuario" name="CodUsuario" required>
                                <option value="">Selecione</option>
                                <?php foreach($usuarios as $usuario): ?>
                                    <option value="<?= htmlspecialchars($usuario['CodUsuario']) ?>"><?= htmlspecialchars($usuario['NomeCompleto']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="button-group">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Salvar Solicitação</button>
                        <button type="button" class="btn btn-primary" onclick="aceitar()"><i class="fas fa-check-circle"></i> Aceitar</button>
                        <button type="button" class="btn btn-warning" onclick="recusar()"><i class="fas fa-times-circle"></i> Recusar</button>
                        <button type="button" class="btn btn-secondary" onclick="visualizaRecusa()"><i class="fas fa-eye"></i> Visualizar Recusa</button>
                    </div>
                </div>
                
                <!-- SEÇÃO ATENDENTE -->
                <div class="form-section">
                    <div class="section-title"><i class="fas fa-user-cog"></i><span>Atendente</span></div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="DtServIni"><i class="far fa-clock"></i> Data e hora início:</label>
                            <input type="datetime-local" id="DtServIni" name="DtServIni">
                        </div>
                        <div class="form-group">
                            <label for="DescAcoes"><i class="fas fa-tasks"></i> Ações tomadas:</label>
                            <textarea name="DescAcoes" id="DescAcoes" rows="3" placeholder="Ações realizadas"></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="DescPecasTroc"><i class="fas fa-cogs"></i> Peças trocadas:</label>
                        <textarea name="DescPecasTroc" id="DescPecasTroc" rows="2" placeholder="Peças substituídas"></textarea>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="DtServFim"><i class="far fa-clock"></i> Data e hora Término:</label>
                            <input type="datetime-local" id="DtServFim" name="DtServFim">
                        </div>
                        <div class="form-group">
                            <label for="DtServAceite"><i class="far fa-clock"></i> Data e hora Aceite:</label>
                            <input type="datetime-local" id="DtServAceite" name="DtServAceite">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="CodUserAtend"><i class="fas fa-user"></i> Atendente:</label>
                            <select id="CodUserAtend" name="CodUserAtend">
                                <option value="">Selecione</option>
                                <?php foreach($usuarios as $usuario): ?>
                                    <option value="<?= htmlspecialchars($usuario['CodUsuario']) ?>"><?= htmlspecialchars($usuario['NomeCompleto']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="CodOrdemCompra"><i class="fas fa-file-invoice-dollar"></i> Ordem de Compra:</label>
                            <input type="text" name="CodOrdemCompra" id="CodOrdemCompra" placeholder="Número da ordem">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="Obs"><i class="fas fa-sticky-note"></i> Observações:</label>
                        <textarea name="Obs" id="Obs" rows="3" placeholder="Observações adicionais"></textarea>
                    </div>
                    <div class="progress-section">
                        <div class="progress-label">
                            <span>Andamento da OSM:</span>
                            <span id="progressValue">0%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" id="progressFill"></div>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-top: 5px; font-size: 0.8rem;">
                            <span>Cadastro</span>
                            <span>Aguard. início</span>
                            <span>Manut. iniciada</span>
                            <span>Manut. terminada</span>
                            <span>Finalizada</span>
                        </div>
                    </div>
                    <div class="button-group">
                        <button type="button" class="btn btn-secondary" onclick="imprimir()"><i class="fas fa-print"></i> Imprimir</button>
                        <button type="button" class="btn btn-primary" onclick="atualizarOSM()"><i class="fas fa-save"></i> Atualizar OSM</button>
                        <a href="osm-solicitante.php" class="btn btn-danger"><i class="fas fa-door-open"></i> Sair</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="floating-elements">
        <div class="floating-btn" onclick="document.getElementById('formOSM').submit()" title="Salvar">
            <i class="fas fa-save"></i>
        </div>
        <div class="floating-btn" onclick="imprimir()" title="Imprimir">
            <i class="fas fa-print"></i>
        </div>
        <div class="floating-btn" onclick="window.location.href='osm-solicitante.php'" title="Voltar">
            <i class="fas fa-arrow-left"></i>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
    <script>
// --- CONFIGURAÇÃO INICIAL ---
document.addEventListener('DOMContentLoaded', function() {
    // Configuração do Flatpickr para data/hora
    const locale = flatpickr.l10ns.pt ? "pt" : "default";
    const commonConfig = {
        enableTime: true,
        dateFormat: "Y-m-d\\TH:i",
        time_24hr: true,
        minuteIncrement: 1,
        allowInput: true
    };
    
    // Data e hora atual como padrão
    flatpickr("#DtInic", { 
        ...commonConfig, 
        locale: locale, 
        defaultDate: new Date(),
        readonly: true
    });

    // Gerar identificação automática
    const now = new Date();
    const identificacao = 'OSM-' + now.getFullYear() + 
                         String(now.getMonth() + 1).padStart(2, '0') + 
                         String(now.getDate()).padStart(2, '0') + '-' + 
                         String(now.getHours()).padStart(2, '0') + 
                         String(now.getMinutes()).padStart(2, '0');
    document.getElementById('identificacao').value = identificacao;
    document.getElementById('Identificacao').value = identificacao;
});

// --- FUNÇÃO DE NOTIFICAÇÃO ---
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed; top: 20px; right: 20px; padding: 15px 20px;
        border-radius: 8px; color: white; font-weight: 600; z-index: 1000;
        opacity: 0; transform: translateX(100px); transition: all 0.3s;
        background: linear-gradient(135deg, ${type === 'success' ? '#00d26a, #00b359' : type === 'danger' ? '#ff6b6b, #ff5252' : '#ff9f43, #e68a00'});
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = "1";
        notification.style.transform = "translateX(0)";
    }, 100);
    
    setTimeout(() => {
        notification.style.opacity = "0";
        notification.style.transform = "translateX(100px)";
        setTimeout(() => document.body.removeChild(notification), 300);
    }, 3000);
}

// ==================================================================
// VALIDAÇÃO DO FORMULÁRIO
// ==================================================================
function validarFormulario() {
    const camposObrigatorios = [
        {id: 'TipoManutencao', tipo: 'radio', nome: 'Tipo de Manutenção'},
        {id: 'DescEquipServ', tipo: 'text', nome: 'Descrição do Equipamento/Serviço'},
        {id: 'CodCCusto', tipo: 'select', nome: 'Centro de Custo'},
        {id: 'Identificacao', tipo: 'text', nome: 'Identificação'},
        {id: 'DescProblema', tipo: 'textarea', nome: 'Descrição do Problema'},
        {id: 'CodUserAtend', tipo: 'select', nome: 'Solicitante'},
        {id: 'CodUsuario', tipo: 'select', nome: 'Usuário Responsável'}
    ];

    for (const campo of camposObrigatorios) {
        let valor;
        
        if (campo.tipo === 'radio') {
            const radios = document.querySelectorAll(`input[name="${campo.id}"]`);
            valor = Array.from(radios).some(radio => radio.checked);
        } else {
            const elemento = document.getElementById(campo.id);
            valor = elemento ? elemento.value.trim() : '';
        }

        if (!valor) {
            showNotification(`Campo obrigatório não preenchido: ${campo.nome}`, 'warning');
            if (campo.tipo !== 'radio') {
                document.getElementById(campo.id).focus();
                document.getElementById(campo.id).style.borderColor = '#ff6b6b';
            }
            return false;
        }
    }

    return true;
}

// ==================================================================
// FUNÇÃO PRINCIPAL DE ENVIO DO FORMULÁRIO
// ==================================================================
document.getElementById('formOSM').addEventListener('submit', async function(e) {
    e.preventDefault();

    if (!validarFormulario()) {
        return;
    }

    // Feedback visual
    const saveButton = document.querySelector('button[type="submit"]');
    const originalText = saveButton.innerHTML;
    saveButton.disabled = true;
    saveButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';

    try {
        const formData = new FormData(this);
        
        // Adicionar campos adicionais que podem estar faltando
        formData.append('CodEmpresa', '1');
        formData.append('TipoServico', '3');
        
        const response = await fetch('salvar-novasolicitacao.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error(`Erro HTTP: ${response.status}`);
        }
        
        const result = await response.text();
        console.log('Resposta do servidor:', result);

        // Tentar parsear como JSON, se possível
        try {
            const jsonResult = JSON.parse(result);
            if (jsonResult.success) {
                showNotification(jsonResult.message, 'success');
                setTimeout(() => { 
                    window.location.href = jsonResult.redirect || 'osm-solicitante.php'; 
                }, 2000);
            } else {
                showNotification('Erro: ' + jsonResult.message, 'danger');
            }
        } catch (parseError) {
            // Se não for JSON, tratar como texto simples
            if (result.includes('sucesso') || result.includes('Sucesso')) {
                showNotification('Solicitação salva com sucesso!', 'success');
                setTimeout(() => { 
                    window.location.href = 'osm-solicitante.php'; 
                }, 2000);
            } else {
                showNotification('Resposta do servidor: ' + result, 'warning');
            }
        }
    } catch (error) {
        console.error('Erro detalhado:', error);
        showNotification('Erro de comunicação com o servidor: ' + error.message, 'danger');
    } finally {
        saveButton.disabled = false;
        saveButton.innerHTML = originalText;
    }
});

// ==================================================================
// FUNÇÕES AUXILIARES
// ==================================================================
function aceitar() { 
    // Preencher data de aceite automaticamente
    const now = new Date();
    const dataAceite = now.toISOString().slice(0, 16);
    document.getElementById('DtServAceite').value = dataAceite;
    showNotification("Data de aceite preenchida automaticamente", "success"); 
}

function recusar() { 
    showNotification("Função 'Recusar' será implementada posteriormente", "info"); 
}

function visualizaRecusa() { 
    showNotification("Função 'Visualizar Recusa' será implementada posteriormente", "info"); 
}

function imprimir() { 
    window.print(); 
}

function atualizarOSM() { 
    showNotification("Use o botão 'Salvar Solicitação' para salvar os dados iniciais", "info"); 
}

// Atualizar barra de progresso baseado nas datas
function atualizarProgresso() {
    const dataInicio = document.getElementById('DtServIni').value;
    const dataTermino = document.getElementById('DtServFim').value;
    const dataAceite = document.getElementById('DtServAceite').value;
    
    let progresso = 0;
    if (dataAceite) progresso = 100;
    else if (dataTermino) progresso = 75;
    else if (dataInicio) progresso = 50;
    else progresso = 25;
    
    document.getElementById('progressFill').style.width = progresso + '%';
    document.getElementById('progressValue').textContent = progresso + '%';
}

// Atualizar progresso quando as datas forem alteradas
document.getElementById('DtServIni').addEventListener('change', atualizarProgresso);
document.getElementById('DtServFim').addEventListener('change', atualizarProgresso);
document.getElementById('DtServAceite').addEventListener('change', atualizarProgresso);

// Inicializar a barra de progresso
atualizarProgresso();

// Validação em tempo real dos campos obrigatórios
document.querySelectorAll('input[required], select[required], textarea[required]').forEach(element => {
    element.addEventListener('change', function() {
        if (this.value.trim() !== '') {
            this.style.borderColor = '#00c8ff';
        } else {
            this.style.borderColor = '#ff6b6b';
        }
    });
});

// Controle de dependência entre campos
document.getElementById('selectMaquinaEquipamento').addEventListener('change', function() {
    const descEquipServ = document.getElementById('DescEquipServ');
    const selectMaquina = document.getElementById('CodMaquina');
    
    if (this.value === 'Serviço') {
        descEquipServ.placeholder = 'Descrição do serviço a ser realizado';
        selectMaquina.disabled = true;
        selectMaquina.value = '';
    } else {
        descEquipServ.placeholder = 'Descrição do equipamento ou serviço';
        selectMaquina.disabled = false;
    }
});

// Prevenção de envio duplo
let isSubmitting = false;
document.getElementById('formOSM').addEventListener('submit', function(e) {
    if (isSubmitting) {
        e.preventDefault();
        return;
    }
    isSubmitting = true;
    setTimeout(() => { isSubmitting = false; }, 3000);
});

// Teclas de atalho
document.addEventListener('keydown', function(e) {
    // Ctrl + S para salvar
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        document.getElementById('formOSM').dispatchEvent(new Event('submit'));
    }
    
    // Ctrl + P para imprimir
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        imprimir();
    }
    
    // Escape para sair
    if (e.key === 'Escape') {
        if (confirm('Deseja realmente sair? As alterações não salvas serão perdidas.')) {
            window.location.href = 'osm-solicitante.php';
        }
    }
});

// Carregar dados salvos se existir um ID na URL
function carregarDadosSalvos() {
    const urlParams = new URLSearchParams(window.location.search);
    const osmId = urlParams.get('id');
    
    if (osmId) {
        console.log('Carregando OSM ID:', osmId);
        showNotification(`Editando OSM: ${osmId}`, 'info');
    }
}

// Inicialização quando a página carrega
window.addEventListener('load', function() {
    carregarDadosSalvos();
    atualizarProgresso();
});
</script>
</body>
</html>