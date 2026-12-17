<?php

declare(strict_types=1);

namespace R2soft\InterBanking;

use R2soft\InterBanking\Falha\RespostaInesperada;

final class ConversorDoExtrato
{
    /** @param array<string,mixed> $t */
    public static function linha(array $t): LinhaDoExtrato
    {
        $id = self::texto($t['idTransacao'] ?? null);
        if ($id === null) {
            throw new RespostaInesperada('Lançamento do Inter sem idTransacao.');
        }
        $data = self::data($t['dataTransacao'] ?? null) ?? self::data($t['dataInclusao'] ?? null);
        if ($data === null) {
            throw new RespostaInesperada("Lançamento {$id} do Inter sem data.");
        }
        $direcao = (string)($t['tipoOperacao'] ?? '');
        if ($direcao !== 'C' && $direcao !== 'D') {
            throw new RespostaInesperada("Lançamento {$id} do Inter com tipoOperacao inválido.");
        }
        $titulo = self::texto($t['titulo'] ?? null) ?? '';
        $descricao = self::texto($t['descricao'] ?? null) ?? '';
        $detalhes = is_array($t['detalhes'] ?? null) ? $t['detalhes'] : [];
        $lado = $direcao === 'C' ? 'Pagador' : 'Recebedor';
        $nome = self::texto($detalhes['nome' . $lado] ?? null);
        $documento = self::texto($detalhes['cpfCnpj' . $lado] ?? null);
        if ($direcao === 'D' && $nome === null) {
            $nome = self::texto($detalhes['nomeDestinatario'] ?? null);
            $documento = self::texto($detalhes['cpfCnpj'] ?? null);
        }
        $inclusao = self::texto($t['dataInclusao'] ?? null);

        return new LinhaDoExtrato(
            $id,
            $data,
            $inclusao !== null && preg_match('/^(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/', $inclusao, $m) ? str_replace('T', ' ', $m[1]) : null,
            $direcao,
            self::centavos($t['valor'] ?? ''),
            self::texto($t['tipoTransacao'] ?? null) ?? '',
            $titulo,
            $descricao,
            $descricao !== '' ? "{$titulo}: \"{$descricao}\"" : $titulo,
            $detalhes,
            self::texto($detalhes['endToEndId'] ?? null),
            self::texto($t['numeroDocumento'] ?? null),
            self::texto($detalhes['descricaoPix'] ?? null) ?? self::texto($detalhes['detalheDescricao'] ?? null),
            $nome,
            $documento !== null ? preg_replace('/\D+/', '', $documento) : null,
        );
    }

    public static function centavos(string|int|float $valor): int
    {
        if (is_int($valor)) {
            return $valor * 100;
        }
        if (is_float($valor)) {
            return (int)round($valor * 100);
        }
        $valor = trim($valor);
        if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $valor)) {
            throw new RespostaInesperada("Valor do Inter fora do formato esperado: {$valor}");
        }
        $negativo = str_starts_with($valor, '-');
        [$inteiro, $fracao] = array_pad(explode('.', ltrim($valor, '-'), 2), 2, '0');
        $centavos = (int)$inteiro * 100 + (int)str_pad($fracao, 2, '0');
        return $negativo ? -$centavos : $centavos;
    }

    private static function texto(mixed $valor): ?string
    {
        if (!is_scalar($valor)) {
            return null;
        }
        $valor = trim((string)$valor);
        return $valor === '' ? null : $valor;
    }

    private static function data(mixed $valor): ?string
    {
        $valor = self::texto($valor);
        return $valor !== null && preg_match('/^(\d{4}-\d{2}-\d{2})/', $valor, $m) ? $m[1] : null;
    }
}
