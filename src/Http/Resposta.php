<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Http;

use R2soft\InterBanking\Falha\RespostaInesperada;

final class Resposta
{
    /** @param array<string,string> $cabecalhos */
    public function __construct(
        public readonly int $status,
        public readonly string $corpo,
        public readonly array $cabecalhos = [],
    ) {
    }

    /** @return array<mixed> */
    public function json(): array
    {
        $dados = json_decode($this->corpo, true);
        if (!is_array($dados)) {
            throw new RespostaInesperada("O Inter respondeu {$this->status} com um corpo que não é JSON.");
        }
        return $dados;
    }

    public function cabecalho(string $nome): ?string
    {
        foreach ($this->cabecalhos as $chave => $valor) {
            if (strcasecmp($chave, $nome) === 0) {
                return $valor;
            }
        }
        return null;
    }
}
