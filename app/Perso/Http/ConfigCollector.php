<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Collecteur de configuration — affiche les variables .env (masquées)
 * et les configurations du framework dans un onglet dédié.
 *
 * Masque automatiquement les secrets (password, key, token, secret).
 */
class ConfigCollector implements DebugCollectorInterface
{
    /** @var array<string, string> Variables .env masquées */
    private array $envVars = [];

    /** @var array<string, mixed> Configurations du framework */
    private array $config = [];

    public function id(): string
    {
        return 'debug-config';
    }

    public function label(): string
    {
        return 'Config';
    }

    public function priority(): int
    {
        return 55; // Après Routes (50), avant Logs (60)
    }

    public function shouldDisplay(): bool
    {
        return true;
    }

    public function collect(): void
    {
        $this->envVars = $this->collectEnv();
        $this->config = $this->collectConfig();
    }

    public function render(): string
    {
        $envHtml = $this->renderTable($this->envVars, '🔒 Variables .env');
        $configHtml = $this->renderTable($this->config, '⚙️ Configuration framework');

        return '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;">'
            . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">'
            . '<div>' . $envHtml . '</div>'
            . '<div>' . $configHtml . '</div>'
            . '</div>'
            . '</div>';
    }

    /**
     * Lit le fichier .env et masque les secrets.
     *
     * @return array<string, string>
     */
    private function collectEnv(): array
    {
        $vars = [];
        $envFile = dirname(__DIR__, 2) . '/.env';

        if (!is_file($envFile)) {
            return ['_info' => 'Fichier .env introuvable'];
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return ['_info' => 'Impossible de lire .env'];
        }

        $secretPatterns = ['password', 'key', 'token', 'secret', 'credential', 'api_key', 'private'];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // Masquer les secrets
                $isSecret = false;
                foreach ($secretPatterns as $pattern) {
                    if (str_contains(strtolower($key), $pattern)) {
                        $isSecret = true;
                        break;
                    }
                }

                if ($isSecret && strlen($value) > 4) {
                    $value = substr($value, 0, 2) . str_repeat('*', min(8, strlen($value) - 2));
                }

                $vars[$key] = $value;
            }
        }

        return $vars;
    }

    /**
     * Collecte les configurations du framework.
     *
     * @return array<string, mixed>
     */
    private function collectConfig(): array
    {
        $config = [];

        // PHP settings pertinents
        $config['display_errors'] = ini_get('display_errors');
        $config['error_reporting'] = (string) error_reporting();
        $config['date.timezone'] = ini_get('date.timezone') ?: 'non défini';
        $config['session.save_handler'] = ini_get('session.save_handler');
        $config['session.cookie_samesite'] = ini_get('session.cookie_samesite') ?: 'non défini';

        // Framework
        $config['WRITABLE_PATH'] = defined('WRITABLE_PATH') ? WRITABLE_PATH : 'non défini';
        $config['ROOT_PATH'] = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        $config['APP_ENV'] = $_ENV['APP_ENV'] ?? 'production';

        // Base de données
        $config['choix_bdd'] = \getSess('choix_bdd') ?: 'aucune';

        // Middlewares enregistrés
        $middlewares = [];
        try {
            $app = \routeur();
            if (method_exists($app, 'getMiddlewarePipeline')) {
                $pipeline = $app->getMiddlewarePipeline();
                foreach ($pipeline->getMiddlewares() as $mw) {
                    $middlewares[] = (new \ReflectionClass($mw))->getShortName();
                }
            }
        } catch (\Throwable) {}
        $config['middlewares'] = implode(', ', $middlewares) ?: 'aucun';

        return $config;
    }

    /**
     * Rend un tableau de clé/valeur.
     *
     * @param array<string, mixed> $data
     */
    private function renderTable(array $data, string $title): string
    {
        if (empty($data)) {
            return '';
        }

        $html = '<div style="margin-bottom:8px;color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;">' . $title . '</div>'
            . '<div style="max-height:200px;overflow:auto;">'
            . '<table style="width:100%;border-collapse:collapse;">';

        foreach ($data as $key => $value) {
            $html .= '<tr style="border-bottom:1px solid #1e293b;">'
                . '<td style="padding:3px 8px;color:#93c5fd;font-size:10px;font-family:monospace;white-space:nowrap;width:140px;">' . htmlspecialchars($key) . '</td>'
                . '<td style="padding:3px 8px;color:#e2e8f0;font-size:10px;word-break:break-all;">' . htmlspecialchars((string) $value) . '</td>'
                . '</tr>';
        }

        $html .= '</table></div>';
        return $html;
    }
}
