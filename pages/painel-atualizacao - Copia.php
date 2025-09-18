<?php
// Configurações de sessão ANTES de session_start()
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');

// Iniciar sessão
session_start();

// Verificação de login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Verificação de nível de acesso (opcional)
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin' && $nivel_acesso !== 'usuario') {
    header("Location: ../auth/login.php");
    exit();
}

// Gerar token CSRF
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Painel de Atualização - CEMEAC</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- CSS do Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">

    <!-- Font Awesome para ícones -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">

    <!-- Owl Carousel CSS -->
    <link rel="stylesheet" href="../assets/css/owl.carousel.min.css">
    <link rel="stylesheet" href="../assets/css/owl.theme.default.min.css">

    <!-- CSS Personalizado - Manter ordem de carregamento -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/painel.css">


    <!-- Favicon -->
    <link rel="icon" href="../assets/img/favicon.png" type="image/x-icon">

    <!-- Estilos adicionais para o Modal -->
    <style>
    /* Estilo para o modal de agendamento */
    #novoAgendamentoModal .modal-content {
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }

    #novoAgendamentoModal .modal-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
        padding: 1rem 1.5rem;
    }

    #novoAgendamentoModal .modal-title {
        color: #343a40;
        font-weight: 600;
    }

    #novoAgendamentoModal .modal-footer {
        background-color: #f8f9fa;
        border-top: 1px solid #dee2e6;
        padding: 1rem 1.5rem;
    }

    #novoAgendamentoModal .modal-body {
        padding: 1.5rem;
    }

    #novoAgendamentoModal .form-control,
    #novoAgendamentoModal .form-select {
        background-color: #fff;
        border: 1px solid #ced4da;
        color: #212529;
        padding: 0.5rem 0.75rem;
        border-radius: 4px;
        padding-left: 2.5rem;
        /* Espaço para ícones */
    }

    #novoAgendamentoModal .form-control:focus,
    #novoAgendamentoModal .form-select:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }

    /* Validação estilizada */
    #novoAgendamentoModal .form-control:valid:not(:placeholder-shown),
    #novoAgendamentoModal .form-select:valid:not([value=""]) {
        border-color: #198754;
        padding-right: calc(1.5em + 0.75rem);
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%23198754' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right calc(0.375em + 0.1875rem) center;
        background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
    }

    #novoAgendamentoModal .form-control:invalid:not(:placeholder-shown) {
        border-color: #dc3545;
        padding-right: calc(1.5em + 0.75rem);
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right calc(0.375em + 0.1875rem) center;
        background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
    }

    #novoAgendamentoModal label {
        color: #495057;
        font-weight: 500;
        margin-bottom: 0.5rem;
        display: block;
    }

    #novoAgendamentoModal .btn-secondary {
        background-color: #6c757d;
        border-color: #6c757d;
        color: #fff;
    }

    #novoAgendamentoModal .btn-secondary:hover {
        background-color: #5a6268;
        border-color: #545b62;
    }

    #novoAgendamentoModal .btn-primary {
        background-color: #ff8c00;
        /* Laranja para combinar com seu esquema */
        border-color: #ff8c00;
        color: #fff;
    }

    #novoAgendamentoModal .btn-primary:hover {
        background-color: #e67e00;
        border-color: #df7a00;
    }

    /* Estilo para os ícones dentro dos inputs */
    .input-icon {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: #6c757d;
        z-index: 4;
    }

    .input-container {
        position: relative;
    }

    /* Tooltip personalizado */
    .tooltip-icon {
        color: #6c757d;
        font-size: 0.875rem;
        margin-left: 0.25rem;
        cursor: pointer;
    }

    /* Ajustes para dispositivos móveis */
    @media (max-width: 768px) {
        #novoAgendamentoModal .modal-dialog {
            margin: 0.5rem;
        }

        #novoAgendamentoModal .form-control,
        #novoAgendamentoModal .form-select {
            font-size: 16px;
            /* Evita zoom em iPhones */
        }
    }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Navbar e outras seções -->

            <div class="col-md-12 mt-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3>
                            <a href="../index.php" style="color: #df7a00; text-decoration: none;">
                                <i class="fas fa-calendar-alt me-2"></i>Agendamentos de Estúdios
                            </a>
                        </h3>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#novoAgendamentoModal">
                            <i class="fas fa-plus-circle me-1"></i>Novo Agendamento
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Professor(a)</th>
                                        <th>Componente Curricular</th>
                                        <th>Objeto de Conhecimento</th>
                                        <th>Estúdio</th>
                                        <th>Data</th>
                                        <th>Horário</th>
                                        <th>Status</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tabelaAgendamentos">
                                    <!-- Linhas carregadas dinamicamente -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Adicionar aqui o componente de paginação -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div>
                            <span class="text-muted">
                                Mostrando
                                <span id="registro-inicio">1</span> a
                                <span id="registro-fim">10</span> de
                                <span id="total-registros">0</span> registros
                            </span>
                        </div>
                        <nav aria-label="Navegação de páginas">
                            <ul class="pagination">
                                <li class="page-item disabled" id="pagina-anterior">
                                    <a class="page-link" href="#" aria-label="Anterior">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                                <li class="page-item" id="pagina-proxima">
                                    <a class="page-link" href="#" aria-label="Próximo">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                        <div>
                            <select id="registros-por-pagina" class="form-select form-select-sm" style="width: auto;">
                                <option value="10">10 registros</option>
                                <option value="25">25 registros</option>
                                <option value="50">50 registros</option>
                                <option value="100">100 registros</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Novo Agendamento -->
        <div class="modal fade" id="novoAgendamentoModal" tabindex="-1" aria-labelledby="novoAgendamentoModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="novoAgendamentoModalLabel">
                            <i class="fas fa-calendar-plus me-2"></i>Novo Agendamento
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <form id="formNovoAgendamento">
                            <input type="hidden" id="csrf_token" name="csrf_token" value="<?php echo $csrf_token; ?>">

                            <!-- Campos do formulário -->
                            <div class="mb-3 input-container">
                                <label for="professor" class="form-label">Professor(a):</label>
                                <input type="text" class="form-control" id="professor" name="professor" required
                                    placeholder="Nome do professor" autocomplete="off">
                            </div>

                            <div class="mb-3 input-container">
                                <label for="componente" class="form-label">Componente Curricular:</label>
                                <input type="text" class="form-control" id="componente" name="componente" required
                                    placeholder="Ex: Matemática, Português" autocomplete="off">
                            </div>

                            <div class="mb-3 input-container">
                                <label for="objeto" class="form-label">Objeto de Conhecimento:</label>
                                <input type="text" class="form-control" id="objeto" name="objeto" required
                                    placeholder="Tema ou assunto a ser abordado" autocomplete="off">
                            </div>

                            <div class="mb-3 input-container">
                                <label for="estudio" class="form-label">Estúdio:</label>
                                <select class="form-select" id="estudio" name="estudio" required>
                                    <option value="">Selecione um estúdio</option>
                                    <option value="1">Estúdio 01 - Gravação de Aulas</option>
                                    <option value="2">Estúdio 02 - Lives - CEL</option>
                                    <option value="3">Estúdio 03 - Gravação de Aulas</option>
                                    <option value="4">Estúdio 04 - Podcast e Entrevistas</option>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3 input-container">
                                    <label for="data" class="form-label">Data:</label>
                                    <input type="text" class="form-control" id="data" name="data" required
                                        placeholder="dd/mm/aaaa" autocomplete="off">
                                </div>

                                <div class="col-md-3 mb-3 input-container">
                                    <label for="hora_inicio" class="form-label">Hora Início:</label>
                                    <input type="text" class="form-control" id="hora_inicio" name="hora_inicio" required
                                        placeholder="hh:mm" autocomplete="off">
                                </div>

                                <div class="col-md-3 mb-3 input-container">
                                    <label for="hora_fim" class="form-label">Hora Fim:</label>
                                    <input type="text" class="form-control" id="hora_fim" name="hora_fim" required
                                        placeholder="hh:mm" autocomplete="off">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="btnSalvarAgendamento">Salvar
                            Agendamento</button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Modal de Edição de Agendamento -->
        <div class="modal fade" id="editarAgendamentoModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Agendamento</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="formEditarAgendamento">
                            <input type="hidden" id="edit_id">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_professor" class="form-label">Professor(a)</label>
                                    <input type="text" class="form-control" id="edit_professor" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_componente" class="form-label">Componente Curricular</label>
                                    <input type="text" class="form-control" id="edit_componente" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="edit_objeto" class="form-label">Objeto de Conhecimento</label>
                                <input type="text" class="form-control" id="edit_objeto" required>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="edit_estudio" class="form-label">Estúdio</label>
                                    <select class="form-select" id="edit_estudio" required>
                                        <option value="1">Estúdio 01 - Gravação de Aulas</option>
                                        <option value="2">Estúdio 02 - Lives - CEL</option>
                                        <option value="3">Estúdio 03 - Gravação de Aulas</option>
                                        <option value="4">Estúdio 04 - Podcast e Entrevistas</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_data" class="form-label">Data</label>
                                    <input type="text" class="form-control" id="edit_data" required>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label for="edit_hora_inicio" class="form-label">Hora Início</label>
                                    <input type="text" class="form-control" id="edit_hora_inicio" required>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label for="edit_hora_fim" class="form-label">Hora Fim</label>
                                    <input type="text" class="form-control" id="edit_hora_fim" required>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="salvarEdicaoAgendamento()">Salvar
                            Alterações</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- jQuery Plugins -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>

    <!-- React (se realmente for necessário) -->
    <script src="https://unpkg.com/react@17/umd/react.development.js" crossorigin></script>
    <script src="https://unpkg.com/react-dom@17/umd/react-dom.development.js" crossorigin></script>

    <!-- Seus scripts personalizados sempre por último -->
    <script src="../assets/js/painel.js"></script>

    <script>
    // Variáveis globais para paginação
    let paginaAtual = 1;
    let registrosPorPagina = 10;
    let todosAgendamentos = [];
    let totalAgendamentos = 0;

    // Função para criar container de alertas caso não exista
    function criarContainerAlertas() {
        if (!document.getElementById('alertContainer')) {
            console.log('Criando container de alertas');
            const container = document.createElement('div');
            container.id = 'alertContainer';
            container.className = 'container-fluid mt-3';

            const primeiroElemento = document.querySelector('.container-fluid').firstChild;
            document.querySelector('.container-fluid').insertBefore(container, primeiroElemento);
        }
    }

    // Função para carregar agendamentos via AJAX
    function carregarAgendamentos() {
        console.log("Iniciando carregamento de agendamentos...");

        fetch('../pages/get_agendamentos.php', {
                method: 'GET',
                credentials: 'same-origin', // Enviar cookies/sessão com a requisição
                headers: {
                    'Cache-Control': 'no-cache'
                }
            })
            .then(response => {
                console.log("Status da resposta:", response.status);
                if (!response.ok) {
                    throw new Error('Erro HTTP: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log("Dados recebidos:", data);

                // Armazenar todos os agendamentos
                todosAgendamentos = data.agendamentos || data;
                totalAgendamentos = data.total || (todosAgendamentos ? todosAgendamentos.length : 0);

                // Atualizar total de registros na UI
                document.getElementById('total-registros').textContent = totalAgendamentos;

                // Renderizar paginação
                renderizarPaginacao(totalAgendamentos);

                // Exibir a primeira página
                exibirPagina(1);
            })
            .catch(error => {
                console.error('Erro detalhado:', error);
                mostrarAlerta('Não foi possível carregar os agendamentos: ' + error.message, 'danger');
            });
    }

    // Função para exibir uma página específica
    function exibirPagina(pagina) {
        paginaAtual = pagina;

        const inicio = (pagina - 1) * registrosPorPagina;
        const fim = Math.min(inicio + registrosPorPagina, todosAgendamentos.length);
        const agendamentosPagina = todosAgendamentos.slice(inicio, fim);

        // Atualizar contador
        document.getElementById('registro-inicio').textContent = todosAgendamentos.length > 0 ? inicio + 1 : 0;
        document.getElementById('registro-fim').textContent = fim;

        // Renderizar tabela
        const tabelaAgendamentos = document.getElementById('tabelaAgendamentos');
        if (!tabelaAgendamentos) {
            console.error("Elemento tabelaAgendamentos não encontrado");
            return;
        }

        tabelaAgendamentos.innerHTML = '';

        if (agendamentosPagina.length === 0) {
            tabelaAgendamentos.innerHTML =
                '<tr><td colspan="9" class="text-center">Nenhum agendamento encontrado</td></tr>';
            return;
        }

        agendamentosPagina.forEach((agendamento, index) => {
            const linha = document.createElement('tr');
            linha.innerHTML = `
                <td>${inicio + index + 1}</td>
                <td>${agendamento.professor || ''}</td>
                <td>${agendamento.componente_curricular || ''}</td>
                <td>${agendamento.objeto_conhecimento || ''}</td>
                <td>${agendamento.estudio || ''}</td>
                <td>${agendamento.data_formatada || formatarData(agendamento.data)}</td>
                <td>${agendamento.hora_inicio || ''} - ${agendamento.hora_fim || ''}</td>
                <td>${formatarStatus(agendamento.status)}</td>
                <td>
                    <div class="btn-group" role="group">
                        <button class="btn btn-sm btn-warning" onclick="editarAgendamento(${agendamento.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="excluirAgendamento(${agendamento.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            tabelaAgendamentos.appendChild(linha);
        });

        // Atualizar classes das páginas
        const paginaButtons = document.querySelectorAll('.pagination .page-item');
        paginaButtons.forEach(item => {
            // Manter os botões de anterior e próximo
            if (item.id === 'pagina-anterior' || item.id === 'pagina-proxima') {
                return;
            }

            // Remover itens de página (serão recriados)
            item.remove();
        });

        // Criar botões de página
        const totalPaginas = Math.ceil(totalAgendamentos / registrosPorPagina);
        const paginaProxima = document.getElementById('pagina-proxima');
        const pagination = document.querySelector('.pagination');

        // Determinar quais páginas mostrar
        let startPage = Math.max(1, pagina - 2);
        let endPage = Math.min(totalPaginas, startPage + 4);

        // Ajustar se estamos nas últimas páginas
        if (endPage - startPage < 4 && startPage > 1) {
            startPage = Math.max(1, endPage - 4);
        }

        // Adicionar primeira página e elipse se necessário
        if (startPage > 1) {
            const pageItem = document.createElement('li');
            pageItem.className = 'page-item';
            pageItem.innerHTML = `<a class="page-link" href="#" data-pagina="1">1</a>`;
            pagination.insertBefore(pageItem, paginaProxima);

            if (startPage > 2) {
                const elipse = document.createElement('li');
                elipse.className = 'page-item disabled';
                elipse.innerHTML = `<a class="page-link" href="#">...</a>`;
                pagination.insertBefore(elipse, paginaProxima);
            }
        }

        // Adicionar páginas
        for (let i = startPage; i <= endPage; i++) {
            const pageItem = document.createElement('li');
            pageItem.className = 'page-item' + (i === pagina ? ' active' : '');
            pageItem.innerHTML = `<a class="page-link" href="#" data-pagina="${i}">${i}</a>`;
            pagination.insertBefore(pageItem, paginaProxima);
        }

        // Adicionar última página e elipse se necessário
        if (endPage < totalPaginas) {
            if (endPage < totalPaginas - 1) {
                const elipse = document.createElement('li');
                elipse.className = 'page-item disabled';
                elipse.innerHTML = `<a class="page-link" href="#">...</a>`;
                pagination.insertBefore(elipse, paginaProxima);
            }

            const pageItem = document.createElement('li');
            pageItem.className = 'page-item';
            pageItem.innerHTML = `<a class="page-link" href="#" data-pagina="${totalPaginas}">${totalPaginas}</a>`;
            pagination.insertBefore(pageItem, paginaProxima);
        }

        // Atualizar estados dos botões anterior/próximo
        document.getElementById('pagina-anterior').classList.toggle('disabled', pagina === 1);
        document.getElementById('pagina-proxima').classList.toggle('disabled', pagina >= totalPaginas);

        // Adicionar ouvintes de evento para os botões de página
        document.querySelectorAll('.pagination .page-link[data-pagina]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const paginaDestino = parseInt(this.getAttribute('data-pagina'));
                if (!isNaN(paginaDestino)) {
                    exibirPagina(paginaDestino);
                }
            });
        });
    }

    // Renderizar paginação inicial
    function renderizarPaginacao(totalRegistros) {
        const totalPaginas = Math.ceil(totalRegistros / registrosPorPagina);
        console.log(`Renderizando paginação: ${totalRegistros} registros, ${totalPaginas} páginas`);

        // Configurar evento de anterior/próximo
        document.getElementById('pagina-anterior').querySelector('a').addEventListener('click', function(e) {
            e.preventDefault();
            if (paginaAtual > 1) {
                exibirPagina(paginaAtual - 1);
            }
        });

        document.getElementById('pagina-proxima').querySelector('a').addEventListener('click', function(e) {
            e.preventDefault();
            if (paginaAtual < totalPaginas) {
                exibirPagina(paginaAtual + 1);
            }
        });
    }

    // Funções para lidar com agendamentos
    function editarAgendamento(id) {
        fetch(`../pages/obter_agendamento.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.sucesso) {
                    // Preencher campos do modal de edição
                    document.getElementById('edit_id').value = data.dados.id;
                    document.getElementById('edit_professor').value = data.dados.professor;
                    document.getElementById('edit_componente').value = data.dados.componente_curricular;
                    document.getElementById('edit_objeto').value = data.dados.objeto_conhecimento;
                    document.getElementById('edit_estudio').value = data.dados.estudio_id;

                    // Formatar data para dd/mm/yyyy
                    const dataOriginal = new Date(data.dados.data);
                    const dataFormatada = dataOriginal.toLocaleDateString('pt-BR');
                    document.getElementById('edit_data').value = dataFormatada;

                    document.getElementById('edit_hora_inicio').value = data.dados.hora_inicio;
                    document.getElementById('edit_hora_fim').value = data.dados.hora_fim;

                    // Mostrar modal
                    const modal = new bootstrap.Modal(document.getElementById('editarAgendamentoModal'));
                    modal.show();
                } else {
                    Swal.fire('Erro', data.mensagem, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                Swal.fire('Erro', 'Não foi possível carregar o agendamento', 'error');
            });
    }

    function salvarEdicaoAgendamento() {
        // Validar campos antes de enviar
        if (!validarFormularioEdicao()) {
            return;
        }

        // Preparar dados para envio
        const dadosEdicao = {
            id: document.getElementById('edit_id').value,
            professor: document.getElementById('edit_professor').value,
            componente: document.getElementById('edit_componente').value,
            objeto: document.getElementById('edit_objeto').value,
            estudio: document.getElementById('edit_estudio').value,
            data: document.getElementById('edit_data').value,
            hora_inicio: document.getElementById('edit_hora_inicio').value,
            hora_fim: document.getElementById('edit_hora_fim').value
        };

        // Enviar dados para atualização
        fetch('../pages/atualizar_agendamento.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.getElementById('csrf_token').value
                },
                body: JSON.stringify(dadosEdicao)
            })
            .then(response => response.json())
            .then(data => {
                if (data.sucesso) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sucesso!',
                        text: data.mensagem,
                        timer: 2000,
                        showConfirmButton: false
                    });

                    // Fechar modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editarAgendamentoModal'));
                    modal.hide();

                    // Recarregar agendamentos
                    carregarAgendamentos();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro!',
                        text: data.mensagem
                    });
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Erro!',
                    text: 'Não foi possível atualizar o agendamento'
                });
            });
    }

    function validarFormularioEdicao() {
        const camposObrigatorios = [
            'edit_professor', 'edit_componente', 'edit_objeto',
            'edit_estudio', 'edit_data', 'edit_hora_inicio', 'edit_hora_fim'
        ];

        let formularioValido = true;

        camposObrigatorios.forEach(campo => {
            const elemento = document.getElementById(campo);
            const valorTratado = elemento.value.trim();

            if (!valorTratado) {
                elemento.classList.add('is-invalid');
                elemento.classList.remove('is-valid');
                formularioValido = false;
            } else {
                elemento.classList.remove('is-invalid');
                elemento.classList.add('is-valid');
            }
        });

        // Validações específicas
        const dataRegex = /^\d{2}\/\d{2}\/\d{4}$/;
        const horarioRegex = /^\d{2}:\d{2}$/;

        const dataInput = document.getElementById('edit_data');
        const horaInicioInput = document.getElementById('edit_hora_inicio');
        const horaFimInput = document.getElementById('edit_hora_fim');

        if (!dataRegex.test(dataInput.value)) {
            dataInput.classList.add('is-invalid');
            formularioValido = false;
        }

        if (!horarioRegex.test(horaInicioInput.value)) {
            horaInicioInput.classList.add('is-invalid');
            formularioValido = false;
        }

        if (!horarioRegex.test(horaFimInput.value)) {
            horaFimInput.classList.add('is-invalid');
            formularioValido = false;
        }

        // Validar se hora fim é posterior a hora início
        const [horaInicio, minInicio] = horaInicioInput.value.split(':').map(Number);
        const [horaFim, minFim] = horaFimInput.value.split(':').map(Number);

        if (horaFim < horaInicio || (horaFim === horaInicio && minFim <= minInicio)) {
            horaFimInput.classList.add('is-invalid');
            Swal.fire({
                icon: 'warning',
                title: 'Atenção!',
                text: 'A hora de término deve ser posterior à hora de início'
            });
            formularioValido = false;
        }

        return formularioValido;
    }

    function excluirAgendamento(id) {
        // Mostrar confirmação personalizada
        Swal.fire({
            title: 'Confirmar Exclusão',
            text: 'Tem certeza que deseja excluir este agendamento?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Enviar requisição de exclusão
                fetch('../pages/excluir_agendamento.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-CSRF-Token': document.getElementById('csrf_token').value
                        },
                        body: `id=${id}&csrf_token=${document.getElementById('csrf_token').value}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.sucesso) {
                            // Usar SweetAlert para feedback
                            Swal.fire(
                                'Excluído!',
                                data.mensagem,
                                'success'
                            );
                            // Recarregar agendamentos
                            carregarAgendamentos();
                        } else {
                            // Mostrar erro com SweetAlert
                            Swal.fire(
                                'Erro!',
                                data.mensagem,
                                'error'
                            );
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        Swal.fire(
                            'Erro!',
                            'Não foi possível excluir o agendamento.',
                            'error'
                        );
                    });
            }
        });
    }

    // Funções auxiliares
    function formatarData(dataString) {
        if (!dataString) return '';
        try {
            const data = new Date(dataString);
            return data.toLocaleDateString('pt-BR');
        } catch (e) {
            console.error('Erro ao formatar data:', e);
            return dataString;
        }
    }

    function formatarStatus(status) {
        const statusMap = {
            'no-horario': '<span class="badge bg-success">No horário</span>',
            'gravando': '<span class="badge bg-info">Gravando</span>',
            'atrasado': '<span class="badge bg-warning">Atrasado</span>',
            'cancelado': '<span class="badge bg-danger">Cancelado</span>'
        };
        return statusMap[status] || '<span class="badge bg-secondary">' + (status || 'Indefinido') + '</span>';
    }

    function mostrarAlerta(mensagem, tipo = 'info') {
        criarContainerAlertas();
        const alertContainer = document.getElementById('alertContainer');

        if (!alertContainer) {
            console.error('Container de alertas não encontrado mesmo após tentativa de criação');
            alert(mensagem);
            return;
        }

        alertContainer.innerHTML = `
            <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
                ${mensagem}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        `;

        // Rolagem automática para o alerta
        alertContainer.scrollIntoView({
            behavior: 'smooth'
        });
    }

    // Validações de formulário mais robustas
    function validarFormulario() {
        const camposObrigatorios = [
            'professor', 'componente', 'objeto', 'estudio', 'data', 'hora_inicio', 'hora_fim'
        ];

        let formularioValido = true;

        camposObrigatorios.forEach(campo => {
            const elemento = document.getElementById(campo);
            if (!elemento) {
                console.error(`Elemento ${campo} não encontrado`);
                return;
            }

            const valorTratado = elemento.value.trim();

            if (!valorTratado) {
                elemento.classList.add('is-invalid');
                elemento.classList.remove('is-valid');
                formularioValido = false;
            } else {
                elemento.classList.remove('is-invalid');
                elemento.classList.add('is-valid');
            }
        });

        // Validações específicas
        const dataRegex = /^\d{2}\/\d{2}\/\d{4}$/;
        const horarioRegex = /^\d{2}:\d{2}$/;

        const dataInput = document.getElementById('data');
        const horaInicioInput = document.getElementById('hora_inicio');
        const horaFimInput = document.getElementById('hora_fim');

        if (!dataInput || !horaInicioInput || !horaFimInput) {
            console.error('Campos de data ou horário não encontrados');
            formularioValido = false;
            return formularioValido;
        }

        if (!dataRegex.test(dataInput.value)) {
            dataInput.classList.add('is-invalid');
            formularioValido = false;
        }

        if (!horarioRegex.test(horaInicioInput.value)) {
            horaInicioInput.classList.add('is-invalid');
            formularioValido = false;
        }

        if (!horarioRegex.test(horaFimInput.value)) {
            horaFimInput.classList.add('is-invalid');
            formularioValido = false;
        }

        // Validar se hora fim é maior que hora início
        if (formularioValido) {
            const inicio = horaInicioInput.value;
            const fim = horaFimInput.value;

            if (inicio >= fim) {
                horaFimInput.classList.add('is-invalid');
                mostrarAlerta('A hora de término deve ser posterior à hora de início', 'warning');
                formularioValido = false;
            }
        }

        if (!formularioValido) {
            mostrarAlerta('Por favor, preencha todos os campos corretamente', 'warning');
        }

        return formularioValido;
    }

    // Inicializar página
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM carregado, inicializando...');

        // Criar container de alertas
        criarContainerAlertas();

        // Carregar agendamentos na tabela
        carregarAgendamentos();

        // Configurar seletor de registros por página
        document.getElementById('registros-por-pagina').addEventListener('change', function() {
            registrosPorPagina = parseInt(this.value);
            exibirPagina(1); // Voltar para a primeira página
        });

        // Inicializar máscaras para data e hora
        if (typeof $.fn.inputmask !== 'undefined') {
            $('#data').inputmask('99/99/9999', {
                placeholder: 'dd/mm/aaaa',
                showMaskOnHover: false
            });

            // Máscaras para os campos de hora início e fim
            $('#hora_inicio, #hora_fim').inputmask('99:99', {
                placeholder: 'hh:mm',
                showMaskOnHover: false
            });
        } else {
            console.warn('Inputmask não encontrado. Máscaras não aplicadas.');
        }

        // Inicializar tooltips
        if (typeof bootstrap !== 'undefined' && typeof bootstrap.Tooltip !== 'undefined') {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
        } else {
            console.warn('Bootstrap Tooltip não encontrado.');
        }

        // Manipular o botão Salvar Agendamento
        const btnSalvar = document.getElementById('btnSalvarAgendamento');
        if (btnSalvar) {
            btnSalvar.addEventListener('click', function() {
                console.log('Botão Salvar clicado');

                if (validarFormulario()) {
                    const form = document.getElementById('formNovoAgendamento');
                    const formData = new FormData(form);

                    // Debug
                    console.log('Dados do formulário:');
                    for (let pair of formData.entries()) {
                        console.log(pair[0] + ': ' + pair[1]);
                    }

                    // Enviar formulário via AJAX com jQuery
                    $.ajax({
                        url: '../pages/salvar_agendamento.php',
                        method: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            console.log('Resposta do servidor:', response);
                            if (response.sucesso) {
                                mostrarAlerta(response.mensagem, 'success');

                                // Fechar modal e recarregar agendamentos
                                var modalElement = document.getElementById(
                                    'novoAgendamentoModal');
                                if (modalElement) {
                                    var modal = bootstrap.Modal.getInstance(modalElement);
                                    if (modal) {
                                        modal.hide();
                                    } else {
                                        console.warn('Instância do modal não encontrada');
                                        $(modalElement).modal('hide');
                                    }
                                } else {
                                    console.error('Elemento modal não encontrado');
                                }

                                // Limpar formulário
                                form.reset();

                                // Recarregar dados
                                setTimeout(() => {
                                    console.log('Recarregando agendamentos...');
                                    carregarAgendamentos();
                                }, 1000);
                            } else {
                                mostrarAlerta(response.mensagem ||
                                    'Erro ao salvar agendamento', 'warning');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Erro na requisição:', xhr.responseText);
                            try {
                                const resposta = JSON.parse(xhr.responseText);
                                mostrarAlerta(resposta.mensagem ||
                                    'Erro ao salvar agendamento', 'danger');
                            } catch (e) {
                                mostrarAlerta('Erro ao processar requisição: ' + error,
                                    'danger');
                            }
                        }
                    });
                }
            });
        } else {
            console.error('Botão Salvar Agendamento não encontrado');
        }

        // Adicionar sugestão de horário fim baseado no horário de início
        const horaInicio = document.getElementById('hora_inicio');
        const horaFim = document.getElementById('hora_fim');

        if (horaInicio && horaFim) {
            horaInicio.addEventListener('change', function() {
                const inicio = horaInicio.value;
                if (inicio && /^\d{2}:\d{2}$/.test(inicio)) {
                    // Separar horas e minutos
                    let [horas, minutos] = inicio.split(':').map(Number);

                    // Adicionar 1 hora para horário padrão de término
                    horas = (horas + 1) % 24;

                    // Formatar hora de término
                    const fim = `${String(horas).padStart(2, '0')}:${String(minutos).padStart(2, '0')}`;

                    // Preencher apenas se o campo de fim estiver vazio
                    if (!horaFim.value) {
                        horaFim.value = fim;
                        $(horaFim).trigger('input'); // Acionar máscara se existir
                    }
                }
            });
        }
    });
    </script>
</body>

</html>