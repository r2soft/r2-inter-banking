<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Http;

use R2soft\InterBanking\Credenciais;

final class CurlTransporte implements Transporte
{
    /** Erros do libcurl que indicam problema no certificado ou na chave do cliente. */
    private const ERROS_DE_CERTIFICADO = [35, 58, 59, 60, 66, 77, 80, 83, 90, 91];

    public function __construct(private readonly int $timeoutSegundos = 30)
    {
    }

    public function enviar(Requisicao $requisicao, Credenciais $credenciais): Resposta
    {
        $cabecalhos = [];
        $curl = curl_init();
        curl_setopt_array($curl, $this->opcoes($requisicao, $credenciais) + [
            CURLOPT_HEADERFUNCTION => static function ($c, string $linha) use (&$cabecalhos): int {
                $partes = explode(':', $linha, 2);
                if (count($partes) === 2) {
                    $cabecalhos[trim($partes[0])] = trim($partes[1]);
                }
                return strlen($linha);
            },
        ]);
        $corpo = curl_exec($curl);
        $erro = curl_errno($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $mensagem = curl_error($curl);
        curl_close($curl);

        if ($corpo === false || $erro !== 0) {
            throw new FalhaDeTransporte("Falha ao falar com o Inter: {$mensagem}", in_array($erro, self::ERROS_DE_CERTIFICADO, true));
        }
        return new Resposta($status, (string)$corpo, $cabecalhos);
    }

    /** @return array<int,mixed> */
    public function opcoes(Requisicao $requisicao, Credenciais $credenciais): array
    {
        $cabecalhos = [];
        foreach ($requisicao->cabecalhos as $nome => $valor) {
            $cabecalhos[] = "{$nome}: {$valor}";
        }
        $opcoes = [
            CURLOPT_URL => $requisicao->url,
            CURLOPT_CUSTOMREQUEST => $requisicao->metodo,
            CURLOPT_HTTPHEADER => $cabecalhos,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSegundos,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLCERTTYPE => 'PEM',
            CURLOPT_SSLCERT_BLOB => $credenciais->certificadoPem,
            CURLOPT_SSLKEYTYPE => 'PEM',
            CURLOPT_SSLKEY_BLOB => $credenciais->chavePem,
        ];
        if ($requisicao->corpo !== null) {
            $opcoes[CURLOPT_POSTFIELDS] = $requisicao->corpo;
        }
        return $opcoes;
    }
}
