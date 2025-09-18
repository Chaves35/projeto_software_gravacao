<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Resposta padrão para erros
$response = [
    'status' => 'error',
    'message' => 'Erro desconhecido'
];

try {
    // Verifica se usuário está autenticado
    if (!isset($_SESSION['usuario_id'])) {
        throw new Exception("Acesso não autorizado");
    }

    // Verifica se é admin
    $nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
    if ($nivel_acesso !== 'admin') {
        throw new Exception("Acesso restrito");
    }

    // Validação e sanitização de filtros - compatível com PHP 8.1+
$filtro_acao = filter_input(INPUT_GET, 'acao');
$filtro_acao = $filtro_acao ? htmlspecialchars(trim($filtro_acao), ENT_QUOTES, 'UTF-8') : '';

$filtro_data_inicio = filter_input(INPUT_GET, 'data_inicio');
$filtro_data_inicio = $filtro_data_inicio ? htmlspecialchars(trim($filtro_data_inicio), ENT_QUOTES, 'UTF-8') : '';

$filtro_data_fim = filter_input(INPUT_GET, 'data_fim');
$filtro_data_fim = $filtro_data_fim ? htmlspecialchars(trim($filtro_data_fim), ENT_QUOTES, 'UTF-8') : '';

    // Preparar statement para consulta segura
    $sql_base = "SELECT 
        l.id, 
        COALESCE(u.nome, 'Sistema') as usuario, 
        l.acao, 
        l.detalhes, 
        l.tabela, 
        l.registro_id, 
        l.ip_origem, 
        l.data_criacao as data_registro 
    FROM logs l
    LEFT JOIN usuarios u ON l.usuario_id = u.id
    WHERE 1=1";

    $condicoes = [];
    $tipos = '';
    $parametros = [];

    // Adiciona condições de filtro
    if (!empty($filtro_acao)) {
        $sql_base .= " AND l.acao = ?";
        $condicoes[] = $filtro_acao;
        $tipos .= 's';
    }
    
    if (!empty($filtro_data_inicio)) {
        $sql_base .= " AND l.data_criacao >= ?";
        $condicoes[] = $filtro_data_inicio;
        $tipos .= 's';
    }
    
    if (!empty($filtro_data_fim)) {
        $sql_base .= " AND l.data_criacao <= ?";
        $condicoes[] = $filtro_data_fim;
        $tipos .= 's';
    }

    $sql_base .= " ORDER BY l.data_criacao DESC";

    // Prepara statement
    $stmt = mysqli_prepare($conexao, $sql_base);

    // Liga parâmetros
    if (!empty($condicoes)) {
        $ref = new ReflectionMethod('mysqli_stmt_bind_param');
        $ref_params = [$stmt, $tipos];
        foreach ($condicoes as $k => $param) {
            $ref_params[] = &$condicoes[$k];
        }
        call_user_func_array([$ref, 'invokeArgs'], $ref_params);
    }

    // Executa consulta
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    // Verifica se há resultados
    if (mysqli_num_rows($resultado) === 0) {
        throw new Exception("Nenhum log encontrado com os filtros selecionados");
    }

    // Preparar exportação CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_logs_' . date('Y-m-d_H-i-s') . '.csv');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Cria um arquivo CSV
    $output = fopen('php://output', 'w');

    // Cabeçalho do CSV com tratamento de caracteres especiais
    fputcsv($output, [
        'ID', 
        'Usuário', 
        'Ação', 
        'Detalhes', 
        'Tabela', 
        'ID Registro', 
        'Endereço IP', 
        'Data/Hora'
    ], ';', '"');

    // Adiciona linhas com escape de caracteres especiais
    while ($linha = mysqli_fetch_assoc($resultado)) {
        // Sanitiza dados antes de exportar
        $linha_sanitizada = array_map(function($valor) {
            return str_replace(["\r", "\n"], ' ', $valor);
        }, $linha);

        fputcsv($output, $linha_sanitizada, ';', '"');
    }

    // Registra log de exportação
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'EXPORTAR_LOGS', 
        "Exportou relatório de logs com filtros: Ação={$filtro_acao}, Data Início={$filtro_data_inicio}, Data Fim={$filtro_data_fim}"
    );

    fclose($output);
    exit();

} catch (Exception $e) {
    // Registra erro de exportação
    registrarLog(
        $conexao, 
        $_SESSION['usuario_id'], 
        'ERRO_EXPORTAR_LOGS', 
        $e->getMessage()
    );

    // Redireciona com mensagem de erro
    $_SESSION['erro_exportacao'] = $e->getMessage();
    header("Location: relatorio-logs.php");
    exit();
}

// Fecha statement e conexão
if (isset($stmt)) mysqli_stmt_close($stmt);
mysqli_close($conexao);
?>