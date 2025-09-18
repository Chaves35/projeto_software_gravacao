<?php
require_once('../config/config.php');
require_once('../config/log.php');

function atualizarStatusAutomatico() {
    global $conexao;
    
    try {
        // Data e hora atuais
        $data_atual = date('Y-m-d');
        $hora_atual = date('H:i:s');
        
        // 1. Marcar agendamentos PASSADOS como concluídos (se não forem cancelados)
        $sql_concluidos = "
            UPDATE estudios 
            SET status = 'concluido' 
            WHERE (data < ? OR (data = ? AND hora_fim < ?))
            AND status NOT IN ('cancelado', 'concluido')
        ";
        
        $stmt_concluidos = mysqli_prepare($conexao, $sql_concluidos);
        mysqli_stmt_bind_param($stmt_concluidos, "sss", $data_atual, $data_atual, $hora_atual);
        mysqli_stmt_execute($stmt_concluidos);
        
        // 2. Marcar agendamentos em ANDAMENTO como gravando
        $sql_gravando = "
            UPDATE estudios 
            SET status = 'gravando' 
            WHERE data = ? 
            AND hora_inicio <= ? 
            AND hora_fim >= ?
            AND status NOT IN ('cancelado', 'gravando')
        ";
        
        $stmt_gravando = mysqli_prepare($conexao, $sql_gravando);
        mysqli_stmt_bind_param($stmt_gravando, "sss", $data_atual, $hora_atual, $hora_atual);
        mysqli_stmt_execute($stmt_gravando);
        
        // 3. Marcar agendamentos ATRASADOS
        $sql_atrasados = "
            UPDATE estudios 
            SET status = 'atrasado' 
            WHERE data = ? 
            AND hora_inicio < ? 
            AND hora_fim > ?
            AND status = 'no-horario'
        ";
        
        $stmt_atrasados = mysqli_prepare($conexao, $sql_atrasados);
        mysqli_stmt_bind_param($stmt_atrasados, "sss", $data_atual, $hora_atual, $hora_atual);
        mysqli_stmt_execute($stmt_atrasados);
        
        // Log da ação
        registrarLog(
            $conexao, 
            0, // Sistema
            'ATUALIZAR_STATUS', 
            'Status de agendamentos atualizados automaticamente'
        );
        
        return true;
        
    } catch (Exception $e) {
        error_log('Erro ao atualizar status: ' . $e->getMessage());
        return false;
    }
}