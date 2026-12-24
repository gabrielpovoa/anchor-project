<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\Crypto;
use App\Security\CryptoException;
use PHPUnit\Framework\TestCase;

final class CryptoTest extends TestCase
{
    private Crypto $crypto;

    protected function setUp(): void
    {
        $this->crypto = new Crypto(random_bytes(32));
    }

    public function test_ca01_chave_com_tamanho_errado_e_recusada(): void
    {
        $this->expectException(CryptoException::class);

        new Crypto(random_bytes(16));
    }

    public function test_ca02_resultado_nao_contem_o_texto_original(): void
    {
        $stored = $this->crypto->encrypt('Ana Souza');

        self::assertStringNotContainsString('Ana Souza', $stored);
    }

    public function test_ca03_mesmo_texto_gera_resultados_diferentes(): void
    {
        self::assertNotSame($this->crypto->encrypt('Ana'), $this->crypto->encrypt('Ana'));
    }

    public function test_ca04_resultado_tem_o_texto_mais_40_bytes(): void
    {
        $stored = $this->crypto->encrypt('Ana');

        self::assertSame(strlen('Ana') + 40, strlen($stored));
    }

    public function test_ca05_decrypt_devolve_o_texto_original(): void
    {
        $plain = 'Denúncia de José 🚨';

        self::assertSame($plain, $this->crypto->decrypt($this->crypto->encrypt($plain)));
    }

    public function test_ca06_byte_alterado_e_recusado(): void
    {
        $stored = $this->crypto->encrypt('Ana');
        $last = strlen($stored) - 1;
        $stored[$last] = chr(ord($stored[$last]) ^ 1);

        $this->expectException(CryptoException::class);

        $this->crypto->decrypt($stored);
    }

    public function test_ca07_outra_chave_e_recusada(): void
    {
        $stored = $this->crypto->encrypt('Ana');
        $otherCrypto = new Crypto(random_bytes(32));

        $this->expectException(CryptoException::class);

        $otherCrypto->decrypt($stored);
    }

    public function test_ca08_valor_curto_demais_e_recusado(): void
    {
        $this->expectException(CryptoException::class);

        $this->crypto->decrypt('curto');
    }

    public function test_ca09_base64_invalido_e_recusado(): void
    {
        $this->expectException(CryptoException::class);

        Crypto::fromBase64('isto não é base64!');
    }

    public function test_ca09_app_key_vazia_e_recusada(): void
    {
        $this->expectException(CryptoException::class);

        Crypto::fromBase64('');
    }

    public function test_ca10_base64_valido_de_32_bytes_funciona(): void
    {
        $crypto = Crypto::fromBase64(base64_encode(random_bytes(32)));

        self::assertSame('Ana', $crypto->decrypt($crypto->encrypt('Ana')));
    }

    public function test_ca11_erro_de_chave_nao_expoe_a_chave(): void
    {
        $encoded = base64_encode(random_bytes(16));

        try {
            Crypto::fromBase64($encoded);
            self::fail('Era esperada uma CryptoException.');
        } catch (CryptoException $e) {
            self::assertStringNotContainsString($encoded, $e->getMessage());
            self::assertStringNotContainsString(substr($encoded, 0, 10), $e->getTraceAsString());
        }
    }
}
