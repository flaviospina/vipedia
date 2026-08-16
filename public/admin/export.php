<?php
/**
 * Exportação CSV (compatível com Excel em pt-BR: separador ";" e BOM UTF-8).
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

Auth::exigirLogin();

$tipo = (string) ($_GET['tipo'] ?? '');

if ($tipo === 'leads') {
    $nome = 'contatos';
    $cab  = ['ID', 'Data', 'Nome', 'E-mail', 'Telefone', 'Instituicao', 'Perfil', 'Mensagem'];
    $linhas = Db::todos('SELECT * FROM leads ORDER BY id DESC');
    $mapear = static fn(array $l): array => [
        $l['id'],
        date('d/m/Y H:i', strtotime((string) $l['criado_em'])),
        $l['nome'], $l['email'], $l['telefone'] ?? '',
        $l['organizacao'] ?? '', $l['perfil'], $l['mensagem'] ?? '',
    ];
} elseif ($tipo === 'perguntas') {
    $nome = 'perguntas';
    $cab  = ['ID', 'Data', 'Pergunta', 'Resposta', 'Situacao', 'Origem', 'Tokens entrada', 'Tokens saida', 'Tempo (s)'];
    $linhas = Db::todos('SELECT * FROM perguntas ORDER BY id DESC');
    $mapear = static fn(array $l): array => [
        $l['id'],
        date('d/m/Y H:i', strtotime((string) $l['criado_em'])),
        $l['pergunta'], $l['resposta'] ?? '', $l['status'], $l['origem'],
        $l['tokens_entrada'], $l['tokens_saida'],
        number_format((int) $l['latencia_ms'] / 1000, 1, ',', ''),
    ];
} else {
    http_response_code(400);
    exit('Tipo de exportação inválido.');
}

$arquivo = sprintf('vipedia-%s-%s.csv', $nome, date('Y-m-d'));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $arquivo . '"');
header('Cache-Control: no-store');

$saida = fopen('php://output', 'w');
fwrite($saida, "\xEF\xBB\xBF"); // BOM para o Excel reconhecer UTF-8
fputcsv($saida, $cab, ';');
foreach ($linhas as $l) {
    fputcsv($saida, $mapear($l), ';');
}
fclose($saida);
