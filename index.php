<?php
session_start();
require_once('config/config.php');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gerenciamento de Estúdios - CEMEAC</title>

    <!-- CSS do Bootstrap -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">

    <!-- CSS do Owl Carousel -->
    <link rel="stylesheet" href="assets/css/owl.carousel.min.css">
    <link rel="stylesheet" href="assets/css/owl.theme.default.css">
    <link rel="shortcut icon" href="assets/img/favicon.png" type="image/x-icon">

    <!-- CSS Personalizado -->
    <link rel="stylesheet" href="assets/css/painel.css">
</head>

<body>
    <!-- Barra de Navegação alternativa -->
    <!-- Solução com flexbox explícito -->
    <!-- Solução com flexbox explícito - Corrigida com margens -->
    <nav class="navbar navbar-dark" style="background-color: #000000;">
        <div
            style="display: flex; width: 100%; padding: 0.5rem 1rem; align-items: center; justify-content: space-between; border-bottom: 2px solid #ff7700;">
            <a class="navbar-brand" style="color: #ff7700; font-weight: bold; margin: 0;">
                Gestão de Estúdios - CEMEAC
            </a>

            <!-- Adicionado padding-right para evitar corte -->
            <div style="padding-right: 30px;">
                <?php if(!isset($_SESSION['usuario_id'])): ?>
                <a href="auth/login.php" class="btn btn-primary">Login</a>
                <?php else: ?>
                <a href="pages/painel-atualizacao.php" class="btn btn-success" style="margin-right: 10px;">Painel</a>
                <a href="auth/logout.php" class="btn btn-danger">Sair</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Conteúdo Principal -->
    <div class="container-fluid mt-4">
        <div class="text-center-full">
            <h1>Sistema de Gerenciamento de Estúdios</h1>
            <p>Controle e acompanhamento em tempo real das gravações</p>
        </div>
    </div>

    <!-- CAROUSEL ESTUDIOS START -->
    <div class="container-fluid py-4">
        <div class="row px-0">
            <div class="col-12">
                <div class="owl-carousel studio-carousel">
                    <?php
                    // Obter data atual
                    $data_atual = date('Y-m-d');
                    
                    // Consulta para obter estúdios ativos
                    $sql_estudios = "SELECT id, nome FROM tipoestudio ORDER BY nome";
                    $result_estudios = mysqli_query($conexao, $sql_estudios);
                    
                    // Se não houver estúdios, mostrar pelo menos um painel
                    if (mysqli_num_rows($result_estudios) == 0) {
                    ?>
                    <div class="studio-panel">
                        <h3 class="studio-title">Sem Estúdios Cadastrados</h3>
                        <div class="alert alert-info">
                            Não há estúdios cadastrados no sistema. Por favor, cadastre estúdios para visualizar os agendamentos.
                        </div>
                    </div>
                    <?php
                    }
                    
                    // Variável para controlar se pelo menos um estúdio tem agendamentos
                    $tem_agendamentos = false;
                    
                    while ($estudio = mysqli_fetch_assoc($result_estudios)) {
                        $estudio_id = $estudio['id'];
                        $estudio_nome = $estudio['nome'];
                        
                        // Consulta para obter agendamentos do estúdio na data atual ou posterior
                        $sql_agendamentos = "
                            SELECT 
                                e.id,
                                e.professor,
                                e.componente_curricular,
                                e.objeto_conhecimento,
                                te.nome AS nome_estudio,
                                e.data,
                                e.hora_inicio,
                                e.hora_fim,
                                e.status
                            FROM estudios e
                            JOIN tipoestudio te ON e.estudio_id = te.id
                            WHERE e.estudio_id = ? 
                            AND e.data >= ?
                            ORDER BY e.data ASC, e.hora_inicio ASC
                            LIMIT 10
                        ";
                        
                        $stmt = mysqli_prepare($conexao, $sql_agendamentos);
                        mysqli_stmt_bind_param($stmt, "is", $estudio_id, $data_atual);
                        mysqli_stmt_execute($stmt);
                        $result_agendamentos = mysqli_stmt_get_result($stmt);
                        
                        // Verifica se há agendamentos para o estúdio
                        if (mysqli_num_rows($result_agendamentos) > 0) {
                            $tem_agendamentos = true;
                    ?>
                        <!-- Painel de estúdio -->
                        <div class="studio-panel">
                            <h3 class="studio-title"><?php echo htmlspecialchars($estudio_nome); ?></h3>
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>PROFESSOR(A)</th>
                                        <th>COMPONENTE</th>
                                        <th>OBJETO DE CONHECIMENTO</th>
                                        <th>ESTÚDIO</th>
                                        <th>DATA</th>
                                        <th>HORÁRIO</th>
                                        <th>STATUS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($agendamento = mysqli_fetch_assoc($result_agendamentos)) { 
                                        // Define classe CSS baseada no status
                                        $status_class = 'badge badge-secondary';
                                        $status_label = 'Indefinido';
                                        
                                        switch ($agendamento['status']) {
                                            case 'no-horario':
                                                $status_class = 'badge badge-success';
                                                $status_label = 'No horário';
                                                break;
                                            case 'gravando':
                                                $status_class = 'badge badge-info';
                                                $status_label = 'Gravando';
                                                break;
                                            case 'atrasado':
                                                $status_class = 'badge badge-warning';
                                                $status_label = 'Atrasado';
                                                break;
                                            case 'cancelado':
                                                $status_class = 'badge badge-danger';
                                                $status_label = 'Cancelado';
                                                break;
                                        }
                                        
                                        // Formata data
                                        $data_formatada = date('d/m/Y', strtotime($agendamento['data']));
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($agendamento['professor']); ?></td>
                                        <td><?php echo htmlspecialchars($agendamento['componente_curricular']); ?></td>
                                        <td><?php echo htmlspecialchars($agendamento['objeto_conhecimento']); ?></td>
                                        <td><?php echo htmlspecialchars($agendamento['nome_estudio']); ?></td>
                                        <td><?php echo $data_formatada; ?></td>
                                        <td><?php echo htmlspecialchars($agendamento['hora_inicio'] . ' - ' . $agendamento['hora_fim']); ?></td>
                                        <td><span class="<?php echo $status_class; ?>"><?php echo $status_label; ?></span></td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php
                        }
                        mysqli_stmt_close($stmt);
                    }
                    
                    // Se nenhum estúdio tem agendamentos, mostrar mensagem
                    if (!$tem_agendamentos && mysqli_num_rows($result_estudios) > 0) {
                    ?>
                    <div class="studio-panel">
                        <h3 class="studio-title">Sem Agendamentos</h3>
                        <div class="alert alert-info">
                            Não há agendamentos futuros registrados no sistema.
                        </div>
                    </div>
                    <?php
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
    <!-- CAROUSEL ESTUDIOS END -->
    </div>

    <!-- Rodapé -->
    <footer>
        <div class="container-fluid text-center">
            <p>&copy; <?php echo date('Y'); ?> Sistema de Gerenciamento de Estúdios - CEMEAC</p>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/owl.carousel.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/painel.js"></script>

    <!-- Inicialização do Carousel -->
    <script>
    $(document).ready(function() {
        console.log("Documento pronto");
        console.log("jQuery versão: " + $.fn.jquery);
        console.log("Owl Carousel disponível: " + (typeof $.fn.owlCarousel === 'function'));

        try {
            $('.studio-carousel').owlCarousel({
                loop: true,
                margin: 10,
                nav: false,
                dots: false,
                autoplay: true,
                autoplayTimeout: 10000, // 10 segundos entre slides
                autoplayHoverPause: false,
                responsive: {
                    0: {
                        items: 1
                    }
                }
            });
            console.log("Carousel inicializado com sucesso");
        } catch (error) {
            console.error("Erro ao inicializar carousel:", error);
        }
    });
    </script>
</body>

</html>