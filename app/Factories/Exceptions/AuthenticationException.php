<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A login attempt was refused. The message is safe to show to the user. */
final class AuthenticationException extends RuntimeException
{
}
