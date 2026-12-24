<?php

declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/**
 * Chave inválida, ou dado criptografado inválido ou adulterado.
 */
final class CryptoException extends RuntimeException
{
}
