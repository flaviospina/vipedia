<?php

declare(strict_types=1);

/**
 * CSRF, limite de requisições, hash de IP e saneamento de entrada.
 */
final class Security
{
    private static array $cfg = [];

    public static function configurar(array $cfg): void
    {
        self::$cfg = $cfg;
    }

    public static function cfg(string $chave, mixed $padrao = null): mixed
    {
        return self::$cfg[$chave] ?? $padrao;
    }

    // -----------------------------------------------------------------
    // Sessão
    // -----------------------------------------------------------------
    public static function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
              || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'secure'   => $https,
            'samesite' => 'Lax',
        ]);
        session_name('VIPEDIASESS');
        session_start();
    }

    // -----------------------------------------------------------------
    // CSRF
    // -----------------------------------------------------------------
    public static function tokenCsrf(): string
    {
        self::iniciarSessao();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function validarCsrf(?string $token): bool
    {
        self::iniciarSessao();
        $esperado = $_SESSION['csrf'] ?? '';
        return $esperado !== '' && is_string($token) && hash_equals($esperado, $token);
    }

    // -----------------------------------------------------------------
    // Identificação do visitante (sem guardar IP em texto puro)
    // -----------------------------------------------------------------
    public static function ip(): string
    {
        // HostGator entrega o IP real em REMOTE_ADDR. Cabeçalhos X-Forwarded-*
        // são forjáveis e por isso NÃO são usados aqui.
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public static function ipHash(): string
    {
        return hash('sha256', self::ip() . '|' . (string) self::cfg('salt', ''));
    }

    public static function userAgent(): string
    {
        return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
    }

    // -----------------------------------------------------------------
    // Limite de requisições
    // -----------------------------------------------------------------
    /**
     * @return array{ok:bool, motivo:string, espera:int}
     */
    public static function verificarLimite(): array
    {
        $ipHash  = self::ipHash();
        $porHora = (int) self::cfg('limite_por_hora', 15);
        $porDia  = (int) self::cfg('limite_por_dia', 60);

        $hora = (int) Db::valor(
            'SELECT COUNT(*) FROM perguntas
             WHERE ip_hash = :ip AND criado_em > (NOW() - INTERVAL 1 HOUR)',
            ['ip' => $ipHash],
            0
        );
        if ($hora >= $porHora) {
            return ['ok' => false, 'motivo' => 'hora', 'espera' => 3600];
        }

        $dia = (int) Db::valor(
            'SELECT COUNT(*) FROM perguntas
             WHERE ip_hash = :ip AND criado_em > (NOW() - INTERVAL 1 DAY)',
            ['ip' => $ipHash],
            0
        );
        if ($dia >= $porDia) {
            return ['ok' => false, 'motivo' => 'dia', 'espera' => 86400];
        }

        return ['ok' => true, 'motivo' => '', 'espera' => 0];
    }

    // -----------------------------------------------------------------
    // Entrada
    // -----------------------------------------------------------------
    public static function limparTexto(string $texto, int $max = 500): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto) ?? '';
        $texto = preg_replace('/\n{3,}/', "\n\n", $texto) ?? '';
        $texto = trim($texto);
        return mb_substr($texto, 0, $max);
    }

    /** Normaliza para comparar/cachear perguntas equivalentes. */
    public static function normalizarPergunta(string $p): string
    {
        $p = mb_strtolower(trim($p), 'UTF-8');
        $de = ['á','à','â','ã','ä','é','è','ê','ë','í','ì','î','ï',
               'ó','ò','ô','õ','ö','ú','ù','û','ü','ç','ñ'];
        $para = ['a','a','a','a','a','e','e','e','e','i','i','i','i',
                 'o','o','o','o','o','u','u','u','u','c','n'];
        $p = str_replace($de, $para, $p);
        $p = preg_replace('/[^a-z0-9\s]/', ' ', $p) ?? '';
        $p = preg_replace('/\s+/', ' ', $p) ?? '';
        return trim($p);
    }

    public static function hashPergunta(string $pergunta): string
    {
        return hash('sha256', self::normalizarPergunta($pergunta));
    }

    public static function emailValido(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    // -----------------------------------------------------------------
    // Saída
    // -----------------------------------------------------------------
    public static function e(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function json(array $dados, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function erroJson(string $mensagem, int $status = 400, array $extra = []): never
    {
        self::json(['ok' => false, 'erro' => $mensagem] + $extra, $status);
    }
}
