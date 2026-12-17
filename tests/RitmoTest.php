<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\Ritmo;
use R2soft\InterBanking\Tests\Apoio\RelogioFalso;

final class RitmoTest extends TestCase
{
    public function testDeixaPassarAteOLimiteEEsperaOMaisAntigoSairDaJanela(): void
    {
        $relogio = new RelogioFalso(1000.0);
        $ritmo = new Ritmo($relogio, 2);
        $ritmo->aguardarVez();          // t=1000
        $relogio->avancar(10);
        $ritmo->aguardarVez();          // t=1010
        $ritmo->aguardarVez();          // precisa esperar até 1060
        self::assertSame([50.0], $relogio->esperas());
        self::assertSame(1060.0, $relogio->agora());
    }
}
