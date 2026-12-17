<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests\Apoio;

use R2soft\InterBanking\Relogio;

final class RelogioFalso implements Relogio
{
    /** @var list<float> */
    private array $esperas = [];

    public function __construct(private float $agora = 1000.0)
    {
    }

    public function agora(): float
    {
        return $this->agora;
    }

    public function esperar(float $segundos): void
    {
        $this->esperas[] = $segundos;
        $this->agora += $segundos;
    }

    public function avancar(float $segundos): void
    {
        $this->agora += $segundos;
    }

    /** @return list<float> */
    public function esperas(): array
    {
        return $this->esperas;
    }
}
