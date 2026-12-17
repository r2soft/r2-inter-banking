<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

use R2soft\InterBanking\Falha\RespostaInesperada;

final class Extrato
{
    private const DIAS_POR_CONSULTA = 90;

    public function __construct(private readonly ClienteInter $cliente, private readonly int $tamanhoPagina = 1000)
    {
    }

    /** @return \Generator<int, LinhaDoExtrato> */
    public function linhas(\DateTimeImmutable $inicio, \DateTimeImmutable $fim): \Generator
    {
        $inicio = $inicio->setTime(0, 0);
        $fim = $fim->setTime(0, 0);
        if ($fim < $inicio) {
            throw new \InvalidArgumentException('A data final do extrato é anterior à inicial.');
        }
        for ($bloco = $inicio; $bloco <= $fim; $bloco = $fimDoBloco->modify('+1 day')) {
            $fimDoBloco = min($bloco->modify('+' . (self::DIAS_POR_CONSULTA - 1) . ' days'), $fim);
            yield from $this->bloco($bloco, $fimDoBloco);
        }
    }

    /** @return \Generator<int, LinhaDoExtrato> */
    private function bloco(\DateTimeImmutable $inicio, \DateTimeImmutable $fim): \Generator
    {
        for ($pagina = 0; ; $pagina++) {
            $dados = $this->cliente->get('/banking/v2/extrato/completo', [
                'dataInicio' => $inicio->format('Y-m-d'),
                'dataFim' => $fim->format('Y-m-d'),
                'pagina' => $pagina,
                'tamanhoPagina' => $this->tamanhoPagina,
            ]);
            $transacoes = $dados['transacoes'] ?? null;
            if (!is_array($transacoes) || !array_is_list($transacoes)) {
                throw new RespostaInesperada('Extrato do Inter sem a lista de transações.');
            }
            foreach ($transacoes as $transacao) {
                yield ConversorDoExtrato::linha((array)$transacao);
            }
            $total = (int)($dados['totalPaginas'] ?? 1);
            if (($dados['ultimaPagina'] ?? false) === true || $pagina + 1 >= $total) {
                return;
            }
        }
    }
}
