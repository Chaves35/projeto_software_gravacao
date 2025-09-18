<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Configurar cabeçalho JSON
header('Content-Type: application/json; charset=utf-8');

// Resposta padrão
$response = [
    'sucesso' => false,
    'mensagem' => 'Erro desconhecido'
];

// Verifica se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    $response['mensagem'] = 'Usuário não autenticado';
    echo json_encode($response);
    exit();
}

// Verifica nível de acesso
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin' && $nivel_acesso !== 'usuario') {
    http_response_code(403);
    $response['mensagem'] = 'Acesso negado';
    echo json_encode($response);
    exit();
}

try {
    // Verificar se é POST ou JSON
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);
    
    // Log dos dados recebidos para debug
    error_log('Método: ' . $_SERVER['REQUEST_METHOD']);
    error_log('Input JSON: ' . $inputJSON);
    
    if ($input !== null) {
        // Se for JSON
        $id = $input['id'] ?? null;
        $estudio_id = $input['estudio'] ?? null;
        $professor = $input['professor'] ?? '';
        $componente_curricular = $input['componente'] ?? '';
        $objeto_conhecimento = $input['objeto'] ?? '';
        $data = $input['data'] ?? '';
        $hora_inicio = $input['hora_inicio'] ?? '';
        $hora_fim = $input['hora_fim'] ?? '';
        $status = $input['status'] ?? 'no-horario';
    } else {
        // Se for POST tradicional
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $estudio_id = filter_input(INPUT_POST, 'estudio', FILTER_VALIDATE_INT);
        $professor = $_POST['professor'] ?? '';
        $componente_curricular = $_POST['componente'] ?? '';
        $objeto_conhecimento = $_POST['objeto'] ?? '';
        $data = $_POST['data'] ?? '';
        $hora_inicio = $_POST['hora_inicio'] ?? '';
        $hora_fim = $_POST['hora_fim'] ?? '';
        $status = $_POST['status'] ?? 'no-horario';
    }
    
    // Garantir que ID e estudio_id sejam inteiros
    $id = intval($id);
    $estudio_id = intval($estudio_id);
    
    // Sanitizar entradas
    $professor = htmlspecialchars(strip_tags($professor), ENT_QUOTES, 'UTF-8');
    $componente_curricular = htmlspecialchars(strip_tags($componente_curricular), ENT_QUOTES, 'UTF-8');
    $objeto_conhecimento = htmlspecialchars(strip_tags($objeto_conhecimento), ENT_QUOTES, 'UTF-8');
    
    // Validações de campos obrigatórios e formato
    $erros = [];
    if (!$id) $erros[] = 'ID do agendamento inválido';
    if (!$estudio_id) $erros[] = 'Estúdio inválido';
    if (empty($professor)) $erros[] = 'Professor não informado';
    if (empty($componente_curricular)) $erros[] = 'Componente curricular não informado';
    if (empty($data)) $erros[] = 'Data inválida';
    if (empty($hora_inicio) || empty($hora_fim)) $erros[] = 'Horário inválido';

    if (!empty($erros)) {
        throw new Exception(implode('; ', $erros));
    }
    
    // Converter data de dd/mm/yyyy para yyyy-mm-dd
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $data, $matches)) {
        $data_formatada = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
    } else if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        $data_formatada = $data;
    } else {
        throw new Exception("Formato de data inválido: " . $data);
    }

    // Verificar se o agendamento existe
    $stmt_verificar = mysqli_prepare($conexao, 
        "SELECT id FROM estudios WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt_verificar, "i", $id);
    mysqli_stmt_execute($stmt_verificar);
    $result_verificar = mysqli_stmt_get_result($stmt_verificar);

    if (mysqli_num_rows($result_verificar) == 0) {
        http_response_code(404);
        throw new Exception('Agendamento não encontrado');
    }

    // Validação adicional de conflito de horário
    $stmt_conflito = mysqli_prepare($conexao, 
        "SELECT id FROM estudios 
         WHERE estudio_id = ? 
         AND data = ? 
         AND id != ?
         AND (
            (hora_inicio <= ? AND hora_fim > ?) OR 
            (hora_inicio < ? AND hora_fim >= ?) OR
            (hora_inicio >= ? AND hora_fim <= ?)
         )
         AND status != 'cancelado'"
    );

    mysqli_stmt_bind_param(
        $stmt_conflito, 
        "ississsss", 
        $estudio_id, 
        $data_formatada, 
        $id,
        $hora_inicio, $hora_inicio,
        $hora_fim, $hora_fim,
        $hora_inicio, $hora_fim
    );

    mysqli_stmt_execute($stmt_conflito);
    $result_conflito = mysqli_stmt_get_result($stmt_conflito);

    if (mysqli_num_rows($result_conflito) > 0) {
        http_response_code(409);
        throw new Exception('Já existe um agendamento neste horário para este estúdio');
    }

    // Preparar statement para atualização
    $stmt = mysqli_prepare($conexao, 
        "UPDATE estudios SET 
            estudio_id = ?, 
            professor = ?, 
            componente_curricular = ?, 
            objeto_conhecimento = ?, 
            data = ?, 
            hora_inicio = ?, 
            hora_fim = ?, 
            status = ?
        WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt, 
        "isssssssi", 
        $estudio_id, 
        $professor, 
        $componente_curricular, 
        $objeto_conhecimento, 
        $data_formatada, 
        $hora_inicio, 
        $hora_fim, 
        $status,
        $id
    );

    // Executa a atualização
    if (mysqli_stmt_execute($stmt)) {
        // Registra log de atualização de agendamento
        registrarLog(
            $conexao, 
            $_SESSION['usuario_id'], 
            'ATUALIZAR_AGENDAMENTO', 
            "Agendamento atualizado - ID: {$id}, Professor: {$professor}", 
            'estudios', 
            $id
        );

        $response = [
            'sucesso' => true, 
            'mensagem' => 'Agendamento atualizado com sucesso',
            'id' => $id
        ];
    } else {
        throw new Exception("Erro ao atualizar agendamento: " . mysqli_stmt_error($stmt));
    }

} catch (Exception $e) {
    // Registra log de erro
    if (isset($_SESSION['usuario_id'])) {
        registrarLog(
            $conexao, 
            $_SESSION['usuario_id'], 
            'ERRO_ATUALIZAR_AGENDAMENTO', 
            $e->getMessage()
        );
    }

    // Define código HTTP apropriado se ainda não definido
    if (http_response_code() === 200) {
        http_response_code(500);
    }

    $response = [
        'sucesso' => false, 
        'mensagem' => $e->getMessage()
    ];
}

// Retorna resposta
echo json_encode($response);

// Fecha conexões
if (isset($stmt_verificar)) mysqli_stmt_close($stmt_verificar);
if (isset($stmt_conflito)) mysqli_stmt_close($stmt_conflito);
if (isset($stmt)) mysqli_stmt_close($stmt);
if (isset($conexao)) mysqli_close($conexao);