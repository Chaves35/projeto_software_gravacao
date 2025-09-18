<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Verificação de login e permissão
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Verifica nivel de acesso - apenas admin pode ver relatórios
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin') {
    header("Location: ../pages/painel-atualizacao.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Logs</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/painel.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Navbar topo -->
            <nav class="col-md-12 navbar navbar-dark bg-dark">
                <a class="navbar-brand" href="#">Relatório de Logs</a>
                <div class="navbar-nav">
                    <a class="nav-item nav-link" href="../pages/painel-atualizacao.php">Voltar ao Painel</a>
                    <a class="nav-item nav-link" href="../auth/logout.php">Sair</a>
                </div>
            </nav>

            <div class="col-md-12 mt-4">
                <div class="card">
                    <div class="card-header">Relatório de Logs</div>
                    <div class="card-body">
                        <!-- Filtros -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Data Inicial</label>
                                <input type="date" id="inputDataInicio" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label>Data Final</label>
                                <input type="date" id="inputDataFim" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label>Tipo de Ação</label>
                                <select id="selectTipoAcao" class="form-control">
                                    <option value="">Todos os Tipos</option>
                                    <option value="LOGIN">Login</option>
                                    <option value="LOGOUT">Logout</option>
                                    <option value="CRIAR_AGENDAMENTO">Criar Agendamento</option>
                                    <option value="ATUALIZAR_AGENDAMENTO">Atualizar Agendamento</option>
                                    <option value="ATUALIZAR_STATUS">Atualizar Status</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button id="btnFiltrarLogs" class="btn btn-primary mr-2">Filtrar</button>
                                <button id="btnLimparFiltros" class="btn btn-secondary">Limpar</button>
                            </div>
                        </div>

                        <!-- Tabela de Logs -->
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Usuário</th>
                                        <th>Ação</th>
                                        <th>Detalhes</th>
                                        <th>Data</th>
                                        <th>IP</th>
                                    </tr>
                                </thead>
                                <tbody id="tabelaLogs"></tbody>
                            </table>
                        </div>

                        <!-- Paginação -->
                        <div class="row">
                            <div class="col-md-12">
                                <nav>
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item">
                                            <button id="btnPaginaAnterior" class="page-link">Anterior</button>
                                        </li>
                                        <li class="page-item disabled">
                                            <span class="page-link">
                                                Página <span id="paginaAtual">1</span> de 
                                                <span id="totalPaginas">1</span>
                                            </span>
                                        </li>
                                        <li class="page-item">
                                            <button id="btnProximaPagina" class="page-link">Próxima</button>
                                        </li>
                                    </ul>
                                </nav>
                                <div class="text-center mt-2">
                                    <small class="text-muted">Total de registros: <span id="totalRegistros">0</span></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Token CSRF -->
    <input type="hidden" id="csrf_token" value="<?php echo bin2hex(random_bytes(32)); ?>">

    <!-- Scripts -->
    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/bootstrap.min.js"></script>