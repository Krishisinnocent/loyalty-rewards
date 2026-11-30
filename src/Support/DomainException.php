<?php
declare(strict_types=1);

namespace App\Support;

/** A business-rule failure whose message is safe to show to the user. */
class DomainException extends \RuntimeException
{
}
