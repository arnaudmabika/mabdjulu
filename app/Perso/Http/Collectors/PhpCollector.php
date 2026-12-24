<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class PhpCollector implements DebugCollectorInterface
{
    public function id(): string { return 'debug-php'; }
    public function label(): string { return 'PHP'; }
    public function priority(): int { return 40; }
    public function shouldDisplay(): bool { return true; }
    public function collect(): void {}

    public function render(): string
    {
        $extCount = count(get_loaded_extensions());
        $exts = implode(', ', array_slice(get_loaded_extensions(), 0, 15));
        if ($extCount > 15) $exts .= '… +' . ($extCount - 15);
        $arch = PHP_INT_SIZE === 8 ? '64-bit' : '32-bit';

        $rows = [
            ['PHP', PHP_VERSION . ' ' . $arch],
            ['OS', php_uname('s') . ' ' . php_uname('r')],
            ['Memory limit', ini_get('memory_limit')],
            ['Max execution', ini_get('max_execution_time') . 's'],
            ['Post max', ini_get('post_max_size')],
            ['Upload max', ini_get('upload_max_filesize')],
            ['Display errors', ini_get('display_errors')],
            ['Extensions', $extCount . ' — ' . $exts],
        ];

        $html = '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><table style="width:100%;border-collapse:collapse;">';
        foreach ($rows as [$label, $value]) {
            $extra = $label === 'Extensions' ? 'font-size:10px;word-break:break-all;' : '';
            $html .= '<tr style="border-bottom:1px solid #1e293b;"><td style="padding:4px 8px;color:#64748b;width:130px;">' . $label . '</td><td style="padding:4px 8px;color:#e2e8f0;' . $extra . '">' . htmlspecialchars((string) $value) . '</td></tr>';
        }
        $html .= '</table></div>';
        return $html;
    }
}
