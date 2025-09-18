<?php
// Configurações de sessão (DEVE ser antes de session_start)
ini_set('session.gc_maxlifetime', 3600);
session_set_cookie_params(3600);

// Agora inicie a sessão
session_start();

include('../config/config.php');
include('../config/log.php');

if(isset($_SESSION['usuario_id'])) {
    header("Location: ../pages/painel-atualizacao.php");
    exit();
}

$erro = '';

if($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validação de input
    $usuario = filter_input(INPUT_POST, 'usuario', FILTER_SANITIZE_SPECIAL_CHARS);
  $senha = strtolower($_POST['senha']);

    if(empty($usuario) || empty($senha)) {
        $erro = "Usuário e senha são obrigatórios";
    } else {
        // Prepared Statement
        $sql = "SELECT * FROM usuarios WHERE usuario = ?";
        $stmt = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($stmt, "s", $usuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $usuario_bd = mysqli_fetch_assoc($result);        

        if($usuario_bd && password_verify($senha, $usuario_bd['senha_hash'])) {
            // Atualiza último login
            $update_login = mysqli_prepare($conexao, "UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($update_login, "i", $usuario_bd['id']);
            mysqli_stmt_execute($update_login);
            mysqli_stmt_close($update_login);

            $_SESSION['usuario_id'] = $usuario_bd['id'];
            $_SESSION['usuario_nome'] = $usuario_bd['nome'];
            $_SESSION['nivel_acesso'] = $usuario_bd['nivel_acesso'];

            registrarLog(
                $conexao, 
                $usuario_bd['id'], 
                'LOGIN', 
                'Login realizado com sucesso', 
                'usuarios', 
                $usuario_bd['id']
            );

            header("Location: ../pages/painel-atualizacao.php");
            exit();
        } else {
            registrarLog(
                $conexao, 
                0, 
                'TENTATIVA_LOGIN_FALHA', 
                "Tentativa de login com usuário: $usuario"
            );
            
            $erro = "Credenciais inválidas";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Login - Sistema de Gravações</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/painel.css">
</head>
<body class="bg-dark">
    <div class="auth-container">
        <div class="auth-card">
            <div class="card-header">Login do Sistema</div>
            
            <?php 
            if(!empty($erro)) {
                echo "<div class='alert alert-danger'>$erro</div>";
            }
            ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="usuario">Usuário</label>
                    <input type="text" class="form-control" id="usuario" name="usuario" required>
                </div>
                <div class="form-group">
                    <label for="senha">Senha</label>
                    <input type="password" class="form-control" id="senha" name="senha" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Entrar</button>
                </div>
                
                <!-- Link para recuperação de senha -->
                <div class="text-center mt-3">
                    <a href="recuperar-senha.php" class="btn-link">
                        <small>Esqueceu sua senha? Clique aqui para recuperar</small>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/bootstrap.min.js"></script>
    
</body>
</html>