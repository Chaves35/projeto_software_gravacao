<?php
/**
 * listar_agendamentos.php - Endpoint para listar agendamentos
 * 
 * PHP 8.1 ou superior
 */

session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Resposta padrão em formato JSON
header('Content-Type: application/json');

// Mapeamento de estúdios
$estudios_nomes = [
    1 => 'Estúdio 01 - Gravação de Aulas',
    2 => 'Estúdio 02 - Lives - CEL',
    3 => 'Estúdio 03 - Gravação de Aulas',
    4 => 'Estúdio 04 - Podcast e Entrevistas'
];

// Função auxiliar para enviar resposta e encerrar
function enviarResposta($statusCode, $status, $mensagem, $dados = []) {
    http_response_code($statusCode);
    $resposta = [
        'status' => $status,
        'message' => $mensagem
    ];
    
    if (!empty($dados)) {
        $resposta['data'] = $dados;
    }
    
    echo json_encode($resposta, JSON_UNESCAPED_UNICODE);
    
    // Fechar conexões com o banco de dados se existirem
    global $conexao, $stmt;
    if (isset($stmt)) mysqli_stmt_close($stmt);
    if (isset($conexao)) mysqli_close($conexao);
    
    exit();
}

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    enviarResposta(401, 'error', 'Usuário não autenticado.');
}

// Verificar nível de acesso
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
$usuario_id = $_SESSION['usuario_id'];

try {
    // Determinar condições de filtro com base no nível de acesso
    $condicoes = [];
    $params = [];
    $tipos_params = "";
    
    // Se não for admin, mostrar apenas próprios agendamentos
    if ($nivel_acesso !== 'admin') {
        $condicoes[] = "usuario_cadastro = ?";
        $params[] = $usuario_id;
        $tipos_params .= "i";
    }
    
    // Opção de filtrar por status se fornecido na query
    if (isset($_GET['status']) && !empty($_GET['status'])) {
        $status = $_GET['status'];
        $condicoes[] = "status = ?";
        $params[] = $status;
        $tipos_params .= "s";
    }
    
    // Opção de filtrar por estúdio
    if (isset($_GET['estudio']) && !empty($_GET['estudio'])) {
        $estudio = filter_var($_GET['estudio'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4]
        ]);
        
        if ($estudio !== false) {
            $condicoes[] = "estudio_id = ?";
            $params[] = $estudio;
            $tipos_params .= "i";
        }
    }
    
    // Montar cláusula WHERE
    $where_clause = $condicoes ? " WHERE " . implode(" AND ", $condicoes) : "";
    
    // Consulta principal com limite e ordenação
    $pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
    $por_pagina = isset($_GET['por_pagina']) ? max(1, intval($_GET['por_pagina'])) : 10;
    $offset = ($pagina - 1) * $por_pagina;
    
    $sql = "SELECT * FROM estudios" . $where_clause . 
           " ORDER BY data DESC, hora_inicio ASC" .
           " LIMIT ? OFFSET ?";
    
    // Adicionar parâmetros de paginação
    $tipos_params .= "ii";
    $params[] = $por_pagina;
    $params[] = $offset;
    
    $stmt = mysqli_prepare($conexao, $sql);
    
    // Bind parameters
    mysqli_stmt_bind_param($stmt, $tipos_params, ...$params);
    
    // Executar consulta
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Erro ao executar consulta: " . mysqli_error($conexao));
    }
    
    $resultado = mysqli_stmt_get_result($stmt);
    $agendamentos = [];
    
    // Formatar resultados
    while ($row = mysqli_fetch_assoc($resultado)) {
        // Determinar permissões de edição e cancelamento
        $pode_editar = false;
        $pode_cancelar = false;
        
        // Lógica de permissões
        if ($nivel_acesso === 'admin') {
            $pode_editar = $row['status'] !== 'cancelado';
            $pode_cancelar = $pode_editar;
        } elseif ($nivel_acesso === 'usuario' && $row['usuario_cadastro'] == $usuario_id) {
            if ($row['status'] === 'no-horario') {
                $data_agendamento = new DateTime($row['data'] . ' ' . $row['hora_inicio']);
                $agora = new DateTime();
                
                if ($data_agendamento > $agora) {
                    $pode_editar = true;
                    $pode_cancelar = true;
                }
            }
        }
        
        // Enriquecer dados do agendamento
        $row['pode_editar'] = $pode_editar;
        $row['pode_cancelar'] = $pode_cancelar;
        
        // Formatações
        $data_obj = DateTime::createFromFormat('Y-m-d', $row['data']);
        $row['data_formatada'] = $data_obj ? $data_obj->format('d/m/Y') : $row['data'];
        
        // Nome do estúdio
        $row['estudio_nome'] = $estudios_nomes[$row['estudio_id']] ?? 'Estúdio Desconhecido';
        
        // Calcular duração
        $row['duracao'] = calcularDuracao($row['hora_inicio'], $row['hora_fim']);
        
        $agendamentos[] = $row;
    }
    
    // Contar total de registros para paginação
    $sql_total = "SELECT COUNT(*) as total FROM estudios" . $where_clause;
    $stmt_total = mysqli_prepare($conexao, $sql_total);
    
    // Remover os dois últimos parâmetros de paginação
    $params_total = array_slice($params, 0, -2);
    
    if (!empty($params_total)) {
        $tipos_params_total = substr($tipos_params, 0, -2);
        mysqli_stmt_bind_param($stmt_total, $tipos_params_total, ...$params_total);
    }
    
    mysqli_stmt_execute($stmt_total);
    $resultado_total = mysqli_stmt_get_result($stmt_total);
    $total_registros = mysqli_fetch_assoc($resultado_total)['total'];
    
    // Registrar log de consulta
    registrarLog(
        $conexao, 
        $usuario_id, 
        'LISTAR_AGENDAMENTOS', 
        'Consulta de agendamentos. ' . 
        "Página: $pagina, Registros: " . count($agendamentos) . ", Total: $total_registros"
    );
    
    // Retornar resultados
    enviarResposta(200, 'success', 'Agendamentos listados com sucesso', [
        'total' => $total_registros,
        'pagina_atual' => $pagina,
        'por_pagina' => $por_pagina,
        'total_paginas' => ceil($total_registros / $por_pagina),
        'agendamentos' => $agendamentos
    ]);
    
} catch (Exception $e) {
    // Registrar erro
    registrarLog(
        $conexao, 
        $usuario_id ?? 0, 
        'ERRO_LISTAR_AGENDAMENTOS', 
        $e->getMessage()
    );
    
    // Retornar mensagem de erro
    enviarResposta(500, 'error', 'Erro ao listar agendamentos: ' . $e->getMessage());
}

// Função para calcular duração
function calcularDuracao($hora_inicio, $hora_fim) {
    $inicio = new DateTime($hora_inicio);
    $fim = new DateTime($hora_fim);
    $intervalo = $inicio->diff($fim);
    
    return sprintf(
        '%d hora(s) e %d minuto(s)', 
        $intervalo->h, 
        $intervalo->i
    );
}