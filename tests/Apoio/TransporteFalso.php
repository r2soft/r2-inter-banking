<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests\Apoio;

use R2soft\InterBanking\Credenciais;
use R2soft\InterBanking\Http\Requisicao;
use R2soft\InterBanking\Http\Resposta;
use R2soft\InterBanking\Http\Transporte;

final class TransporteFalso implements Transporte
{
    /** @var list<Resposta|\Throwable> */
    private array $fila = [];
    /** @var list<Requisicao> */
    private array $enviados = [];

    public function fila(Resposta|\Throwable ...$itens): void
    {
        array_push($this->fila, ...$itens);
    }

    public function enviar(Requisicao $requisicao, Credenciais $credenciais): Resposta
    {
        $this->enviados[] = $requisicao;
        $proximo = array_shift($this->fila);
        if ($proximo === null) {
            throw new \LogicException('TransporteFalso sem resposta na fila para ' . $requisicao->url);
        }
        if ($proximo instanceof \Throwable) {
            throw $proximo;
        }
        return $proximo;
    }

    /** @return list<Requisicao> */
    public function enviados(): array
    {
        return $this->enviados;
    }
}
