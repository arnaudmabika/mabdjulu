<?php

declare(strict_types=1);

namespace App\Extras\Logging;

/** Contrat minimal du journal applicatif. */
interface LoggerInterface
{
    /** @param array<string, mixed> $contexte */
    public function debug(string $message, array $contexte = []): void;

    /** @param array<string, mixed> $contexte */
    public function info(string $message, array $contexte = []): void;

    /** @param array<string, mixed> $contexte */
    public function warning(string $message, array $contexte = []): void;

    /** @param array<string, mixed> $contexte */
    public function error(string $message, array $contexte = []): void;
}
