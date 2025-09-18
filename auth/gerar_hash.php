<?php
// Remova ou comente esta linha
// die("Script para geração de hash");

// Senha que você quer transformar em hash
$senha_original = 'admin123';

// Gera um hash seguro da senha
$novo_hash = password_hash($senha_original, PASSWORD_DEFAULT);

// Exibe o hash gerado
echo "<h2>Gerador de Hash</h2>";
echo "<p><strong>Senha Original:</strong> " . $senha_original . "</p>";
echo "<p><strong>Novo Hash:</strong> " . $novo_hash . "</p>";
?>