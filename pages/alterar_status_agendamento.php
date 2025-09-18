<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Configurar cabeçalho JSON
header('Content-Type: application/json; charset=utf-8');

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'Usuário não autenticado'
    ]);
    exit;
}

// Verificar nível de acesso
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin') {
    http_response_code(403);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'Apenas administradores podem alterar status'
    ]);
    exit;
}

try {
    // Receber dados JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validar entrada
    $id = $input['id'] ?? null;
    $novo_status = $input['status'] ?? null;

    // Lista de status válidos
    $status_validos = [
        'no-horario', 
        'gravando', 
        'atrasado', 
        'cancelado', 
        'concluido'
    ];

    if (!$id || !$novo_status) {
        throw new Exception('ID ou status não informados');
    }

    if (!in_array($novo_status, $status_validos)) {
        throw new Exception('Status inválido');
    }

    // Preparar statement de atualização
    $stmt = mysqli_prepare($conexao, 
        "UPDATE estudios 
        SET status = ?, 
        usuario_atualizacao = ? 
        WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt, 
        "sii", 
        $novo_status, 
        $_SESSION['usuario_id'], 
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Erro ao atualizar status: " . mysqli_error($conexao));
    }

    // Registrar log da alteração
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'ALTERAR_STATUS_AGENDAMENTO', 
        "Status do agendamento ID $id alterado para $novo_status"
    );

    // Resposta de sucesso
    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Status atualizado com sucesso'
    ]);

} catch (Exception $e) {
    // Registrar erro
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'] ?? 0, 
        'ERRO_ALTERAR_STATUS', 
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