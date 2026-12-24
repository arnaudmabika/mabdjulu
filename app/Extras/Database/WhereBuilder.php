<?php

declare(strict_types=1);

namespace App\Extras\Database;

/**
 * Construit la clause WHERE à partir des conditions structurées du builder.
 */
final class WhereBuilder
{
    /**
     * @param list<array<string, mixed>> $conditions Conditions stockées par MyQueryPerso3.
     */
    public function construire(array $conditions): string
    {
        $parts = [];
        foreach ($conditions as $index => $condition) {
            $logical = $index === 0 ? 'WHERE' : (string) ($condition['logical'] ?? 'AND');
            $parts[] = match ((string) ($condition['type'] ?? '')) {
                'basic' => sprintf(
                    '%s %s %s ?',
                    $logical,
                    (string) $condition['field'],
                    (string) $condition['operator']
                ),
                'in', 'not_in' => sprintf(
                    '%s %s %s (%s)',
                    $logical,
                    (string) $condition['field'],
                    (string) $condition['operator'],
                    (string) $condition['placeholders']
                ),
                'null' => sprintf(
                    '%s %s %s',
                    $logical,
                    (string) $condition['field'],
                    (string) $condition['operator']
                ),
                'between' => sprintf(
                    '%s %s %sBETWEEN ? AND ?',
                    $logical,
                    (string) $condition['field'],
                    !empty($condition['not']) ? 'NOT ' : ''
                ),
                'column' => sprintf(
                    '%s %s %s %s',
                    $logical,
                    (string) $condition['field1'],
                    (string) $condition['operator'],
                    (string) $condition['field2']
                ),
                'raw' => sprintf('%s %s', $logical, (string) $condition['sql']),
                default => '',
            };
        }
        return implode(' ', array_filter($parts, static fn(string $p): bool => $p !== ''));
    }
}
