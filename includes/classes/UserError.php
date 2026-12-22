<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/** An error whose message is written for the site owner and may be shown in the admin panel. */
final class UserError extends RuntimeException
{
    /** @param array<string,string> $fields field path => message */
    public function __construct(string $message, public readonly int $status = 422, public readonly array $fields = [])
    {
        parent::__construct($message);
    }
}
