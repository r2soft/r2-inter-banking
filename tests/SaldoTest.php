<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\ClienteInter;
use R2soft\InterBanking\Credenciais;
use R2soft\InterBanking\Falha\RespostaInesperada;
use R2soft\InterBanking\Http\Resposta;
use R2soft\InterBanking\Saldo;
use R2soft\InterBanking\Tests\Apoio\RelogioFalso;
use R2soft\InterBanking\Tests\Apoio\TransporteFalso;
use R2soft\InterBanking\Token\Autenticador;

final class SaldoTest extends TestCase
{
    private function saldo(Resposta $resposta, ?TransporteFalso &$transporte = null): Saldo
    {
        $transporte = new TransporteFalso();
        $relogio = new RelogioFalso();
        $transporte->fila(new Resposta(200, json_encode(['access_token' => 'tok', 'expires_in' => 3600])), $resposta);
        $credenciais = new Credenciais('id', 'segredo',
            "-----BEGIN CERTIFICATE-----\nAAAA\n-----END CERTIFICATE-----\n",
            "-----BEGIN PRIVATE KEY-----\nBBBB\n-----END PRIVATE KEY-----\n");
        return new Saldo(new ClienteInter($credenciais, $transporte, $relogio, new Autenticador($transporte, $relogio)));
    }

    public function testSaldoDaDataEmCentavos(): void
    {
        $saldo = $this->saldo(new Resposta(200, '{"disponivel":152404.89}'), $transporte);
        self::assertSame(15240489, $saldo->disponivelEm(new \DateTimeImmutable('2026-03-17')));
        self::assertStringEndsWith('/banking/v2/saldo?dataSaldo=2026-03-17', $transporte->enviados()[1]->url);
    }

    public function testSaldoDeHojeSemData(): void
    {
        $saldo = $this->saldo(new Resposta(200, '{"disponivel":0}'), $transporte);
        self::assertSame(0, $saldo->disponivelEm());
        self::assertStringEndsWith('/banking/v2/saldo', $transporte->enviados()[1]->url);
    }

    public function testSemDisponivel(): void
    {
        $this->expectException(RespostaInesperada::class);
        $this->saldo(new Resposta(200, '{}'))->disponivelEm();
    }
}
