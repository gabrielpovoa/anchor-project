<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Session;
use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    public function test_cookie_de_sessao_e_protegido(): void
    {
        $options = Session::options();

        self::assertTrue($options['cookie_httponly']);
        self::assertTrue($options['cookie_secure']);
        self::assertSame('Lax', $options['cookie_samesite']);
        self::assertSame('apito_session', $options['name']);
    }

    public function test_sessao_recusa_id_que_o_servidor_nao_criou(): void
    {
        $options = Session::options();

        self::assertTrue($options['use_strict_mode']);
        self::assertTrue($options['use_only_cookies']);
    }
}
