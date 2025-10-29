<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gerenciamento de Tarefas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 20px;
        }
        .card {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border: none;
            border-radius: 10px;
        }
        .card-header {
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }
        .btn-action {
            padding: 5px 10px;
            margin: 0 2px;
        }
        .status-em-analise {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-aguardando {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .status-finalizada {
            background-color: #d4edda;
            color: #155724;
        }
        .status-teste {
            background-color: #d6d8db;
            color: #383d41;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="text-center"><i class="bi bi-list-check"></i> Sistema de Gerenciamento de Tarefas</h1>
                <p class="text-center text-muted">Visualize, edite e exclua tarefas com controle de status</p>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <i class="bi bi-table"></i> Lista de Tarefas
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>Descrição</th>
                                        <th>Status</th>
                                        <th>Data de Criação</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>1</td>
                                        <td>Implementar Login</td>
                                        <td>Sistema de autenticação de usuários</td>
                                        <td><span class="status-badge status-em-analise">Em análise</span></td>
                                        <td>10/05/2023</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary btn-action" data-bs-toggle="modal" data-bs-target="#editModal" data-id="1">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger btn-action" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="1">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>2</td>
                                        <td>Criar Dashboard</td>
                                        <td>Painel administrativo com gráficos</td>
                                        <td><span class="status-badge status-aguardando">Aguardando Início</span></td>
                                        <td>12/05/2023</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary btn-action" data-bs-toggle="modal" data-bs-target="#editModal" data-id="2">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger btn-action" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="2">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>3</td>
                                        <td>Testes de Integração</td>
                                        <td>Realizar testes entre módulos</td>
                                        <td><span class="status-badge status-finalizada">Finalizada</span></td>
                                        <td>15/05/2023</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary btn-action" data-bs-toggle="modal" data-bs-target="#editModal" data-id="3">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger btn-action" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="3">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>4</td>
                                        <td>Otimização de Performance</td>
                                        <td>Melhorar tempo de resposta do sistema</td>
                                        <td><span class="status-badge status-teste">Liberado para Teste</span></td>
                                        <td>18/05/2023</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary btn-action" data-bs-toggle="modal" data-bs-target="#editModal" data-id="4">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger btn-action" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="4">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Edição -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Editar Tarefa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editForm">
                        <input type="hidden" id="editId">
                        <div class="mb-3">
                            <label for="editTitle" class="form-label">Título</label>
                            <input type="text" class="form-control" id="editTitle" required>
                        </div>
                        <div class="mb-3">
                            <label for="editDescription" class="form-label">Descrição</label>
                            <textarea class="form-control" id="editDescription" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editStatus" class="form-label">Status</label>
                            <select class="form-select" id="editStatus" required>
                                <option value="">Selecione um status</option>
                                <option value="Em análise">Em análise</option>
                                <option value="Aguardando Início">Aguardando Início</option>
                                <option value="Finalizada">Finalizada</option>
                                <option value="Liberado para Teste">Liberado para Teste</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="saveChanges">Salvar Alterações</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Exclusão -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirmar Exclusão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Você tem certeza que deseja excluir esta tarefa? Esta ação não pode ser desfeita.</p>
                    <input type="hidden" id="deleteId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Excluir</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Dados de exemplo (em um sistema real, isso viria de um backend)
        const tasks = {
            1: { id: 1, title: "Implementar Login", description: "Sistema de autenticação de usuários", status: "Em análise", date: "10/05/2023" },
            2: { id: 2, title: "Criar Dashboard", description: "Painel administrativo com gráficos", status: "Aguardando Início", date: "12/05/2023" },
            3: { id: 3, title: "Testes de Integração", description: "Realizar testes entre módulos", status: "Finalizada", date: "15/05/2023" },
            4: { id: 4, title: "Otimização de Performance", description: "Melhorar tempo de resposta do sistema", status: "Liberado para Teste", date: "18/05/2023" }
        };

        // Configuração do modal de edição
        const editModal = document.getElementById('editModal');
        editModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const taskId = button.getAttribute('data-id');
            const task = tasks[taskId];
            
            document.getElementById('editId').value = task.id;
            document.getElementById('editTitle').value = task.title;
            document.getElementById('editDescription').value = task.description;
            document.getElementById('editStatus').value = task.status;
        });

        // Configuração do modal de exclusão
        const deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const taskId = button.getAttribute('data-id');
            document.getElementById('deleteId').value = taskId;
        });

        // Salvar alterações
        document.getElementById('saveChanges').addEventListener('click', function() {
            const id = document.getElementById('editId').value;
            const title = document.getElementById('editTitle').value;
            const description = document.getElementById('editDescription').value;
            const status = document.getElementById('editStatus').value;
            
            if (title && description && status) {
                // Atualiza os dados (em um sistema real, faria uma requisição AJAX para o backend)
                tasks[id].title = title;
                tasks[id].description = description;
                tasks[id].status = status;
                
                // Atualiza a tabela
                const row = document.querySelector(`button[data-id="${id}"]`).closest('tr');
                row.cells[1].textContent = title;
                row.cells[2].textContent = description;
                
                // Atualiza o status com a classe correta
                let statusClass = '';
                if (status === 'Em análise') statusClass = 'status-em-analise';
                else if (status === 'Aguardando Início') statusClass = 'status-aguardando';
                else if (status === 'Finalizada') statusClass = 'status-finalizada';
                else if (status === 'Liberado para Teste') statusClass = 'status-teste';
                
                row.cells[3].innerHTML = `<span class="status-badge ${statusClass}">${status}</span>`;
                
                // Fecha o modal
                const modal = bootstrap.Modal.getInstance(editModal);
                modal.hide();
                
                alert('Alterações salvas com sucesso!');
            } else {
                alert('Por favor, preencha todos os campos.');
            }
        });

        // Confirmar exclusão
        document.getElementById('confirmDelete').addEventListener('click', function() {
            const id = document.getElementById('deleteId').value;
            
            // Remove a tarefa (em um sistema real, faria uma requisição AJAX para o backend)
            const row = document.querySelector(`button[data-id="${id}"]`).closest('tr');
            row.remove();
            
            // Fecha o modal
            const modal = bootstrap.Modal.getInstance(deleteModal);
            modal.hide();
            
            alert('Tarefa excluída com sucesso!');
        });
    </script>
</body>
</html>