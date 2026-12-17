<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

/** Janela deslizante: no máximo $porMinuto chamadas em qualquer intervalo de 60 s. */
final class Ritmo
{
    /** @var list<float> */
    private array $chamadas = [];

    public function __construct(private readonly Relogio $relogio, private readonly int $porMinuto)
    {
    }

    public function aguardarVez(): void
    {
        $agora = $this->relogio->agora();
        $this->chamadas = array_values(array_filter($this->chamadas, static fn (float $t): bool => $t > $agora - 60));
        if (count($this->chamadas) >= $this->porMinuto) {
            $this->relogio->esperar($this->chamadas[0] + 60 - $agora);
            $agora = $this->relogio->agora();
            array_shift($this->chamadas);
        }
        $this->chamadas[] = $agora;
    }
}
