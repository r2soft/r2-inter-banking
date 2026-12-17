<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

final class Credenciais
{
    public function __construct(
        public readonly string $clientId,
        public readonly string $clientSecret,
        public readonly string $certificadoPem,
        public readonly string $chavePem,
        public readonly Ambiente $ambiente = Ambiente::Producao,
        public readonly ?string $contaCorrente = null,
    ) {
        foreach (['clientId' => $clientId, 'clientSecret' => $clientSecret] as $campo => $valor) {
            if (trim($valor) === '') {
                throw new \InvalidArgumentException("Credencial do Inter sem {$campo}.");
            }
        }
        if (!str_contains($certificadoPem, 'BEGIN CERTIFICATE')) {
            throw new \InvalidArgumentException('O certificado do Inter precisa estar em PEM (BEGIN CERTIFICATE).');
        }
        if (!str_contains($chavePem, 'PRIVATE KEY')) {
            throw new \InvalidArgumentException('A chave do certificado do Inter precisa estar em PEM (PRIVATE KEY).');
        }
    }

    public function __debugInfo(): array
    {
        return [
            'clientId' => $this->clientId,
            'clientSecret' => '***',
            'certificadoPem' => '(' . strlen($this->certificadoPem) . ' bytes)',
            'chavePem' => '***',
            'ambiente' => $this->ambiente->value,
            'contaCorrente' => $this->contaCorrente,
        ];
    }
}
