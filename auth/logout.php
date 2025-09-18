<?php
// Iniciar sessão antes de qualquer manipulação
session_start();

// Inclusão de arquivos de configuração
include_once('../config/config.php');
include_once('../config/log.php');

try {
    // Verifica se há uma sessão ativa antes de destruir
    if(isset($_SESSION['usuario_id'])) {
        // Registra log de logout
        registrarLog(
            $conexao, 
            $_SESSION['usuario_id'], 
            'LOGOUT', 
            'Usuário deslogado', 
            'usuarios', 
            $_SESSION['usuario_id']
        );

        // Limpar dados da sessão
        $_SESSION = array();

        // Destruir cookie de sessão
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        // Destruir sessão
        session_destroy();
    }

    // Redirecionar para página inicial
    header("Location: ../index.php");
    exit();

} catch (Exception $e) {
    // Log de erro, se necessário
    error_log("Erro no logout: " . $e->getMessage());
    
    // Redireciona mesmo em caso de erro
    header("Location: ../index.php");
    exit();
}
?>