<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Token;

final class CacheEmMemoria implements CacheDeToken
{
    /** @var array<string, array{token: string, expiraEm: float}> */
    private array $itens = [];

    public function ler(string $chave): ?array
    {
        return $this->itens[$chave] ?? null;
    }

    public function gravar(string $chave, string $token, float $expiraEm): void
    {
        $this->itens[$chave] = ['token' => $token, 'expiraEm' => $expiraEm];
    }

    public function apagar(string $chave): void
    {
        unset($this->itens[$chave]);
    }
}
