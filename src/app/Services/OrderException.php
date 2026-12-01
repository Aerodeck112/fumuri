<?php
declare(strict_types=1);

namespace Fumuri\Services;

/** Eroare de validare/disponibilitate cu mesaj destinat clientului. */
final class OrderException extends \DomainException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
