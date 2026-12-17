<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

use R2soft\InterBanking\Falha\CertificadoInvalido;
use R2soft\InterBanking\Falha\CredencialRecusada;
use R2soft\InterBanking\Falha\IndisponivelNoBanco;
use R2soft\InterBanking\Falha\LimiteExcedido;
use R2soft\InterBanking\Falha\RespostaInesperada;
use R2soft\InterBanking\Http\CurlTransporte;
use R2soft\InterBanking\Http\FalhaDeTransporte;
use R2soft\InterBanking\Http\Requisicao;
use R2soft\InterBanking\Http\Resposta;
use R2soft\InterBanking\Http\Transporte;
use R2soft\InterBanking\Token\Autenticador;

final class ClienteInter
{
    private const CHAMADAS_POR_MINUTO = 10;
    private const TENTATIVAS_EM_429 = 3;

    private readonly Transporte $transporte;
    private readonly Relogio $relogio;
    private readonly Autenticador $autenticador;
    /** @var array<string, Ritmo> */
    private array $ritmos = [];

    public function __construct(
        private readonly Credenciais $credenciais,
        ?Transporte $transporte = null,
        ?Relogio $relogio = null,
        ?Autenticador $autenticador = null,
    ) {
        $this->transporte = $transporte ?? new CurlTransporte();
        $this->relogio = $relogio ?? new RelogioDoSistema();
        $this->autenticador = $autenticador ?? new Autenticador($this->transporte, $this->relogio);
    }

    public function credenciais(): Credenciais
    {
        return $this->credenciais;
    }

    /**
     * @param array<string, scalar> $consulta
     * @return array<mixed>
     */
    public function get(string $caminho, array $consulta = []): array
    {
        $url = $this->credenciais->ambiente->urlBase() . $caminho . ($consulta ? '?' . http_build_query($consulta) : '');
        $renovouToken = false;
        $tentativas429 = 0;

        while (true) {
            $this->ritmo($caminho)->aguardarVez();
            $resposta = $this->enviar($url);

            if ($resposta->status === 401 && !$renovouToken) {
                $this->autenticador->descartar($this->credenciais);
                $renovouToken = true;
                continue;
            }
            if ($resposta->status === 429) {
                $espera = (int)($resposta->cabecalho('Retry-After') ?? 60);
                if (++$tentativas429 > self::TENTATIVAS_EM_429) {
                    throw new LimiteExcedido("Limite de chamadas do Inter atingido em {$caminho}.", $espera);
                }
                $this->relogio->esperar((float)$espera);
                continue;
            }
            return $this->interpretar($resposta, $caminho);
        }
    }

    private function enviar(string $url): Resposta
    {
        $cabecalhos = [
            'Authorization' => 'Bearer ' . $this->autenticador->token($this->credenciais),
            'Accept' => 'application/json',
        ];
        if ($this->credenciais->contaCorrente !== null) {
            $cabecalhos['x-conta-corrente'] = $this->credenciais->contaCorrente;
        }
        try {
            return $this->transporte->enviar(new Requisicao('GET', $url, $cabecalhos), $this->credenciais);
        } catch (FalhaDeTransporte $e) {
            throw $e->deCertificado
                ? new CertificadoInvalido('O Inter recusou o certificado da integração: ' . $e->getMessage(), 0, $e)
                : new IndisponivelNoBanco('Não foi possível falar com o Inter: ' . $e->getMessage(), 0, $e);
        }
    }

    /** @return array<mixed> */
    private function interpretar(Resposta $resposta, string $caminho): array
    {
        if ($resposta->status === 401) {
            throw new CredencialRecusada("O Inter recusou o token em {$caminho} (HTTP 401).");
        }
        if ($resposta->status === 403) {
            throw new CredencialRecusada("A integração do Inter não tem permissão para {$caminho} (HTTP 403).");
        }
        if ($resposta->status >= 500) {
            throw new IndisponivelNoBanco("O Inter respondeu {$resposta->status} em {$caminho}.");
        }
        if ($resposta->status >= 400) {
            throw new RespostaInesperada("O Inter respondeu {$resposta->status} em {$caminho}: " . mb_substr($resposta->corpo, 0, 300));
        }
        return $resposta->json();
    }

    private function ritmo(string $caminho): Ritmo
    {
        return $this->ritmos[$caminho] ??= new Ritmo($this->relogio, self::CHAMADAS_POR_MINUTO);
    }
}
