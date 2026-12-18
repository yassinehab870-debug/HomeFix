<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * A request broke a business rule (e.g. editing a request that already has a technician).
 * The message is safe to show: the Kernel flashes it as an error and redirects back.
 */
final class BusinessRuleException extends RuntimeException
{
}
