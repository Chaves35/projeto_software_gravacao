<?php
/**
 * log.php - Funções de registro de logs do sistema
 * 
 * PHP 8.1 ou superior
 */

// Verifique se a função já existe para evitar redefinição
if (!function_exists('registrarLog')) {
    /**
     * Registra uma ação do sistema no log
     *
     * @param mysqli $conexao Conexão com o banco de dados
     * @param int $usuario_id ID do usuário que realizou a ação
     * @param string $acao Tipo de ação realizada
     * @param string $detalhes Detalhes adicionais sobre a ação
     * @param string $tabela Nome da tabela afetada (opcional)
     * @param int|null $registro_id ID do registro afetado (opcional)
     * @return bool Sucesso ou falha na operação
     */
    function registrarLog($conexao, $usuario_id, $acao, $detalhes = '', $tabela = '', $registro_id = null) {
        try {
            // Captura informações adicionais de forma segura
            $ip_origem = filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP);
            $user_agent = substr(mysqli_real_escape_string($conexao, $_SERVER['HTTP_USER_AGENT']), 0, 255);

            // Validações de entrada
            if (empty($acao)) {
                throw new Exception("Ação de log não pode ser vazia");
            }

            // Preparar statement para inserção segura
            $stmt = mysqli_prepare($conexao, "
                INSERT INTO logs (
                    usuario_id, 
                    acao, 
                    detalhes, 
                    tabela, 
                    registro_id, 
                    ip_origem,
                    user_agent
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            // Tratamento de registro_id nulo
            $registro_id_final = $registro_id ?? null;

            // Bind dos parâmetros
            mysqli_stmt_bind_param(
                $stmt, 
                "isssiis", 
                $usuario_id, 
                $acao, 
                $detalhes, 
                $tabela, 
                $registro_id_final, 
                $ip_origem,
                $user_agent
            );

            // Executa a inserção
            $resultado = mysqli_stmt_execute($stmt);

            // Verifica se houve erro na execução
            if (!$resultado) {
                throw new Exception("Erro ao registrar log: " . mysqli_stmt_error($stmt));
            }

            // Fecha o statement
            mysqli_stmt_close($stmt);

            return true;

        } catch (Exception $e) {
            // Log de erro em arquivo (opcional)
            error_log("Erro no registro de log: " . $e->getMessage());
            
            // Em ambiente de desenvolvimento, você pode querer logar o erro
            // Em produção, apenas retorna false
            return false;
        }
    }
}

// Função adicional para limpar logs antigos (opcional)
if (!function_exists('limparLogsAntigos')) {
    function limparLogsAntigos($conexao, $diasAntigos = 30) {
        try {
            $stmt = mysqli_prepare($conexao, "DELETE FROM logs WHERE data_criacao < DATE_SUB(NOW(), INTERVAL ? DAY)");
            mysqli_stmt_bind_param($stmt, "i", $diasAntigos);
            
            $resultado = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            return $resultado;
        } catch (Exception $e) {
            error_log("Erro ao limpar logs antigos: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Gera um link de recuperação de senha para ambiente local
 * 
 * @param string $token Token único de recuperação
 * @return string URL completo para redefinição de senha
 */
if (!function_exists('gerarLinkRecuperacaoSenha')) {
    function gerarLinkRecuperacaoSenha($token) {
        // Detectar o protocolo (http ou https)
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        
        // Detectar host atual
        $host = $_SERVER['HTTP_HOST'];
        
        // Base da URL (ajuste se o projeto não estiver na raiz)
        $base_path = "/Projeto_Software_Gravacao";
        
        // Montar URL completo
        $link = "{$protocol}://{$host}{$base_path}/auth/redefinir-senha.php?token=" . urlencode($token);
        
        return $link;
    }
}
?>