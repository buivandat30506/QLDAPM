<?php

namespace App\Support;

final class DomainTableNames
{
    public static function aliases(string $node): array
    {
        if (! in_array($node, ['ops', 'finance'], true)) return [];

        return array_combine(['audit_logs', 'inbox', 'outbox'], ["{$node}_audit_logs", "{$node}_inbox", "{$node}_outbox"]);
    }

    public static function resolve(string $table, array $aliases): string
    {
        $parts = preg_split('/\s+as\s+/i', $table, 2);

        return ($aliases[$parts[0]] ?? $parts[0]).(isset($parts[1]) ? ' as '.$parts[1] : '');
    }
}
