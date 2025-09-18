<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Resposta padrão em formato JSON
header('Content-Type: application/json; charset=utf-8');

// Função auxiliar para enviar resposta e encerrar
function enviarResposta($statusCode, $status, $mensagem, $dados = []) {
    http_response_code($statusCode);
    $resposta = [
        'sucesso' => ($status === 'success'),
        'mensagem' => $mensagem
    ];
    
    if (!empty($dados)) {
        $resposta['dados'] = $dados;
    }
    
    echo json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    // Fechar conexões com o banco de dados se existirem
    global $conexao, $stmt, $stmt_conflito, $stmt_estudio;
    if (isset($stmt)) mysqli_stmt_close($stmt);
    if (isset($stmt_conflito)) mysqli_stmt_close($stmt_conflito);
    if (isset($stmt_estudio)) mysqli_stmt_close($stmt_estudio);
    if (isset($conexao)) mysqli_close($conexao);
    
    exit();
}

// Verificar método da requisição
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    enviarResposta(405, 'error', 'Método não permitido. Use POST.');
}

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    enviarResposta(401, 'error', 'Usuário não autenticado.');
}

// Verificar nível de acesso
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin' && $nivel_acesso !== 'usuario') {
    enviarResposta(403, 'error', 'Acesso negado para este nível de usuário.');
}

// Verificar CSRF token
$csrf_token = $_POST['csrf_token'] ?? '';
if (!$csrf_token || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    enviarResposta(403, 'error', 'Token de segurança inválido ou expirado.');
}

try {
    // Capturar dados do POST com tratamento robusto
    $dados_post = filter_input_array(INPUT_POST, [
        'estudio' => FILTER_VALIDATE_INT,
        'professor' => FILTER_SANITIZE_STRING,
        'componente' => FILTER_SANITIZE_STRING,
        'objeto' => FILTER_SANITIZE_STRING,
        'data' => FILTER_SANITIZE_STRING,
        'hora_inicio' => FILTER_SANITIZE_STRING,
        'hora_fim' => FILTER_SANITIZE_STRING
    ]);

    // Validação de campos obrigatórios
    $campos_obrigatorios = ['estudio', 'professor', 'componente', 'objeto', 'data', 'hora_inicio', 'hora_fim'];
    $erros = [];

    foreach ($campos_obrigatorios as $campo) {
        if (empty($dados_post[$campo])) {
            $erros[] = "O campo $campo é obrigatório";
        }
    }

    // Validação de estúdio
    $estudio_id = $dados_post['estudio'];
    if (!$estudio_id || $estudio_id < 1 || $estudio_id > 4) {
        $erros[] = 'Estúdio inválido';
    }

    // Validar existência do estúdio
    $stmt_estudio = mysqli_prepare($conexao, "SELECT id FROM tipoestudio WHERE id = ?");
    mysqli_stmt_bind_param($stmt_estudio, "i", $estudio_id);
    mysqli_stmt_execute($stmt_estudio);
    $result_estudio = mysqli_stmt_get_result($stmt_estudio);
    
    if (mysqli_num_rows($result_estudio) == 0) {
        $erros[] = 'Estúdio selecionado não existe';
    }

    // Formatação de data
    $data_input = $dados_post['data'];
    $data_formatada = null;
    
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $data_input, $matches)) {
        $data_formatada = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
    }
    
    // Validações adicionais de data e horário
    $hoje = new DateTime('today');
    $data_agendamento = DateTime::createFromFormat('Y-m-d', $data_formatada);
    
    if (!$data_agendamento || $data_agendamento < $hoje) {
        $erros[] = 'Data inválida ou no passado';
    }

    // Validação dos horários
    $hora_inicio = $dados_post['hora_inicio'];
    $hora_fim = $dados_post['hora_fim'];
    
    if (!preg_match('/^\d{2}:\d{2}$/', $hora_inicio)) {
        $erros[] = 'Formato de hora início inválido';
    }
    
    if (!preg_match('/^\d{2}:\d{2}$/', $hora_fim)) {
        $erros[] = 'Formato de hora fim inválido';
    }
    
    // Verificar se hora_fim é posterior a hora_inicio
    if ($hora_inicio >= $hora_fim) {
        $erros[] = 'A hora fim deve ser posterior à hora início';
    }

    // Se houver erros, retornar
    if (!empty($erros)) {
        enviarResposta(400, 'error', implode('; ', $erros));
    }

    // Verificar conflito de horário
    $stmt_conflito = mysqli_prepare($conexao, 
        "SELECT id FROM estudios 
         WHERE estudio_id = ? 
         AND data = ? 
         AND (
            (hora_inicio <= ? AND hora_fim > ?) OR 
            (hora_inicio < ? AND hora_fim >= ?) OR
            (hora_inicio >= ? AND hora_fim <= ?)
         )
         AND status NOT IN ('cancelado')"
    );
    
    mysqli_stmt_bind_param(
        $stmt_conflito, 
        "isssssss", 
        $estudio_id, 
        $data_formatada, 
        $hora_inicio, $hora_inicio,
        $hora_fim, $hora_fim,
        $hora_inicio, $hora_fim
    );
    
    mysqli_stmt_execute($stmt_conflito);
    $result_conflito = mysqli_stmt_get_result($stmt_conflito);
    
    if (mysqli_num_rows($result_conflito) > 0) {
        enviarResposta(409, 'error', 'Já existe um agendamento neste horário para este estúdio');
    }

    // Preparar dados para inserção
    $professor = $dados_post['professor'];
    $componente_curricular = $dados_post['componente'];
    $objeto_conhecimento = $dados_post['objeto'];
    $status = 'no-horario';

    // Inserir agendamento
    $stmt = mysqli_prepare($conexao, 
        "INSERT INTO estudios (
            estudio_id, 
            professor, 
            componente_curricular, 
            objeto_conhecimento, 
            data, 
            hora_inicio, 
            hora_fim, 
            status, 
            usuario_cadastro,
            data_cadastro
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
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
        $_SESSION['usuario_id']
    );
    
    // Executar a inserção
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Erro ao inserir agendamento: " . mysqli_stmt_error($stmt));
    }
    
    $novoAgendamentoId = mysqli_insert_id($conexao);
    
    // Buscar nome do estúdio
    $stmt_estudio_nome = mysqli_prepare($conexao, "SELECT nome FROM tipoestudio WHERE id = ?");
    mysqli_stmt_bind_param($stmt_estudio_nome, "i", $estudio_id);
    mysqli_stmt_execute($stmt_estudio_nome);
    $result_estudio_nome = mysqli_stmt_get_result($stmt_estudio_nome);
    $estudio_nome = mysqli_fetch_assoc($result_estudio_nome)['nome'] ?? 'Estúdio Desconhecido';
    mysqli_stmt_close($stmt_estudio_nome);
    
    // Registrar log
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'CRIAR_AGENDAMENTO', 
        "Agendamento criado - Estúdio: $estudio_nome, Professor: $professor, Data: $data_formatada, Horário: $hora_inicio-$hora_fim"
    );
    
    // Retornar sucesso
    enviarResposta(201, 'success', 'Agendamento criado com sucesso', [
        'id' => $novoAgendamentoId,
        'estudio_id' => $estudio_id,
        'estudio_nome' => $estudio_nome,
        'professor' => $professor,
        'componente_curricular' => $componente_curricular,
        'objeto_conhecimento' => $objeto_conhecimento,
        'data' => $data_formatada,
        'data_formatada' => date('d/m/Y', strtotime($data_formatada)),
        'hora_inicio' => $hora_inicio,
        'hora_fim' => $hora_fim,
        'status' => $status
    ]);
    
} catch (Exception $e) {
    // Registrar log de erro detalhado
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'] ?? 0, 
        'ERRO_CRIAR_AGENDAMENTO', 
        "Erro: " . $e->getMessage() . 
        " | Arquivo: " . $e->getFile() . 
        " | Linha: " . $e->getLine()
    );
    
    // Retornar erro
    enviarResposta(500, 'error', 'Erro interno do servidor: ' . $e->getMessage());
}