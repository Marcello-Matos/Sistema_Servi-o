<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sam Kalpa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="imagem/favicon.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1C0B8C, #1D04BF, #2104D9);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            padding: 20px;
        }
        
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .container {
            width: 90%;
            max-width: 1200px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .logo {
            display: flex;
            align-items: center;
        }
        
        .logo-icon {
            font-size: 2.5rem;
            margin-right: 15px;
            color: #C9BDF2;
        }
        
        .logo-text {
            font-size: 1.8rem;
            font-weight: 700;
            color: #C9BDF2;
        }
        
        .logo-text span {
            color: #fff;
        }
        
        .clock-container {
            text-align: right;
        }
        
        #clock {
            font-size: 2.2rem;
            font-weight: 700;
            letter-spacing: 2px;
            background: rgba(201, 189, 242, 0.2);
            padding: 10px 20px;
            border-radius: 10px;
            display: inline-block;
            color: #C9BDF2;
        }
        
        #date {
            font-size: 1.2rem;
            margin-top: 5px;
            opacity: 0.9;
            color: #C9BDF2;
        }
        
        .dashboard-content {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 30px;
            position: relative;
        }
        
        .card {
            background: rgba(201, 189, 242, 0.15);
            border-radius: 15px;
            padding: 30px;
            width: 280px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid rgba(201, 189, 242, 0.2);
            position: relative;
            z-index: 1;
        }
        
        .card.active {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            background: rgba(201, 189, 242, 0.25);
            z-index: 2;
        }
        
        .card-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }
        
        .card.active .card-icon {
            transform: scale(1.1);
        }
        
        .software-dev .card-icon {
            color: #C9BDF2;
        }
        
        .maintenance .card-icon {
            color: #fff;
        }
        
        .card-title {
            font-size: 1.5rem;
            margin-bottom: 15px;
            font-weight: 600;
            color: #C9BDF2;
        }
        
        .card-desc {
            font-size: 1rem;
            opacity: 0.8;
            line-height: 1.5;
            color: #fff;
        }
        
        .feature-list {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            background: rgba(28, 11, 140, 0.95);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
            z-index: 3;
            opacity: 0;
            visibility: hidden;
            transform: translateY(20px);
            transition: all 0.4s ease;
        }
        
        .feature-list.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(201, 189, 242, 0.3);
        }
        
        .list-title {
            font-size: 1.8rem;
            color: #C9BDF2;
            font-weight: 700;
        }
        
        .close-list {
            background: rgba(201, 189, 242, 0.2);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #C9BDF2;
            font-size: 1.2rem;
        }
        
        .close-list:hover {
            background: rgba(201, 189, 242, 0.3);
            transform: rotate(90deg);
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            padding: 15px;
            margin-bottom: 12px;
            background: rgba(201, 189, 242, 0.1);
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            min-height: 80px; /* Altura mínima padronizada */
        }
        
        .feature-item:hover {
            background: rgba(201, 189, 242, 0.2);
            transform: translateX(5px);
        }
        
        .feature-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(201, 189, 242, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: #C9BDF2;
            font-size: 1.2rem;
            flex-shrink: 0; /* Impede que o ícone diminua */
        }
        
        .feature-content {
            flex: 1;
        }
        
        .feature-name {
            font-weight: 600;
            color: #C9BDF2;
            margin-bottom: 5px;
        }
        
        .feature-desc {
            font-size: 0.9rem;
            opacity: 0.8;
            color: #fff;
        }
        
        footer {
            margin-top: 50px;
            text-align: center;
            opacity: 0.7;
            font-size: 0.9rem;
            color: #C9BDF2;
        }
        
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                text-align: center;
            }
            
            .logo {
                margin-bottom: 20px;
                justify-content: center;
            }
            
            .clock-container {
                text-align: center;
                margin-top: 20px;
            }
            
            .dashboard-content {
                flex-direction: column;
                align-items: center;
            }
            
            .feature-list {
                padding: 20px;
            }
            
            .list-header {
                flex-direction: column;
                text-align: center;
            }
            
            .close-list {
                margin-top: 15px;
            }
        }

        .feature-item {
            position: relative;
        }

        .feature-item.has-submenu:hover .submenu {
            display: block;
        }

        .submenu {
            display: none;
            position: absolute;
            right: -150px;
            top: 0;
            background: rgba(28, 11, 140, 0.95);
            border-radius: 10px;
            padding: 10px;
            width: 140px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            z-index: 10;
        }

        .submenu-item {
            display: flex;
            align-items: center;
            padding: 10px;
            margin-bottom: 5px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .submenu-item:hover {
            background: rgba(201, 189, 242, 0.2);
        }

        .submenu-item i {
            margin-right: 10px;
            color: #C9BDF2;
            width: 20px;
        }

        .submenu-item span {
            color: #fff;
            font-size: 0.9rem;
        }
        
        /* Estilo para links dentro dos feature-items */
        .feature-link {
            display: flex;
            align-items: center;
            width: 100%;
            height: 100%;
            text-decoration: none;
            color: inherit;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <div class="logo-icon">⚙️</div>
                <div class="logo-text">Sam Kalpa <span>Software</span></div>
            </div>
            <div class="clock-container">
                <div id="clock">12:08:45</div>
                <div id="date">Quarta-feira, 21 de Agosto de 2025</div>
            </div>
        </header>
        
        <div class="dashboard-content">
            <div class="card software-dev" id="dev-card">
                <div class="card-icon">💻</div>
                <h3 class="card-title">Desenvolvedor de Software</h3>
                <p class="card-desc">Acesso às ferramentas e solicitações de reparo em andamento.</p>
            </div>
            
            <div class="card maintenance" id="maintenance-card">
                <div class="card-icon">🔧</div>
                <h3 class="card-title">Manutenção</h3>
                <p class="card-desc">Área para solicitação e acompanhamento de serviços de manutenção.</p>
            </div>

            <div class="feature-list" id="maintenance-list">
                <div class="list-header">
                    <h2 class="list-title">Serviços de Manutenção</h2>
                    <div class="close-list" id="close-maintenance-list">
                        <i class="fas fa-times"></i>
                    </div>
                </div>
                
                <div class="feature-item">
                    <a href="osm-solicitante.php" class="feature-link">
                        <div class="feature-icon">
                            <i class="fas fa-plus-circle"></i>
                        </div>
                        <div class="feature-content">
                            <h4 class="feature-name">OSM - Solicitante</h4>
                            <p class="feature-desc">Reparo de equipamentos com defeito ou avaria</p>
                        </div>
                    </a>
                </div>
                
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-clipboard"></i>
                    </div>
                    <div class="feature-content">
                        <h4 class="feature-name">Atendente</h4>
                        <p class="feature-desc">Departamento TI</p>
                    </div>
                </div>
                
                <div class="feature-item has-submenu">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div class="feature-content">
                        <h4 class="feature-name">OSM - Ferramentas</h4>
                        <p class="feature-desc">Ferramentas do Sistema</p>
                    </div>
                    
                    <!-- Submenu -->
                    <div class="submenu">
                        <div class="submenu-item">
                            <i class="fas fa-user-plus"></i>
                            <span>Cadastro</span>
                        </div>
                        <div class="submenu-item">
                            <i class="fas fa-users"></i>
                            <span>Grupo</span>
                        </div>
                    </div>
                </div>
                
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="feature-content">
                        <h4 class="feature-name">OSM - Relatório</h4>
                        <p class="feature-desc">Indicadores</p>
                    </div>
                </div>
                
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="feature-content">
                        <h4 class="feature-name">OSM - Manual</h4>
                        <p class="feature-desc">Manual de Usuários</p>
                    </div>
                </div>
                
                <div class="feature-item has-submenu">
                    <div class="feature-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="feature-content">
                        <h4 class="feature-name">OSM - Usuários</h4>
                        <p class="feature-desc">Usuários do Sistema</p>
                    </div>
                    
                    <!-- Submenu -->
                    <div class="submenu">
                        <div class="submenu-item">
                            <i class="fas fa-user"></i>
                            <span>Solicitantes</span>
                        </div>
                        <div class="submenu-item">
                            <i class="fas fa-users-cog"></i>
                            <span>Atendentes</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="feature-list" id="feature-list">
                <div class="list-header">
                    <h2 class="list-title">Ferramentas de Desenvolvimento</h2>
                    <div class="close-list" id="close-list">
                        <i class="fas fa-times"></i>
                    </div>
                </div>
                
                <div class="feature-item">
                    <a href="solicitante.php" class="feature-link">
                        <div class="feature-icon">
                            <i class="fas fa-plus-circle"></i>
                        </div>
                        <div class="feature-content">
                            <h4 class="feature-name">Criar OSDS</h4>
                            <p class="feature-desc">Abertura de nova Ordem de Serviço</p>
                        </div>
                    </a>
                </div>
                
                <div class="feature-item">
                    <a href="desenvolvedor.php" class="feature-link">
                        <div class="feature-icon">
                            <i class="fas fa-laptop-code"></i>
                        </div>
                        <div class="feature-content">
                            <h4 class="feature-name">Ambiente do TI</h4>
                            <p class="feature-desc">OSDS - Desenvolvedor</p>
                        </div>
                    </a>
                </div>
                
                <div class="feature-item">
                    <a href="consulta.php" class="feature-link">
                        <div class="feature-icon">
                            <i class="fas fa-award"></i>
                        </div>
                        <div class="feature-content">
                            <h4 class="feature-name">Consulta</h4>
                            <p class="feature-desc">OSDS - Aprov. Qualidade</p>
                        </div>
                    </a>
                </div>
                
                <div class="feature-item">
                    <a href="manual.php" target="_blank" class="feature-link">
                        <div class="feature-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="feature-content">
                            <h4 class="feature-name">Ebook de Utilização</h4>
                            <p class="feature-desc">OSDS - MANUAL</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
        
        <footer>
            <p>Sam Kalpa &copy; 2025 - Todos os direitos reservados</p>
        </footer>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            
            // Formata a hora
            const hours = now.getHours().toString().padStart(2, '0');
            const minutes = now.getMinutes().toString().padStart(2, '0');
            const seconds = now.getSeconds().toString().padStart(2, '0');
            const timeString = `${hours}:${minutes}:${seconds}`;
            
            // Formata a data
            const daysOfWeek = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
            const months = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
            
            const dayOfWeek = daysOfWeek[now.getDay()];
            const day = now.getDate();
            const month = months[now.getMonth()];
            const year = now.getFullYear();
            
            const dateString = `${dayOfWeek}, ${day} de ${month} de ${year}`;
            
            // Atualiza o DOM
            document.getElementById('clock').textContent = timeString;
            document.getElementById('date').textContent = dateString;
        }
        
        // Atualiza o relógio a cada segundo
        setInterval(updateClock, 1000);
        
        // Executa uma vez no carregamento para evitar delay inicial
        updateClock();
        
        // Adiciona interatividade aos cards
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('click', function() {
                const title = this.querySelector('.card-title').textContent;
                
                if (title === "Desenvolvedor de Software") {
                    document.getElementById('feature-list').classList.add('active');
                    this.classList.add('active');
                }
            });
        });
        
        // Fechar a lista de ferramentas
        document.getElementById('close-list').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('feature-list').classList.remove('active');
            document.getElementById('dev-card').classList.remove('active');
        });
        
        // Impedir que o clique na lista feche ela
        document.getElementById('feature-list').addEventListener('click', function(e) {
            e.stopPropagation();
        });

        // Adicionar ao seu script existente
        document.getElementById('maintenance-card').addEventListener('click', function() {
            document.getElementById('maintenance-list').classList.add('active');
            this.classList.add('active');
        });

        document.getElementById('close-maintenance-list').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('maintenance-list').classList.remove('active');
            document.getElementById('maintenance-card').classList.remove('active');
        });

        document.getElementById('maintenance-list').addEventListener('click', function(e) {
            e.stopPropagation();
        });
    </script>
</body>
</html>