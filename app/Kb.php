<?php

declare(strict_types=1);

/**
 * Recuperação de contexto (RAG) sobre a base de conhecimento.
 *
 * Estratégia em três camadas, da mais precisa para a mais tolerante:
 *   1. MATCH ... AGAINST em modo booleano (usa o índice FULLTEXT)
 *   2. MATCH ... AGAINST em linguagem natural
 *   3. LIKE por palavra-chave (rede de segurança para bases pequenas,
 *      onde o FULLTEXT do MySQL costuma não retornar nada)
 *
 * É esta etapa que faz a resposta variar conforme a pergunta. A página
 * antiga repetia sempre o mesmo texto porque não havia recuperação:
 * a resposta era fixa no HTML.
 */
final class Kb
{
    /** Palavras muito comuns que só poluem a busca. */
    private const STOPWORDS = [
        'a','o','as','os','um','uma','uns','umas','de','do','da','dos','das',
        'em','no','na','nos','nas','por','para','pra','com','sem','sob','sobre',
        'e','ou','mas','que','qual','quais','quando','onde','como','porque','por que',
        'quanto','quantos','quantas','quem','se','ao','aos','a','à','às','pelo','pela',
        'ser','sao','é','sao','esta','estao','tem','ha','isso','isto','esse','essa',
        'me','meu','minha','seu','sua','voce','voces','nos','eu','ele','ela',
    ];

    /**
     * @return list<array{id:int,titulo:string,conteudo:string,score:float}>
     */
    public static function buscar(string $pergunta, int $limite = 6): array
    {
        $termos = self::termos($pergunta);
        if ($termos === []) {
            return [];
        }

        $docs = self::buscarBooleano($termos, $limite);
        if ($docs === []) {
            $docs = self::buscarNatural($pergunta, $limite);
        }
        if ($docs === []) {
            $docs = self::buscarLike($termos, $limite);
        }

        return $docs;
    }

    /** @return list<string> */
    private static function termos(string $pergunta): array
    {
        $norm = Security::normalizarPergunta($pergunta);
        $brutos = preg_split('/\s+/', $norm) ?: [];

        $termos = [];
        foreach ($brutos as $t) {
            if (mb_strlen($t) < 3) {
                continue;
            }
            if (in_array($t, self::STOPWORDS, true)) {
                continue;
            }
            $termos[$t] = true;
        }

        return array_slice(array_keys($termos), 0, 12);
    }

    /** @param list<string> $termos */
    private static function buscarBooleano(array $termos, int $limite): array
    {
        // Cada termo entra como opcional com wildcard: "curso*" casa com "cursos".
        $expr = implode(' ', array_map(
            static fn(string $t): string => $t . '*',
            $termos
        ));

        try {
            $linhas = Db::todos(
                "SELECT id, titulo, conteudo, prioridade,
                        MATCH(titulo, conteudo, tags) AGAINST (:q IN BOOLEAN MODE) AS score
                 FROM kb_documentos
                 WHERE ativo = 1
                   AND MATCH(titulo, conteudo, tags) AGAINST (:q2 IN BOOLEAN MODE)
                 ORDER BY score DESC, prioridade DESC
                 LIMIT {$limite}",
                ['q' => $expr, 'q2' => $expr]
            );
        } catch (Throwable) {
            return [];
        }

        return self::formatar($linhas);
    }

    private static function buscarNatural(string $pergunta, int $limite): array
    {
        try {
            $linhas = Db::todos(
                "SELECT id, titulo, conteudo, prioridade,
                        MATCH(titulo, conteudo, tags) AGAINST (:q) AS score
                 FROM kb_documentos
                 WHERE ativo = 1
                   AND MATCH(titulo, conteudo, tags) AGAINST (:q2)
                 ORDER BY score DESC, prioridade DESC
                 LIMIT {$limite}",
                ['q' => $pergunta, 'q2' => $pergunta]
            );
        } catch (Throwable) {
            return [];
        }

        return self::formatar($linhas);
    }

    /** @param list<string> $termos */
    private static function buscarLike(array $termos, int $limite): array
    {
        $condicoes = [];
        $params = [];
        foreach (array_slice($termos, 0, 6) as $i => $t) {
            $condicoes[] = "(titulo LIKE :t{$i} OR conteudo LIKE :t{$i} OR tags LIKE :t{$i})";
            $params["t{$i}"] = '%' . $t . '%';
        }
        if ($condicoes === []) {
            return [];
        }

        $linhas = Db::todos(
            'SELECT id, titulo, conteudo, prioridade, 0 AS score
             FROM kb_documentos
             WHERE ativo = 1 AND (' . implode(' OR ', $condicoes) . ")
             ORDER BY prioridade DESC, id ASC
             LIMIT {$limite}",
            $params
        );

        return self::formatar($linhas);
    }

    private static function formatar(array $linhas): array
    {
        $saida = [];
        foreach ($linhas as $l) {
            $saida[] = [
                'id'       => (int) $l['id'],
                'titulo'   => (string) $l['titulo'],
                'conteudo' => (string) $l['conteudo'],
                'score'    => (float) ($l['score'] ?? 0),
            ];
        }
        return $saida;
    }

    /**
     * Monta o bloco de contexto enviado ao modelo.
     *
     * @param list<array{id:int,titulo:string,conteudo:string,score:float}> $docs
     */
    public static function montarContexto(array $docs, int $maxChars = 12000): string
    {
        $partes = [];
        $total = 0;

        foreach ($docs as $d) {
            $bloco = sprintf(
                "<documento id=\"%d\" titulo=\"%s\">\n%s\n</documento>",
                $d['id'],
                str_replace('"', "'", $d['titulo']),
                trim($d['conteudo'])
            );

            if ($total + mb_strlen($bloco) > $maxChars) {
                break;
            }
            $partes[] = $bloco;
            $total += mb_strlen($bloco);
        }

        return implode("\n\n", $partes);
    }

    /** Sugestões exibidas na interface (documentos de maior prioridade). */
    public static function sugestoes(int $limite = 4): array
    {
        return Db::todos(
            "SELECT titulo FROM kb_documentos
             WHERE ativo = 1
             ORDER BY prioridade DESC, id ASC
             LIMIT {$limite}"
        );
    }

    public static function totalAtivos(): int
    {
        return (int) Db::valor('SELECT COUNT(*) FROM kb_documentos WHERE ativo = 1', [], 0);
    }
}
