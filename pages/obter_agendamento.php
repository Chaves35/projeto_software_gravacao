<?php
session_start();
require_once('../config/config.php');

// Configurar cabeçalho JSON
header('Content-Type: application/json; charset=utf-8');

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'Usuário não autenticado.'
    ]);
    exit;
}

// Validar ID do agendamento
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'ID de agendamento inválido.'
    ]);
    exit;
}

try {
    // Buscar detalhes do agendamento
    $stmt = mysqli_prepare($conexao, "
        SELECT * FROM estudios 
        WHERE id = ?
    ");
    
    if (!$stmt) {
        throw new Exception('Erro ao preparar consulta: ' . mysqli_error($conexao));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Erro ao executar consulta: ' . mysqli_stmt_error($stmt));
    }
    
    $resultado = mysqli_stmt_get_result($stmt);
    $agendamento = mysqli_fetch_assoc($resultado);

    if (!$agendamento) {
        http_response_code(404);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Agendamento não encontrado.'
        ]);
        exit;
    }

    // Formatar data para exibição
    $agendamento['data_formatada'] = date('d/m/Y', strtotime($agendamento['data']));

    mysqli_stmt_close($stmt);
    
    echo json_encode([
        'sucesso' => true,
        'dados' => $agendamento
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => $e->getMessage()
    ]);
}

// Fechar conexão
if (isset($conexao)) {
    mysqli_close($conexao);
}