<?php

declare(strict_types=1);

namespace App\Extras\Logging;

use App\Perso\LogsPerso;

/**
 * Adaptateur du journal MabDJULU (LogsPerso) derrière LoggerInterface.
 */
final class LogsPersoLogger implements LoggerInterface
{
    public function __construct(
        private string $canal = 'mabdjulu',
        private ?LogsPerso $logs = null
    ) {}

    private function journal(): LogsPerso
    {
        return $this->logs ??= LogsPerso::getInstance($this->canal);
    }

    /** @param array<string, mixed> $contexte */
    public function debug(string $message, array $contexte = []): void
    {
        $this->journal()->debug($message, $contexte);
    }

    /** @param array<string, mixed> $contexte */
    public function info(string $message, array $contexte = []): void
    {
        $this->journal()->info($message, $contexte);
    }

    /** @param array<string, mixed> $contexte */
    public function warning(string $message, array $contexte = []): void
    {
        $this->journal()->warning($message, $contexte);
    }

    /** @param array<string, mixed> $contexte */
    public function error(string $message, array $contexte = []): void
    {
        $this->journal()->error($message, $contexte);
    }
}
