<?php
// Configurações de segurança
ini_set('display_errors', 0);  // Desabilita exibição de erros em produção
ini_set('log_errors', 1);      // Habilita log de erros
ini_set('error_log', '/path/to/error.log');  // Caminho para log de erros

// Configurações de Banco de Dados
define('DB_HOST', 'localhost');     // Endereço do servidor de banco de dados
define('DB_USER', 'root');          // Usuário do banco de dados
define('DB_PASS', 'root');          // Senha do banco de dados
define('DB_NAME', 'gravacao');      // Nome do banco de dados

// Classe de Conexão com Banco de Dados
class DatabaseConnection {
    private static $instance = null;
    private $conexao;

    private function __construct() {
        try {
            // Estabelece conexão com o banco de dados
            $this->conexao = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

            // Verifica a conexão
            if (!$this->conexao) {
                throw new Exception("Erro de conexão: " . mysqli_connect_error());
            }

            // Configura o charset para UTF-8
            mysqli_set_charset($this->conexao, "utf8mb4");  // Suporte a emojis e caracteres especiais
        } catch (Exception $e) {
            $this->tratarErro($e->getMessage());
        }
    }

    // Singleton para gerenciar conexão
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new DatabaseConnection();
        }
        return self::$instance;
    }

    // Retorna a conexão
    public function getConnection() {
        return $this->conexao;
    }

    // Função para tratar erros de forma centralizada
    private function tratarErro($mensagem) {
        // Log de erro
        error_log($mensagem);
        
        // Em produção, redirecione para página de erro genérica
        header('HTTP/1.1 500 Internal Server Error');
        die("Erro no sistema. Nossa equipe foi notificada.");
    }

    // Previne clonagem da instância
    private function __clone() {}
    public function __wakeup() {}

    // Destrutor para fechar conexão
    public function __destruct() {
        if ($this->conexao) {
            mysqli_close($this->conexao);
        }
    }
}

// Obtém instância da conexão
try {
    $conexao = DatabaseConnection::getInstance()->getConnection();
} catch (Exception $e) {
    die("Erro crítico de sistema");
}