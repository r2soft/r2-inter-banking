<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\ClienteInter;
use R2soft\InterBanking\Credenciais;
use R2soft\InterBanking\Extrato;
use R2soft\InterBanking\Http\Resposta;
use R2soft\InterBanking\Tests\Apoio\RelogioFalso;
use R2soft\InterBanking\Tests\Apoio\TransporteFalso;
use R2soft\InterBanking\Token\Autenticador;

final class ExtratoTest extends TestCase
{
    private TransporteFalso $transporte;

    private function extrato(): Extrato
    {
        $this->transporte = new TransporteFalso();
        $relogio = new RelogioFalso();
        $credenciais = new Credenciais('id', 'segredo',
            "-----BEGIN CERTIFICATE-----\nAAAA\n-----END CERTIFICATE-----\n",
            "-----BEGIN PRIVATE KEY-----\nBBBB\n-----END PRIVATE KEY-----\n");
        $this->transporte->fila(new Resposta(200, json_encode(['access_token' => 'tok', 'expires_in' => 3600])));
        return new Extrato(new ClienteInter($credenciais, $this->transporte, $relogio, new Autenticador($this->transporte, $relogio)), 2);
    }

    private static function pagina(array $ids, int $pagina, int $total): Resposta
    {
        $transacoes = array_map(static fn (string $id): array => [
            'idTransacao' => $id, 'dataTransacao' => '2026-03-10', 'tipoTransacao' => 'PIX',
            'tipoOperacao' => 'C', 'valor' => '1.00', 'titulo' => 'Pix recebido', 'descricao' => 'X',
        ], $ids);
        return new Resposta(200, json_encode([
            'totalPaginas' => $total, 'primeiraPagina' => $pagina === 0, 'ultimaPagina' => $pagina === $total - 1,
            'transacoes' => $transacoes,
        ]));
    }

    public function testPercorreAsPaginas(): void
    {
        $extrato = $this->extrato();
        $this->transporte->fila(self::pagina(['A', 'B'], 0, 2), self::pagina(['C'], 1, 2));

        $ids = array_map(fn ($l) => $l->id, iterator_to_array($extrato->linhas(
            new \DateTimeImmutable('2026-03-01'), new \DateTimeImmutable('2026-03-31')), false));

        self::assertSame(['A', 'B', 'C'], $ids);
        $urls = array_map(fn ($r) => $r->url, array_slice($this->transporte->enviados(), 1));
        self::assertStringContainsString('dataInicio=2026-03-01&dataFim=2026-03-31&pagina=0&tamanhoPagina=2', $urls[0]);
        self::assertStringContainsString('pagina=1', $urls[1]);
    }

    public function testDivideEmBlocosDe90Dias(): void
    {
        $extrato = $this->extrato();
        $this->transporte->fila(self::pagina([], 0, 1), self::pagina([], 0, 1));

        iterator_to_array($extrato->linhas(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-04-15')), false);

        $urls = array_map(fn ($r) => $r->url, array_slice($this->transporte->enviados(), 1));
        self::assertCount(2, $urls);
        self::assertStringContainsString('dataInicio=2026-01-01&dataFim=2026-03-31', $urls[0]);
        self::assertStringContainsString('dataInicio=2026-04-01&dataFim=2026-04-15', $urls[1]);
    }

    public function testFimAntesDoInicio(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        iterator_to_array($this->extrato()->linhas(new \DateTimeImmutable('2026-03-02'), new \DateTimeImmutable('2026-03-01')));
    }
}
