<?php

declare(strict_types=1);

namespace R2soft\InterBanking\Http;

use R2soft\InterBanking\Credenciais;

interface Transporte
{
    /** @throws FalhaDeTransporte quando não há resposta HTTP (rede, TLS, timeout) */
    public function enviar(Requisicao $requisicao, Credenciais $credenciais): Resposta;
}
