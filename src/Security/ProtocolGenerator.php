<?php

declare(strict_types=1);

namespace App\Security;

final class ProtocolGenerator
{
    // 32 símbolos sem I, O, 0 e 1, que se confundem ao copiar à mão (spec 04).
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function protocol(): string
    {
        return $this->generate(12);
    }

    public function accessKey(): string
    {
        return $this->generate(10);
    }

    private function generate(int $length): string
    {
        $result = '';
        $lastIndex = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $result .= self::ALPHABET[random_int(0, $lastIndex)];
        }

        return $result;
    }
}
