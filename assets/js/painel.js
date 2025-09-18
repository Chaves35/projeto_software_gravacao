$(document).ready(function() {
    // Verifica se está na página inicial
    var paginaAtual = window.location.pathname;
    var isIndex = paginaAtual.endsWith('/index.php') || paginaAtual === '/';

    if (isIndex) {
        console.log("Carregando agendamentos na página inicial");
        
        $.ajax({
            url: '/Projeto_Software_Gravacao/pages/get_agendamentos.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log("Resposta de agendamentos:", response);
                
                if (response.status === 'success' && response.data.length > 0) {
                    var data = response.data;
                    var carouselContainer = $('.studio-carousel');
                    
                    // Limpar carousel existente
                    carouselContainer.empty();

                    // Agrupar agendamentos por estúdio
                    var agendamentosPorEstudio = {};
                    data.forEach(function(agendamento) {
                        if (!agendamentosPorEstudio[agendamento.estudio]) {
                            agendamentosPorEstudio[agendamento.estudio] = [];
                        }
                        agendamentosPorEstudio[agendamento.estudio].push(agendamento);
                    });

                    // Criar painéis para cada estúdio
                    Object.keys(agendamentosPorEstudio).forEach(function(estudio) {
                        var agendamentosEstudio = agendamentosPorEstudio[estudio];
                        
                        var painelHtml = `
                            <div class="studio-panel">
                                <h3 class="studio-title">Estúdio ${estudio}</h3>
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
                                        ${agendamentosEstudio.map(function(agendamento) {
                                            var statusClass = '';
                                            var statusLabel = '';
                                            
                                            switch(agendamento.status) {
                                                case 'no-horario':
                                                    statusClass = 'badge badge-success';
                                                    statusLabel = 'No horário';
                                                    break;
                                                case 'gravando':
                                                    statusClass = 'badge badge-info';
                                                    statusLabel = 'Gravando';
                                                    break;
                                                case 'atrasado':
                                                    statusClass = 'badge badge-warning';
                                                    statusLabel = 'Atrasado';
                                                    break;
                                                case 'cancelado':
                                                    statusClass = 'badge badge-danger';
                                                    statusLabel = 'Cancelado';
                                                    break;
                                            }
                                            
                                            return `
                                                <tr>
                                                    <td>${agendamento.professor}</td>
                                                    <td>${agendamento.componente_curricular}</td>
                                                    <td>${agendamento.objeto_conhecimento}</td>
                                                    <td>${agendamento.estudio}</td>
                                                    <td>${agendamento.data}</td>
                                                    <td>${agendamento.hora_inicio} - ${agendamento.hora_fim}</td>
                                                    <td><span class="${statusClass}">${statusLabel}</span></td>
                                                </tr>
                                            `;
                                        }).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                        
                        carouselContainer.append(painelHtml);
                    });

                    // Reinicializar o carousel
                    $('.studio-carousel').owlCarousel({
                        loop: true,
                        margin: 10,
                        nav: false,
                        dots: false,
                        autoplay: true,
                        autoplayTimeout: 10000,
                        responsive: {
                            0: { items: 1 }
                        }
                    });
                } else {
                    console.log("Sem agendamentos para exibir");
                }
            },
            error: function(xhr, status, error) {
                console.error("Erro ao carregar agendamentos:", error);
            }
        });
    }
});