<?php
/**
 * Gera o hash de senha para inserir em usuarios_admin.
 *
 * COMO USAR
 *   Terminal (cPanel > Terminal, ou SSH):
 *       php ferramentas/gerar_hash.php "minha senha forte"
 *
 *   Sem terminal: envie este arquivo temporariamente para public_html,
 *   acesse https://seudominio.com.br/gerar_hash.php?senha=minha%20senha
 *   copie o hash e APAGUE O ARQUIVO DO SERVIDOR em seguida.
 *
 * Depois rode no phpMyAdmin:
 *   INSERT INTO usuarios_admin (usuario, senha_hash, nome)
 *   VALUES ('milreu', 'COLE_O_HASH_AQUI', 'Prof. Milreu');
 */

declare(strict_types=1);

$senha = null;

if (PHP_SAPI === 'cli') {
    $senha = $argv[1] ?? null;
    if ($senha === null) {
        fwrite(STDERR, "Uso: php gerar_hash.php \"sua senha\"\n");
        exit(1);
    }
} else {
    header('Content-Type: text/plain; charset=utf-8');
    $senha = $_GET['senha'] ?? null;
    if ($senha === null) {
        exit("Passe a senha em ?senha=...\nApague este arquivo do servidor depois de usar.\n");
    }
}

if (mb_strlen((string) $senha) < 10) {
    $aviso = "AVISO: use uma senha com pelo menos 10 caracteres.\n";
    PHP_SAPI === 'cli' ? fwrite(STDERR, $aviso) : print($aviso);
}

echo password_hash((string) $senha, PASSWORD_DEFAULT), "\n";
