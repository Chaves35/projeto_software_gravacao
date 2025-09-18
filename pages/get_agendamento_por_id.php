<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Resposta padrão
$response = [
    'status' => 'error',
    'message' => 'Erro desconhecido'
];

// Verifica se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    $response['message'] = 'Usuário não autenticado';
    http_response_code(401);
    echo json_encode($response);
    exit();
}

// Verifica nivel de acesso
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin' && $nivel_acesso !== 'usuario') {
    $response['message'] = 'Acesso negado';
    http_response_code(403);
    echo json_encode($response);
    exit();
}

try {
    // Valida e sanitiza o ID
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$id) {
        throw new Exception('ID de agendamento inválido');
    }

    // Prepara statement para buscar agendamento
    $stmt = mysqli_prepare($conexao, "
        SELECT 
            e.id, 
            e.estudio_id,
            e.professor, 
            e.componente_curricular, 
            e.objeto_conhecimento,
            e.data, 
            e.hora_inicio, 
            e.hora_fim, 
            e.status 
        FROM estudios e
        WHERE e.id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    
    // Busca o agendamento
    $agendamento = mysqli_fetch_assoc($resultado);

    if (!$agendamento) {
        throw new Exception('Agendamento não encontrado');
    }

    // Sanitiza dados
    $agendamento = array_map('htmlspecialchars', $agendamento);

    // Registra log de consulta bem-sucedida
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'CONSULTA_AGENDAMENTO_POR_ID', 
        "Buscou detalhes do agendamento ID: {$id}"
    );

    // Retorna dados
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'data' => $agendamento
    ]);

} catch (Exception $e) {
    // Log de erro
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'ERRO_CONSULTA_AGENDAMENTO_POR_ID', 
        $e->getMessage()
    );

    // Retorna erro em JSON
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

// Fecha statement e conexão
if (isset($stmt)) mysqli_stmt_close($stmt);
mysqli_close($conexao);
exit();
?>