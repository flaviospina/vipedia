<?php
/**
 * VIPEDIA - Ponto único de inicialização.
 * Todo arquivo em public/ começa incluindo este bootstrap.
 */

declare(strict_types=1);

define('VIPEDIA_RAIZ', dirname(__DIR__));
define('VIPEDIA_APP', __DIR__);

// ---------------------------------------------------------------------
// Configuração
// ---------------------------------------------------------------------
$configPath = VIPEDIA_APP . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('Configuração ausente: copie app/config.example.php para app/config.php.');
}

/** @var array $config */
$config = require $configPath;

date_default_timezone_set($config['site']['timezone'] ?? 'America/Sao_Paulo');

// ---------------------------------------------------------------------
// Erros: nunca exibir detalhes ao visitante; sempre gravar em arquivo.
// ---------------------------------------------------------------------
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', VIPEDIA_RAIZ . '/logs/php-error.log');
error_reporting(E_ALL);

if (!is_dir(VIPEDIA_RAIZ . '/logs')) {
    @mkdir(VIPEDIA_RAIZ . '/logs', 0750, true);
}

// ---------------------------------------------------------------------
// Autoload — só as classes deste projeto. Sem Composer, sem vendor/.
// ---------------------------------------------------------------------
spl_autoload_register(static function (string $classe): void {
    // Aceita apenas nomes simples de classe (letras, números, underscore),
    // impedindo que qualquer coisa vinda de fora vire caminho de arquivo.
    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $classe) !== 1) {
        return;
    }
    $arquivo = VIPEDIA_APP . '/' . $classe . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

// ---------------------------------------------------------------------
// Serviços
// ---------------------------------------------------------------------
Db::configurar($config['db']);
Security::configurar($config['seguranca']);

return $config;
