<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\ClienteInter;
use R2soft\InterBanking\Credenciais;
use R2soft\InterBanking\Falha\CredencialRecusada;
use R2soft\InterBanking\Falha\IndisponivelNoBanco;
use R2soft\InterBanking\Falha\LimiteExcedido;
use R2soft\InterBanking\Http\Resposta;
use R2soft\InterBanking\Tests\Apoio\RelogioFalso;
use R2soft\InterBanking\Tests\Apoio\TransporteFalso;
use R2soft\InterBanking\Token\Autenticador;

final class ClienteInterTest extends TestCase
{
    private TransporteFalso $transporte;
    private RelogioFalso $relogio;

    private function cliente(?string $conta = null): ClienteInter
    {
        $this->transporte = new TransporteFalso();
        $this->relogio = new RelogioFalso();
        $credenciais = new Credenciais('id', 'segredo',
            "-----BEGIN CERTIFICATE-----\nAAAA\n-----END CERTIFICATE-----\n",
            "-----BEGIN PRIVATE KEY-----\nBBBB\n-----END PRIVATE KEY-----\n", contaCorrente: $conta);
        return new ClienteInter($credenciais, $this->transporte, $this->relogio,
            new Autenticador($this->transporte, $this->relogio));
    }

    private static function token(string $t = 'tok'): Resposta
    {
        return new Resposta(200, json_encode(['access_token' => $t, 'expires_in' => 3600]));
    }

    public function testGetComBearerQueryEContaCorrente(): void
    {
        $cliente = $this->cliente('1234567');
        $this->transporte->fila(self::token(), new Resposta(200, '{"disponivel":10.5}'));

        self::assertSame(['disponivel' => 10.5], $cliente->get('/banking/v2/saldo', ['dataSaldo' => '2026-01-31']));
        $req = $this->transporte->enviados()[1];
        self::assertSame('GET', $req->metodo);
        self::assertSame('https://cdpj.partners.bancointer.com.br/banking/v2/saldo?dataSaldo=2026-01-31', $req->url);
        self::assertSame('Bearer tok', $req->cabecalhos['Authorization']);
        self::assertSame('1234567', $req->cabecalhos['x-conta-corrente']);
    }

    public function testSemContaCorrenteNaoMandaOCabecalho(): void
    {
        $cliente = $this->cliente();
        $this->transporte->fila(self::token(), new Resposta(200, '{}'));
        $cliente->get('/banking/v2/saldo');
        self::assertArrayNotHasKey('x-conta-corrente', $this->transporte->enviados()[1]->cabecalhos);
    }

    public function test401RenovaOTokenUmaVez(): void
    {
        $cliente = $this->cliente();
        $this->transporte->fila(self::token('velho'), new Resposta(401, '{}'), self::token('novo'), new Resposta(200, '{"ok":true}'));
        self::assertSame(['ok' => true], $cliente->get('/banking/v2/saldo'));
        self::assertSame('Bearer novo', $this->transporte->enviados()[3]->cabecalhos['Authorization']);
    }

    public function test403ECredencialRecusada(): void
    {
        $cliente = $this->cliente();
        $this->transporte->fila(self::token(), new Resposta(403, '{}'));
        $this->expectException(CredencialRecusada::class);
        $cliente->get('/banking/v2/saldo');
    }

    public function test429EsperaRetryAfterERepete(): void
    {
        $cliente = $this->cliente();
        $this->transporte->fila(self::token(), new Resposta(429, '{}', ['Retry-After' => '5']), new Resposta(200, '{"ok":true}'));
        self::assertSame(['ok' => true], $cliente->get('/banking/v2/saldo'));
        self::assertContains(5.0, $this->relogio->esperas());
    }

    public function test429QuatroVezesViraLimiteExcedido(): void
    {
        $cliente = $this->cliente();
        $this->transporte->fila(self::token(), new Resposta(429, '{}'), new Resposta(429, '{}'), new Resposta(429, '{}'), new Resposta(429, '{}'));
        $this->expectException(LimiteExcedido::class);
        $cliente->get('/banking/v2/saldo');
    }

    public function test5xxViraIndisponivel(): void
    {
        $cliente = $this->cliente();
        $this->transporte->fila(self::token(), new Resposta(503, 'fora'));
        $this->expectException(IndisponivelNoBanco::class);
        $cliente->get('/banking/v2/saldo');
    }
}
