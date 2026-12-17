<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

use R2soft\InterBanking\Falha\RespostaInesperada;

final class Saldo
{
    public function __construct(private readonly ClienteInter $cliente)
    {
    }

    public function disponivelEm(?\DateTimeImmutable $data = null): int
    {
        $dados = $this->cliente->get('/banking/v2/saldo', $data ? ['dataSaldo' => $data->format('Y-m-d')] : []);
        $disponivel = $dados['disponivel'] ?? null;
        if (!is_int($disponivel) && !is_float($disponivel) && !is_string($disponivel)) {
            throw new RespostaInesperada('Saldo do Inter sem o campo disponivel.');
        }
        return ConversorDoExtrato::centavos($disponivel);
    }
}
