<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests\Token;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\Credenciais;
use R2soft\InterBanking\Falha\CertificadoInvalido;
use R2soft\InterBanking\Falha\CredencialRecusada;
use R2soft\InterBanking\Falha\IndisponivelNoBanco;
use R2soft\InterBanking\Http\FalhaDeTransporte;
use R2soft\InterBanking\Http\Resposta;
use R2soft\InterBanking\Tests\Apoio\RelogioFalso;
use R2soft\InterBanking\Tests\Apoio\TransporteFalso;
use R2soft\InterBanking\Token\Autenticador;

final class AutenticadorTest extends TestCase
{
    private function credenciais(): Credenciais
    {
        return new Credenciais('id-ficticio', 'segredo-ficticio',
            "-----BEGIN CERTIFICATE-----\nAAAA\n-----END CERTIFICATE-----\n",
            "-----BEGIN PRIVATE KEY-----\nBBBB\n-----END PRIVATE KEY-----\n");
    }

    private function tokenOk(string $token = 'tok-1'): Resposta
    {
        return new Resposta(200, json_encode(['access_token' => $token, 'token_type' => 'Bearer', 'expires_in' => 3600, 'scope' => 'extrato.read']));
    }

    public function testPedeOTokenComClientCredentialsEReaproveitaDoCache(): void
    {
        $transporte = new TransporteFalso();
        $transporte->fila($this->tokenOk());
        $relogio = new RelogioFalso();
        $auth = new Autenticador($transporte, $relogio);

        self::assertSame('tok-1', $auth->token($this->credenciais()));
        $relogio->avancar(3000);
        self::assertSame('tok-1', $auth->token($this->credenciais()));

        self::assertCount(1, $transporte->enviados());
        $req = $transporte->enviados()[0];
        self::assertSame('POST', $req->metodo);
        self::assertSame('https://cdpj.partners.bancointer.com.br/oauth/v2/token', $req->url);
        self::assertSame('application/x-www-form-urlencoded', $req->cabecalhos['Content-Type']);
        parse_str((string)$req->corpo, $corpo);
        self::assertSame(['client_id' => 'id-ficticio', 'client_secret' => 'segredo-ficticio',
            'grant_type' => 'client_credentials', 'scope' => 'extrato.read'], $corpo);
    }

    public function testRenovaUmMinutoAntesDeVencer(): void
    {
        $transporte = new TransporteFalso();
        $transporte->fila($this->tokenOk('tok-1'), $this->tokenOk('tok-2'));
        $relogio = new RelogioFalso();
        $auth = new Autenticador($transporte, $relogio);
        $auth->token($this->credenciais());
        $relogio->avancar(3541);
        self::assertSame('tok-2', $auth->token($this->credenciais()));
    }

    public function testCredencialRecusadaEm401(): void
    {
        $transporte = new TransporteFalso();
        $transporte->fila(new Resposta(401, '{"title":"Unauthorized"}'));
        $this->expectException(CredencialRecusada::class);
        (new Autenticador($transporte, new RelogioFalso()))->token($this->credenciais());
    }

    public function testFalhaDeCertificadoViraCertificadoInvalido(): void
    {
        $transporte = new TransporteFalso();
        $transporte->fila(new FalhaDeTransporte('SSL: certificate expired', true));
        $this->expectException(CertificadoInvalido::class);
        (new Autenticador($transporte, new RelogioFalso()))->token($this->credenciais());
    }

    public function testFalhaDeRedeViraIndisponivel(): void
    {
        $transporte = new TransporteFalso();
        $transporte->fila(new FalhaDeTransporte('Could not resolve host', false));
        $this->expectException(IndisponivelNoBanco::class);
        (new Autenticador($transporte, new RelogioFalso()))->token($this->credenciais());
    }
}
