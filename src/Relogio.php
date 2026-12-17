<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

interface Relogio
{
    public function agora(): float;

    public function esperar(float $segundos): void;
}
