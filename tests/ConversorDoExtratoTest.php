<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Tests;

use PHPUnit\Framework\TestCase;
use R2soft\InterBanking\ConversorDoExtrato;
use R2soft\InterBanking\Falha\RespostaInesperada;

final class ConversorDoExtratoTest extends TestCase
{
    /** @return list<array<string,mixed>> */
    private static function exemplos(): array
    {
        return json_decode((string)file_get_contents(__DIR__ . '/Exemplos/transacoes.json'), true);
    }

    public function testPixEnviadoTemRecebedorComoContraparte(): void
    {
        $l = ConversorDoExtrato::linha(self::exemplos()[0]);
        self::assertSame('ID-FICT-0001', $l->id);
        self::assertSame('2026-03-10', $l->data);
        self::assertSame('D', $l->direcao);
        self::assertSame(15075, $l->valorCentavos);
        self::assertSame(-15075, $l->valorComSinal());
        self::assertSame('PIX', $l->tipoTransacao);
        self::assertSame('Pix enviado: "Maria Exemplo"', $l->memo);
        self::assertSame('E00000000202603101402abcDEF12345', $l->endToEndId);
        self::assertSame('Aluguel de março', $l->descricaoInformada);
        self::assertSame('Maria Exemplo', $l->nomeContraparte);
        self::assertSame('12345678909', $l->documentoContraparte);
        self::assertSame('2026-03-10 14:02:11', $l->dataHora);
        self::assertSame('DEF1234', $l->numeroDocumento);
        self::assertSame('Pix enviado', $l->titulo);
    }

    public function testPixRecebidoTemPagadorComoContraparte(): void
    {
        $l = ConversorDoExtrato::linha(self::exemplos()[1]);
        self::assertSame('C', $l->direcao);
        self::assertSame(250000, $l->valorComSinal());
        self::assertSame('Intermediadora Exemplo S.A.', $l->nomeContraparte);
        self::assertSame('44555666000177', $l->documentoContraparte);
        self::assertNull($l->descricaoInformada);
        self::assertSame(250000, $l->valorCentavos);
    }

    public function testPagamentoUsaDestinatarioEDescricaoDoUsuario(): void
    {
        $l = ConversorDoExtrato::linha(self::exemplos()[2]);
        self::assertNull($l->endToEndId);
        self::assertSame(8990, $l->valorCentavos);
        self::assertSame('Provedor Exemplo', $l->nomeContraparte);
        self::assertSame('98765432000110', $l->documentoContraparte);
        self::assertSame('Internet de março', $l->descricaoInformada);
        self::assertSame('00000000000000000000000000000000000000000000000', $l->detalhes['linhaDigitavel']);
    }

    public function testSemDetalhesSemDescricaoEDataDeInclusao(): void
    {
        $l = ConversorDoExtrato::linha(self::exemplos()[3]);
        self::assertSame('2026-03-12', $l->data);
        self::assertNull($l->dataHora);
        self::assertSame(500, $l->valorCentavos);
        self::assertSame('Tarifa', $l->memo);
        self::assertSame([], $l->detalhes);
    }

    public function testCentavos(): void
    {
        self::assertSame(22400, ConversorDoExtrato::centavos('224.00'));
        self::assertSame(22400, ConversorDoExtrato::centavos('224.0'));
        self::assertSame(22400, ConversorDoExtrato::centavos(224));
        self::assertSame(22450, ConversorDoExtrato::centavos(224.5));
        self::assertSame(1, ConversorDoExtrato::centavos('0.01'));
        self::assertSame(2594273, ConversorDoExtrato::centavos('25942.73'));
    }

    public function testCentavosRecusaVirgula(): void
    {
        $this->expectException(RespostaInesperada::class);
        ConversorDoExtrato::centavos('1.234,56');
    }

    public function testSemIdTransacaoERespostaInesperada(): void
    {
        $t = self::exemplos()[0];
        unset($t['idTransacao']);
        $this->expectException(RespostaInesperada::class);
        ConversorDoExtrato::linha($t);
    }

    public function testTipoOperacaoInvalido(): void
    {
        $t = self::exemplos()[0];
        $t['tipoOperacao'] = 'X';
        $this->expectException(RespostaInesperada::class);
        ConversorDoExtrato::linha($t);
    }
}
