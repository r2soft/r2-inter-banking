<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

final class LinhaDoExtrato
{
    /** @param array<string,mixed> $detalhes */
    public function __construct(
        public readonly string $id,
        public readonly string $data,
        public readonly ?string $dataHora,
        public readonly string $direcao,
        public readonly int $valorCentavos,
        public readonly string $tipoTransacao,
        public readonly string $titulo,
        public readonly string $descricao,
        public readonly string $memo,
        public readonly array $detalhes,
        public readonly ?string $endToEndId,
        public readonly ?string $numeroDocumento,
        public readonly ?string $descricaoInformada,
        public readonly ?string $nomeContraparte,
        public readonly ?string $documentoContraparte,
    ) {
    }

    public function valorComSinal(): int
    {
        return $this->direcao === 'D' ? -$this->valorCentavos : $this->valorCentavos;
    }
}
