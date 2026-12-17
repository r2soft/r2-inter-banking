# inter-banking

Cliente PHP da **API Banking v2 do Banco Inter** (conta PJ) para ler o **extrato enriquecido** e o **saldo**.

- Autenticação OAuth (`client_credentials`) com **mTLS**: certificado e chave passados em memória, sem arquivo temporário.
- Token guardado em cache até vencer; ritmo de chamadas dentro dos limites do Inter; repetição em `429`.
- Cada lançamento vira uma `LinhaDoExtrato` com valor em centavos, data e hora, descrição informada no Pix ou no pagamento, E2E e nome/CPF/CNPJ da contraparte.
- **Só leitura.** O pacote não grava nada: quem usa decide onde guardar as linhas.

Requer PHP 8.1+ com `ext-curl` (libcurl 7.71+) e `ext-json`. Sem dependências de runtime.

## Instalação

```sh
composer require r2soft/inter-banking
```

## Credenciais

No Internet Banking PJ do Inter: **Integrar → Nova integração**, marcando a permissão de **extrato e saldo** (`extrato.read`). Depois da aprovação, baixe o pacote com o certificado (`.crt`) e a chave (`.key`) e anote o **Client ID** e o **Client Secret**. O Client Secret só aparece nesse momento. O certificado vale um ano.

Guarde tudo fora do código-fonte e do controle de versão.

## Uso

```php
use R2soft\InterBanking\{ClienteInter, Credenciais, Extrato, Saldo};

$cliente = new ClienteInter(new Credenciais(
    getenv('INTER_CLIENT_ID'),
    getenv('INTER_CLIENT_SECRET'),
    file_get_contents('/caminho/seguro/inter.crt'),
    file_get_contents('/caminho/seguro/inter.key'),
));

foreach ((new Extrato($cliente))->linhas(new DateTimeImmutable('2026-03-01'), new DateTimeImmutable('2026-03-31')) as $linha) {
    printf(
        "%s %s %s %d %s\n",
        $linha->data,
        $linha->dataHora ?? '',
        $linha->direcao,                       // C = entrada, D = saída
        $linha->valorCentavos,                 // sempre positivo; valorComSinal() dá o sinal
        $linha->descricaoInformada ?? $linha->memo,
    );
}

echo (new Saldo($cliente))->disponivelEm(new DateTimeImmutable('2026-03-31')), "\n"; // centavos
```

Períodos maiores que 90 dias são divididos automaticamente, e todas as páginas são percorridas.

Para uma integração que atende várias contas, informe a conta corrente (`x-conta-corrente`):

```php
new Credenciais($id, $secret, $crt, $key, contaCorrente: '1234567');
```

Para o sandbox do Inter: `ambiente: Ambiente::Sandbox`.

### `LinhaDoExtrato`

| Campo | Conteúdo |
|---|---|
| `id` | `idTransacao` do Inter |
| `data`, `dataHora` | `AAAA-MM-DD` e `AAAA-MM-DD HH:MM:SS` (hora de inclusão do lançamento no banco) |
| `direcao`, `valorCentavos` | `C`/`D` e valor positivo em centavos |
| `tipoTransacao`, `titulo`, `descricao`, `memo` | como o Inter informa; `memo` imita o texto do OFX |
| `descricaoInformada` | descrição digitada no Pix ou no pagamento de boleto/convênio |
| `endToEndId`, `numeroDocumento` | identificação do Pix |
| `nomeContraparte`, `documentoContraparte` | quem pagou (entrada) ou recebeu (saída); documento só com dígitos |
| `detalhes` | bloco `detalhes` completo, como veio do Inter |

## Falhas

Todas estendem `R2soft\InterBanking\Falha\FalhaDoInter`:

| Exceção | Quando |
|---|---|
| `CredencialRecusada` | Client ID/Secret errado, integração sem a permissão ou token recusado |
| `CertificadoInvalido` | o Inter recusou o certificado ou a chave (vencido, revogado, par errado) |
| `LimiteExcedido` | limite de chamadas atingido mesmo depois das repetições; `segundosParaTentar` |
| `IndisponivelNoBanco` | erro de rede ou `5xx` |
| `RespostaInesperada` | resposta fora do formato esperado |

## Limites do Inter respeitados

- Período máximo de 90 dias por consulta.
- 10 chamadas por minuto por endpoint e 5 pedidos de token por minuto, por instância de `ClienteInter`.
- Token válido por 1 hora (renovado 1 minuto antes).

## Testes

```sh
composer install
vendor/bin/phpunit
```

Os testes não acessam a rede e usam dados fictícios.

## Licença

MIT. Veja [LICENSE](LICENSE).
