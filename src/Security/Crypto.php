<?php

declare(strict_types=1);

namespace App\Security;

final class Crypto
{
    public function __construct(
        #[\SensitiveParameter]
        private readonly string $key,
    ) {
        if (strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new CryptoException('Chave de criptografia inválida');
        }
    }

    public static function fromBase64(#[\SensitiveParameter] string $encoded): self
    {
        $key = base64_decode($encoded, true);

        if ($key === false) {
            throw new CryptoException('Chave de criptografia inválida');
        }

        return new self($key);
    }

    public function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return $nonce . sodium_crypto_secretbox($plain, $nonce, $this->key);
    }

    public function decrypt(string $stored): string
    {
        $minLength = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES;

        if (strlen($stored) < $minLength) {
            throw new CryptoException('Dado criptografado inválido ou adulterado');
        }

        $nonce = substr($stored, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($stored, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        $plain = sodium_crypto_secretbox_open($ciphertext, $nonce, $this->key);

        if ($plain === false) {
            throw new CryptoException('Dado criptografado inválido ou adulterado');
        }

        return $plain;
    }
}
