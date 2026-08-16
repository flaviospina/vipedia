<?php

declare(strict_types=1);

/**
 * Autenticação do painel administrativo.
 * Senhas com password_hash (bcrypt) e bloqueio por tentativas.
 */
final class Auth
{
    public static function usuario(): ?array
    {
        Security::iniciarSessao();
        if (empty($_SESSION['admin_id'])) {
            return null;
        }
        return [
            'id'      => (int) $_SESSION['admin_id'],
            'usuario' => (string) ($_SESSION['admin_usuario'] ?? ''),
            'nome'    => (string) ($_SESSION['admin_nome'] ?? ''),
        ];
    }

    public static function exigirLogin(): array
    {
        $u = self::usuario();
        if ($u === null) {
            header('Location: login.php');
            exit;
        }
        return $u;
    }

    public static function bloqueado(): bool
    {
        $max    = (int) Security::cfg('login_max_tentativas', 6);
        $janela = (int) Security::cfg('login_janela_min', 15);

        $falhas = (int) Db::valor(
            "SELECT COUNT(*) FROM login_tentativas
             WHERE ip_hash = :ip AND sucesso = 0
               AND criado_em > (NOW() - INTERVAL {$janela} MINUTE)",
            ['ip' => Security::ipHash()],
            0
        );

        return $falhas >= $max;
    }

    public static function entrar(string $usuario, string $senha): bool
    {
        $registro = Db::um(
            'SELECT id, usuario, nome, senha_hash FROM usuarios_admin
             WHERE usuario = :u AND ativo = 1',
            ['u' => $usuario]
        );

        $ok = $registro !== null && password_verify($senha, (string) $registro['senha_hash']);

        Db::exec(
            'INSERT INTO login_tentativas (ip_hash, usuario, sucesso)
             VALUES (:ip, :u, :s)',
            ['ip' => Security::ipHash(), 'u' => mb_substr($usuario, 0, 60), 's' => $ok ? 1 : 0]
        );

        if (!$ok) {
            return false;
        }

        Security::iniciarSessao();
        session_regenerate_id(true);
        $_SESSION['admin_id']      = (int) $registro['id'];
        $_SESSION['admin_usuario'] = (string) $registro['usuario'];
        $_SESSION['admin_nome']    = (string) $registro['nome'];

        Db::exec(
            'UPDATE usuarios_admin SET ultimo_acesso = NOW() WHERE id = :id',
            ['id' => (int) $registro['id']]
        );

        return true;
    }

    public static function sair(): void
    {
        Security::iniciarSessao();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
