<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests\Http;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\Credenciais;
use R2soft\InterBanking\Falha\RespostaInesperada;
use R2soft\InterBanking\Http\CurlTransporte;
use R2soft\InterBanking\Http\Requisicao;
use R2soft\InterBanking\Http\Resposta;

final class CurlTransporteTest extends TestCase
{
    public function testOpcoesLevamCertificadoEChaveEmMemoriaEOsCabecalhos(): void
    {
        $credenciais = new Credenciais('id', 'segredo',
            "-----BEGIN CERTIFICATE-----\nAAAA\n-----END CERTIFICATE-----\n",
            "-----BEGIN PRIVATE KEY-----\nBBBB\n-----END PRIVATE KEY-----\n");
        $opcoes = (new CurlTransporte(12))->opcoes(
            new Requisicao('POST', 'https://exemplo.test/x', ['Content-Type' => 'application/json'], '{}'),
            $credenciais
        );

        self::assertSame($credenciais->certificadoPem, $opcoes[CURLOPT_SSLCERT_BLOB]);
        self::assertSame($credenciais->chavePem, $opcoes[CURLOPT_SSLKEY_BLOB]);
        self::assertSame('PEM', $opcoes[CURLOPT_SSLCERTTYPE]);
        self::assertSame('POST', $opcoes[CURLOPT_CUSTOMREQUEST]);
        self::assertSame('{}', $opcoes[CURLOPT_POSTFIELDS]);
        self::assertSame(['Content-Type: application/json'], $opcoes[CURLOPT_HTTPHEADER]);
        self::assertSame(12, $opcoes[CURLOPT_TIMEOUT]);
        self::assertTrue($opcoes[CURLOPT_SSL_VERIFYPEER]);
    }

    public function testRespostaJsonECabecalhoSemDiferenciarMaiusculas(): void
    {
        $r = new Resposta(200, '{"a":1}', ['Retry-After' => '7']);
        self::assertSame(['a' => 1], $r->json());
        self::assertSame('7', $r->cabecalho('retry-after'));
        self::assertNull($r->cabecalho('x-nada'));
    }

    public function testRespostaQueNaoEJsonLancaRespostaInesperada(): void
    {
        $this->expectException(RespostaInesperada::class);
        (new Resposta(200, '<html>'))->json();
    }
}
