<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Token;

use R2soft\InterBanking\Credenciais;
use R2soft\InterBanking\Falha\CertificadoInvalido;
use R2soft\InterBanking\Falha\CredencialRecusada;
use R2soft\InterBanking\Falha\IndisponivelNoBanco;
use R2soft\InterBanking\Falha\LimiteExcedido;
use R2soft\InterBanking\Falha\RespostaInesperada;
use R2soft\InterBanking\Http\FalhaDeTransporte;
use R2soft\InterBanking\Http\Requisicao;
use R2soft\InterBanking\Http\Transporte;
use R2soft\InterBanking\Relogio;
use R2soft\InterBanking\Ritmo;

final class Autenticador
{
    private const MARGEM_SEGUNDOS = 60;

    private readonly CacheDeToken $cache;
    private readonly Ritmo $ritmo;

    public function __construct(
        private readonly Transporte $transporte,
        private readonly Relogio $relogio,
        ?CacheDeToken $cache = null,
    ) {
        $this->cache = $cache ?? new CacheEmMemoria();
        $this->ritmo = new Ritmo($relogio, 5);
    }

    public function token(Credenciais $credenciais, string $escopo = 'extrato.read'): string
    {
        $chave = $this->chave($credenciais, $escopo);
        $guardado = $this->cache->ler($chave);
        if ($guardado !== null && $guardado['expiraEm'] - self::MARGEM_SEGUNDOS > $this->relogio->agora()) {
            return $guardado['token'];
        }

        $this->ritmo->aguardarVez();
        $corpo = http_build_query([
            'client_id' => $credenciais->clientId,
            'client_secret' => $credenciais->clientSecret,
            'grant_type' => 'client_credentials',
            'scope' => $escopo,
        ]);
        try {
            $resposta = $this->transporte->enviar(new Requisicao('POST', $credenciais->ambiente->urlBase() . '/oauth/v2/token',
                ['Content-Type' => 'application/x-www-form-urlencoded'], $corpo), $credenciais);
        } catch (FalhaDeTransporte $e) {
            throw $e->deCertificado
                ? new CertificadoInvalido('O Inter recusou o certificado da integração: ' . $e->getMessage(), 0, $e)
                : new IndisponivelNoBanco('Não foi possível falar com o Inter: ' . $e->getMessage(), 0, $e);
        }

        if (in_array($resposta->status, [400, 401, 403], true)) {
            throw new CredencialRecusada("O Inter recusou o Client ID/Secret ou o escopo {$escopo} (HTTP {$resposta->status}).");
        }
        if ($resposta->status === 429) {
            throw new LimiteExcedido('Limite de pedidos de token do Inter atingido.', (int)($resposta->cabecalho('Retry-After') ?? 60));
        }
        if ($resposta->status >= 500) {
            throw new IndisponivelNoBanco("O Inter respondeu {$resposta->status} ao pedir o token.");
        }
        $dados = $resposta->json();
        if (!isset($dados['access_token']) || !is_string($dados['access_token'])) {
            throw new RespostaInesperada('Resposta do token do Inter sem access_token.');
        }
        $expiraEm = $this->relogio->agora() + (int)($dados['expires_in'] ?? 3600);
        $this->cache->gravar($chave, $dados['access_token'], $expiraEm);
        return $dados['access_token'];
    }

    public function descartar(Credenciais $credenciais, string $escopo = 'extrato.read'): void
    {
        $this->cache->apagar($this->chave($credenciais, $escopo));
    }

    private function chave(Credenciais $credenciais, string $escopo): string
    {
        return hash('sha256', $credenciais->ambiente->urlBase() . '|' . $credenciais->clientId . '|' . $escopo);
    }
}
