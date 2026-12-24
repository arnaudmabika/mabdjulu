<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class VariablesCollector implements DebugCollectorInterface
{
    public function id(): string { return 'debug-vars'; }
    public function label(): string { return 'Variables'; }
    public function priority(): int { return 20; }
    public function shouldDisplay(): bool { return true; }
    public function collect(): void {}

    public function render(): string
    {
        $serverKeys = [
            'SERVER_NAME', 'SERVER_PORT', 'SERVER_PROTOCOL', 'SERVER_SOFTWARE',
            'REQUEST_METHOD', 'REQUEST_URI', 'SCRIPT_NAME', 'SCRIPT_FILENAME',
            'DOCUMENT_ROOT', 'QUERY_STRING', 'REMOTE_ADDR', 'REMOTE_PORT',
            'HTTP_HOST', 'HTTP_ACCEPT', 'HTTP_ACCEPT_LANGUAGE', 'HTTP_USER_AGENT',
            'HTTP_REFERER', 'CONTENT_TYPE', 'CONTENT_LENGTH',
        ];

        $maskedSession = array_map(fn($v) => is_string($v) && (str_contains($v, 'csrf') || str_contains($v, 'password')) ? '***' : $v, $_SESSION ?? []);

        $serverHtml = '';
        $allServer = array_filter($_SERVER, fn($v) => !is_array($v));
        $listedServer = [];
        foreach ($serverKeys as $k) {
            if (isset($allServer[$k])) { $listedServer[$k] = $allServer[$k]; }
        }
        $others = array_diff_key($allServer, array_flip($serverKeys));
        ksort($others);

        $allVars = array_merge($listedServer, $others);

        foreach ($allVars as $k => $v) {
            if (is_array($v)) continue; // Ignorer les sous-tableaux ($_SERVER peut en contenir)
            $color = isset($others[$k]) ? '#475569' : '#64748b';
            $valColor = isset($others[$k]) ? '#64748b' : '#c9d1d9';
            $serverHtml .= '<tr style="border-bottom:1px solid #1e293b;"><td style="padding:3px 8px;color:' . $color . ';font-size:10px;width:180px;white-space:nowrap;">' . htmlspecialchars((string)$k) . '</td><td style="padding:3px 8px;color:' . $valColor . ';font-size:10px;word-break:break-all;">' . htmlspecialchars(substr((string)$v, 0, 200)) . '</td></tr>';
        }

        $getPre = $this->pre($_GET);
        $postPre = $this->pre($_POST);
        $cookiePre = $this->pre($_COOKIE);
        $sessionPre = $this->pre($maskedSession);

        return '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;">'
            . '<div style="margin-bottom:8px;color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;">$_GET</div>'
            . '<pre style="background:#1e293b;padding:8px;border-radius:4px;font-size:11px;color:#c9d1d9;overflow:auto;max-height:80px;margin-bottom:12px;">' . $getPre . '</pre>'
            . '<div style="margin-bottom:8px;color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;">$_POST</div>'
            . '<pre style="background:#1e293b;padding:8px;border-radius:4px;font-size:11px;color:#c9d1d9;overflow:auto;max-height:80px;margin-bottom:12px;">' . $postPre . '</pre>'
            . '<div style="margin-bottom:8px;color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;">Cookies</div>'
            . '<pre style="background:#1e293b;padding:8px;border-radius:4px;font-size:11px;color:#c9d1d9;overflow:auto;max-height:80px;margin-bottom:12px;">' . $cookiePre . '</pre>'
            . '<div style="margin-bottom:8px;color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;">Session</div>'
            . '<pre style="background:#1e293b;padding:8px;border-radius:4px;font-size:11px;color:#c9d1d9;overflow:auto;max-height:120px;margin-bottom:12px;">' . $sessionPre . '</pre>'
            . '<div style="margin-bottom:8px;color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;">$_SERVER</div>'
            . '<div style="max-height:200px;overflow:auto;"><table style="width:100%;border-collapse:collapse;">' . $serverHtml . '</table></div>'
            . '</div>';
    }

    /**
     * @param array<int|string, mixed> $data
     */
    private function pre(array $data): string
    {
        return htmlspecialchars(print_r($data, true));
    }
}
