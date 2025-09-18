<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Verificar se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    registrarLog(
        $conexao, 
        0, 
        'ACESSO_NAO_AUTORIZADO', 
        'Tentativa de buscar agendamentos sem autenticação'
    );
    
    header("HTTP/1.1 401 Unauthorized");
    echo json_encode([
        'erro' => true,
        'mensagem' => 'Usuário não autenticado'
    ]);
    exit();
}

// Verifica nivel de acesso
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin' && $nivel_acesso !== 'usuario') {
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'ACESSO_NEGADO', 
        'Tentativa de buscar agendamentos com nível de permissão inválido'
    );
    
    header("HTTP/1.1 403 Forbidden");
    echo json_encode([
        'erro' => true,
        'mensagem' => 'Acesso negado'
    ]);
    exit();
}

// Parâmetros de paginação
$pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$registrosPorPagina = isset($_GET['registros']) ? intval($_GET['registros']) : 10;
$offset = ($pagina - 1) * $registrosPorPagina;

try {
    // Consulta para obter total de registros
    $stmt_total = mysqli_prepare($conexao, "
        SELECT COUNT(*) AS total 
        FROM estudios e
        WHERE e.data >= CURRENT_DATE
    ");
    mysqli_stmt_execute($stmt_total);
    $result_total = mysqli_stmt_get_result($stmt_total);
    $total_registros = mysqli_fetch_assoc($result_total)['total'];
    mysqli_stmt_close($stmt_total);

    // Prepara a consulta usando prepared statement
    $stmt = mysqli_prepare($conexao, "
        SELECT 
            e.id, 
            e.professor, 
            e.componente_curricular, 
            e.objeto_conhecimento,
            te.nome AS estudio, 
            e.estudio_id,
            e.data, 
            e.hora_inicio, 
            e.hora_fim, 
            e.status,
            DATE_FORMAT(e.data, '%d/%m/%Y') AS data_formatada
        FROM estudios e
        JOIN tipoestudio te ON e.estudio_id = te.id
        WHERE e.data >= CURRENT_DATE
        ORDER BY e.data ASC, e.hora_inicio ASC
        LIMIT ? OFFSET ?
    ");

    // Vincular parâmetros
    mysqli_stmt_bind_param($stmt, "ii", $registrosPorPagina, $offset);

    // Executar a consulta
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Erro ao executar consulta: " . mysqli_stmt_error($stmt));
    }

    // Obter resultados
    $resultado = mysqli_stmt_get_result($stmt);

    // Armazenar resultados
    $agendamentos = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $agendamentos[] = $linha;
    }

    // Fechar statement
    mysqli_stmt_close($stmt);

    // Registrar log de consulta
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'CONSULTA_AGENDAMENTOS', 
        "Busca de agendamentos realizada. Total: $total_registros registros, Página: $pagina"
    );

    // Retornar como JSON
    header('Content-Type: application/json');
    echo json_encode([
        'total' => $total_registros,
        'pagina_atual' => $pagina,
        'total_paginas' => ceil($total_registros / $registrosPorPagina),
        'agendamentos' => $agendamentos
    ]);

} catch (Exception $e) {
    // Log de erro
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'ERRO_CONSULTA_AGENDAMENTOS', 
        "Erro: " . $e->getMessage()
    );

    // Retorna erro em JSON
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: application/json');
    echo json_encode([
        'erro' => true,
        'mensagem' => 'Erro interno do servidor',
        'detalhes' => $e->getMessage()
    ]);
}

// Fecha conexão
mysqli_close($conexao);
exit();