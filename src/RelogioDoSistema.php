<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

final class RelogioDoSistema implements Relogio
{
    public function agora(): float
    {
        return microtime(true);
    }

    public function esperar(float $segundos): void
    {
        if ($segundos > 0) {
            usleep((int)ceil($segundos * 1_000_000));
        }
    }
}
