<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Token;

interface CacheDeToken
{
    /** @return array{token: string, expiraEm: float}|null */
    public function ler(string $chave): ?array;

    public function gravar(string $chave, string $token, float $expiraEm): void;

    public function apagar(string $chave): void;
}
