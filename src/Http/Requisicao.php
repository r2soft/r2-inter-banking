<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Http;

final class Requisicao
{
    /** @param array<string,string> $cabecalhos */
    public function __construct(
        public readonly string $metodo,
        public readonly string $url,
        public readonly array $cabecalhos = [],
        public readonly ?string $corpo = null,
    ) {
    }
}
