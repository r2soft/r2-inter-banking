<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\Ambiente;
use R2soft\InterBanking\Credenciais;

final class CredenciaisTest extends TestCase
{
    private const CRT = "-----BEGIN CERTIFICATE-----\nAAAA\n-----END CERTIFICATE-----\n";
    private const KEY = "-----BEGIN PRIVATE KEY-----\nBBBB\n-----END PRIVATE KEY-----\n";

    public function testGuardaOsDadosEOAmbientePadraoEProducao(): void
    {
        $c = new Credenciais('id-ficticio', 'segredo-ficticio', self::CRT, self::KEY);
        self::assertSame('id-ficticio', $c->clientId);
        self::assertSame(Ambiente::Producao, $c->ambiente);
        self::assertNull($c->contaCorrente);
        self::assertSame('https://cdpj.partners.bancointer.com.br', $c->ambiente->urlBase());
        self::assertSame('https://cdpj-sandbox.partners.uatinter.co', Ambiente::Sandbox->urlBase());
    }

    public function testRecusaCertificadoSemPem(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Credenciais('id', 'segredo', 'nao e pem', self::KEY);
    }

    public function testRecusaClientIdVazio(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Credenciais(' ', 'segredo', self::CRT, self::KEY);
    }

    public function testNaoMostraSegredosNoDump(): void
    {
        $dump = print_r(new Credenciais('id', 'segredo-ficticio', self::CRT, self::KEY), true);
        self::assertStringNotContainsString('segredo-ficticio', $dump);
        self::assertStringNotContainsString('BBBB', $dump);
    }
}
