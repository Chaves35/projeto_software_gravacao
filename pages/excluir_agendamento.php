<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Definir cabeçalho de resposta
header('Content-Type: application/json; charset=utf-8');

// Verificação de autenticação
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'Usuário não autenticado.'
    ]);
    exit;
}

// Verificação de nível de acesso
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin' && $nivel_acesso !== 'usuario') {
    http_response_code(403);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'Você não tem permissão para excluir agendamentos.'
    ]);
    exit;
}

// Validação do ID do agendamento
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'ID de agendamento inválido.'
    ]);
    exit;
}

try {
    // Iniciar transação
    mysqli_begin_transaction($conexao);

    // Buscar detalhes do agendamento antes de excluir
    $stmt_busca = mysqli_prepare($conexao, "
        SELECT professor, componente_curricular, data, hora_inicio, hora_fim 
        FROM estudios 
        WHERE id = ?
    ");
    mysqli_stmt_bind_param($stmt_busca, "i", $id);
    mysqli_stmt_execute($stmt_busca);
    $resultado_busca = mysqli_stmt_get_result($stmt_busca);
    $agendamento = mysqli_fetch_assoc($resultado_busca);

    if (!$agendamento) {
        throw new Exception('Agendamento não encontrado.');
    }

    // Preparar statement para exclusão
    $stmt_delete = mysqli_prepare($conexao, "DELETE FROM estudios WHERE id = ?");
    mysqli_stmt_bind_param($stmt_delete, "i", $id);
    
    if (!mysqli_stmt_execute($stmt_delete)) {
        throw new Exception('Erro ao excluir agendamento: ' . mysqli_error($conexao));
    }

    // Registrar log de exclusão com detalhes
    $log_detalhes = sprintf(
        "Agendamento excluído - Professor: %s, Componente: %s, Data: %s, Horário: %s-%s", 
        $agendamento['professor'], 
        $agendamento['componente_curricular'], 
        $agendamento['data'], 
        $agendamento['hora_inicio'], 
        $agendamento['hora_fim']
    );

    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'EXCLUIR_AGENDAMENTO', 
        $log_detalhes
    );

    // Confirmar transação
    mysqli_commit($conexao);

    // Resposta de sucesso
    echo json_encode([
        'sucesso' => true, 
        'mensagem' => 'Agendamento excluído com sucesso.'
    ]);

} catch (Exception $e) {
    // Reverter transação em caso de erro
    mysqli_rollback($conexao);

    // Registrar erro
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'ERRO_EXCLUIR_AGENDAMENTO', 
        $e->getMessage()
    );

    // Resposta de erro
    http_response_code(500);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => $e->getMessage()
    ]);
}

mysqli_close($conexao);
exit;