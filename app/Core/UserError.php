<?php
namespace App\Core;

/** A business-rule or validation failure whose message is safe to show to the user. */
class UserError extends \RuntimeException
{
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
