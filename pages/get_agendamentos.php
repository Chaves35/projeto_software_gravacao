<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once('../config/config.php');
require_once('../config/log.php');
require_once('atualizar_status.php');

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não autenticado']);
    exit();
}

try {
    atualizarStatusAutomatico();
    
    $query = "SELECT 
                e.id,
                e.professor, 
                e.componente_curricular, 
                e.objeto_conhecimento, 
                te.nome AS estudio_nome,
                e.data, 
                e.hora_inicio, 
                e.hora_fim, 
                e.status
              FROM estudios e
              LEFT JOIN tipoestudio te ON e.estudio_id = te.id
              ORDER BY e.data, e.hora_inicio";

    $result = mysqli_query($conexao, $query);
    
    if (!$result) {
        throw new Exception("Erro na consulta: " . mysqli_error($conexao));
    }
    
    $agendamentos = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['data_formatada'] = date('d/m/Y', strtotime($row['data']));
        $row['estudio_nome'] = !empty($row['estudio_nome']) ? $row['estudio_nome'] : 'Não definido';
        
        $agendamentos[] = $row;
    }
    
    echo json_encode([
        'sucesso' => true, 
        'agendamentos' => $agendamentos,
        'total' => count($agendamentos)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => $e->getMessage()
    ]);
    
    error_log("Erro em get_agendamentos.php: " . $e->getMessage());
}

mysqli_close($conexao);
?>