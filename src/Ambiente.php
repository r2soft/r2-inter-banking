<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

enum Ambiente: string
{
    case Producao = 'producao';
    case Sandbox = 'sandbox';

    public function urlBase(): string
    {
        return match ($this) {
            self::Producao => 'https://cdpj.partners.bancointer.com.br',
            self::Sandbox => 'https://cdpj-sandbox.partners.uatinter.co',
        };
    }
}
