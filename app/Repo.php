<?php

declare(strict_types=1);

/**
 * Persistência das perguntas, cache, feedback e leads.
 */
final class Repo
{
    // -----------------------------------------------------------------
    // Cache de respostas
    // -----------------------------------------------------------------
    /** @return array{resposta:string, fontes:array}|null */
    public static function buscarCache(string $hash): ?array
    {
        $kbVersao = (int) Db::config('kb_versao', '1');

        $linha = Db::um(
            'SELECT resposta, fontes_json FROM cache_respostas
             WHERE pergunta_hash = :h AND kb_versao = :v',
            ['h' => $hash, 'v' => $kbVersao]
        );

        if ($linha === null) {
            return null;
        }

        Db::exec(
            'UPDATE cache_respostas SET hits = hits + 1 WHERE pergunta_hash = :h',
            ['h' => $hash]
        );

        return [
            'resposta' => (string) $linha['resposta'],
            'fontes'   => json_decode((string) ($linha['fontes_json'] ?? '[]'), true) ?: [],
        ];
    }

    public static function gravarCache(string $hash, string $resposta, array $fontes): void
    {
        Db::exec(
            'INSERT INTO cache_respostas (pergunta_hash, resposta, fontes_json, kb_versao)
             VALUES (:h, :r, :f, :v)
             ON DUPLICATE KEY UPDATE
                resposta = VALUES(resposta),
                fontes_json = VALUES(fontes_json),
                kb_versao = VALUES(kb_versao),
                hits = 0,
                criado_em = NOW()',
            [
                'h' => $hash,
                'r' => $resposta,
                'f' => json_encode($fontes, JSON_UNESCAPED_UNICODE),
                'v' => (int) Db::config('kb_versao', '1'),
            ]
        );
    }

    /** Remove entradas de versões antigas da base de conhecimento. */
    public static function limparCacheObsoleto(): int
    {
        $st = Db::exec(
            'DELETE FROM cache_respostas WHERE kb_versao <> :v',
            ['v' => (int) Db::config('kb_versao', '1')]
        );
        return $st->rowCount();
    }

    // -----------------------------------------------------------------
    // Perguntas
    // -----------------------------------------------------------------
    public static function registrarPergunta(array $d): int
    {
        Db::exec(
            'INSERT INTO perguntas
                (pergunta, pergunta_hash, resposta, fontes_json, modelo,
                 tokens_entrada, tokens_saida, tokens_cache, latencia_ms,
                 origem, status, erro, ip_hash, user_agent)
             VALUES
                (:pergunta, :hash, :resposta, :fontes, :modelo,
                 :tin, :tout, :tcache, :lat,
                 :origem, :status, :erro, :ip, :ua)',
            [
                'pergunta' => $d['pergunta'],
                'hash'     => $d['hash'],
                'resposta' => $d['resposta'] ?? null,
                'fontes'   => json_encode($d['fontes'] ?? [], JSON_UNESCAPED_UNICODE),
                'modelo'   => $d['modelo'] ?? null,
                'tin'      => (int) ($d['tokens_entrada'] ?? 0),
                'tout'     => (int) ($d['tokens_saida'] ?? 0),
                'tcache'   => (int) ($d['tokens_cache'] ?? 0),
                'lat'      => (int) ($d['latencia_ms'] ?? 0),
                'origem'   => $d['origem'] ?? 'ia',
                'status'   => $d['status'] ?? 'ok',
                'erro'     => $d['erro'] ?? null,
                'ip'       => Security::ipHash(),
                'ua'       => Security::userAgent(),
            ]
        );

        return Db::ultimoId();
    }

    // -----------------------------------------------------------------
    // Feedback
    // -----------------------------------------------------------------
    public static function registrarFeedback(int $perguntaId, bool $util, ?string $comentario): bool
    {
        $existe = Db::valor(
            'SELECT COUNT(*) FROM perguntas WHERE id = :id',
            ['id' => $perguntaId],
            0
        );
        if ((int) $existe === 0) {
            return false;
        }

        // Um voto por pergunta por visitante.
        $jaVotou = Db::valor(
            'SELECT COUNT(*) FROM feedback WHERE pergunta_id = :id AND ip_hash = :ip',
            ['id' => $perguntaId, 'ip' => Security::ipHash()],
            0
        );
        if ((int) $jaVotou > 0) {
            return true;
        }

        Db::exec(
            'INSERT INTO feedback (pergunta_id, util, comentario, ip_hash)
             VALUES (:id, :util, :c, :ip)',
            [
                'id'   => $perguntaId,
                'util' => $util ? 1 : 0,
                'c'    => $comentario !== null && $comentario !== '' ? $comentario : null,
                'ip'   => Security::ipHash(),
            ]
        );

        return true;
    }

    // -----------------------------------------------------------------
    // Leads
    // -----------------------------------------------------------------
    public static function registrarLead(array $d): int
    {
        Db::exec(
            'INSERT INTO leads (nome, email, telefone, organizacao, perfil,
                                mensagem, pergunta_id, ip_hash)
             VALUES (:nome, :email, :tel, :org, :perfil, :msg, :pid, :ip)',
            [
                'nome'   => $d['nome'],
                'email'  => $d['email'],
                'tel'    => $d['telefone'] ?: null,
                'org'    => $d['organizacao'] ?: null,
                'perfil' => $d['perfil'],
                'msg'    => $d['mensagem'] ?: null,
                'pid'    => $d['pergunta_id'] ?: null,
                'ip'     => Security::ipHash(),
            ]
        );

        return Db::ultimoId();
    }

    // -----------------------------------------------------------------
    // Painel: indicadores
    // -----------------------------------------------------------------
    public static function indicadores(): array
    {
        return [
            'perguntas_total' => (int) Db::valor('SELECT COUNT(*) FROM perguntas', [], 0),
            'perguntas_7d'    => (int) Db::valor(
                'SELECT COUNT(*) FROM perguntas WHERE criado_em > (NOW() - INTERVAL 7 DAY)', [], 0
            ),
            'sem_resposta'    => (int) Db::valor(
                "SELECT COUNT(*) FROM perguntas WHERE status = 'sem_contexto'", [], 0
            ),
            'erros'           => (int) Db::valor(
                "SELECT COUNT(*) FROM perguntas WHERE status = 'erro'", [], 0
            ),
            'cache_hits'      => (int) Db::valor(
                "SELECT COUNT(*) FROM perguntas WHERE origem = 'cache'", [], 0
            ),
            'leads_total'     => (int) Db::valor('SELECT COUNT(*) FROM leads', [], 0),
            'leads_7d'        => (int) Db::valor(
                'SELECT COUNT(*) FROM leads WHERE criado_em > (NOW() - INTERVAL 7 DAY)', [], 0
            ),
            'kb_ativos'       => Kb::totalAtivos(),
            'util_sim'        => (int) Db::valor('SELECT COUNT(*) FROM feedback WHERE util = 1', [], 0),
            'util_nao'        => (int) Db::valor('SELECT COUNT(*) FROM feedback WHERE util = 0', [], 0),
            'tokens_saida'    => (int) Db::valor('SELECT COALESCE(SUM(tokens_saida),0) FROM perguntas', [], 0),
            'tokens_entrada'  => (int) Db::valor('SELECT COALESCE(SUM(tokens_entrada),0) FROM perguntas', [], 0),
        ];
    }

    /** Perguntas que a base não soube responder — a lista de lacunas. */
    public static function lacunas(int $limite = 30): array
    {
        return Db::todos(
            "SELECT pergunta, COUNT(*) AS vezes, MAX(criado_em) AS ultima
             FROM perguntas
             WHERE status IN ('sem_contexto')
             GROUP BY pergunta_hash, pergunta
             ORDER BY vezes DESC, ultima DESC
             LIMIT {$limite}"
        );
    }
}
