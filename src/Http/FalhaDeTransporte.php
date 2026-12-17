<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Http;

final class FalhaDeTransporte extends \RuntimeException
{
    public function __construct(string $mensagem, public readonly bool $deCertificado)
    {
        parent::__construct($mensagem);
    }
}
