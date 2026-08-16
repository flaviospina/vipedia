<?php

declare(strict_types=1);

/**
 * Conexão PDO única (singleton simples).
 * Todas as consultas usam prepared statements — nunca concatene entrada
 * do usuário dentro de SQL.
 */
final class Db
{
    private static ?PDO $pdo = null;
    private static array $cfg = [];

    public static function configurar(array $cfg): void
    {
        self::$cfg = $cfg;
    }

    public static function conn(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $c = self::$cfg;
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $c['host'] ?? 'localhost',
            $c['name'] ?? '',
            $c['charset'] ?? 'utf8mb4'
        );

        self::$pdo = new PDO($dsn, $c['user'] ?? '', $c['pass'] ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return self::$pdo;
    }

    /** @param array<string,mixed> $params */
    public static function exec(string $sql, array $params = []): PDOStatement
    {
        $st = self::conn()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    /** @param array<string,mixed> $params */
    public static function um(string $sql, array $params = []): ?array
    {
        $linha = self::exec($sql, $params)->fetch();
        return $linha === false ? null : $linha;
    }

    /** @param array<string,mixed> $params */
    public static function todos(string $sql, array $params = []): array
    {
        return self::exec($sql, $params)->fetchAll();
    }

    /** @param array<string,mixed> $params */
    public static function valor(string $sql, array $params = [], mixed $padrao = null): mixed
    {
        $v = self::exec($sql, $params)->fetchColumn();
        return $v === false ? $padrao : $v;
    }

    public static function ultimoId(): int
    {
        return (int) self::conn()->lastInsertId();
    }

    // -----------------------------------------------------------------
    // Config key/value
    // -----------------------------------------------------------------
    public static function config(string $chave, string $padrao = ''): string
    {
        $v = self::valor('SELECT valor FROM config WHERE chave = :c', ['c' => $chave]);
        return $v === null ? $padrao : (string) $v;
    }

    public static function setConfig(string $chave, string $valor): void
    {
        self::exec(
            'INSERT INTO config (chave, valor) VALUES (:c, :v)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
            ['c' => $chave, 'v' => $valor]
        );
    }

    /**
     * Incrementa a versão da base de conhecimento.
     * Isso invalida todo o cache de respostas — chamado sempre que um
     * documento da KB é criado, editado, ativado/desativado ou removido.
     */
    public static function bumpKbVersao(): int
    {
        $nova = (int) self::config('kb_versao', '1') + 1;
        self::setConfig('kb_versao', (string) $nova);
        return $nova;
    }
}
