<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Falha;

final class LimiteExcedido extends FalhaDoInter
{
    public function __construct(string $mensagem, public readonly int $segundosParaTentar)
    {
        parent::__construct($mensagem);
    }
}
