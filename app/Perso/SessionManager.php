<?php

declare(strict_types=1);

namespace App\Perso;

/**
 * Gestionnaire de session avec sécurisation et messages flash.
 */
class SessionManager
{
    private const FLASH_KEY = '_flash';
    private const CSRF_KEY = '_csrf';
    private const ERRORS_KEY = '_errors';
    private const OLD_INPUT_KEY = '_old';

    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'use_strict_mode' => true,
                'use_cookies' => 1,
                'cookie_httponly' => 1,
                'cookie_samesite' => 'Strict',
                'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
            ]);
        }

        $this->initFlash();
        $this->initCsrfToken();
    }

    private function initFlash(): void
    {
        if (!isset($_SESSION[self::FLASH_KEY])) {
            $_SESSION[self::FLASH_KEY] = [];
        }
    }

    private function initCsrfToken(): void
    {
        if (!$this->has(self::CSRF_KEY)) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }
    }

    /**
     * Définit une ou plusieurs valeurs.
     *
     * @param string|array<string, mixed> $key
     */
    public function set(string|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $_SESSION[$k] = $v;
            }
        } else {
            $_SESSION[$key] = $value;
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $_SESSION;
    }

    public function delete(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * @param string|array<int, string> $keys
     */
    public function removeArray(string|array $keys): void
    {
        foreach ((array)$keys as $key) {
            unset($_SESSION[$key]);
        }
    }

    public function clear(): void
    {
        // En CLI (tests, mabika) ou après un destroy précédent, la session
        // n'est pas active : session_unset()/session_destroy() lèveraient un
        // avertissement « Trying to destroy uninitialized session ».
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }

        unset($_SESSION);
        $_SESSION = [];

        if (!headers_sent()) {
            $nomSession = session_name();
            if ($nomSession === false) {
                $nomSession = 'PHPSESSID';
            }
            $params = session_get_cookie_params();
            setcookie($nomSession, '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'httponly' => true,
                'samesite' => 'Strict',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
        }
    }

    // Flash messages

    public function setFlash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][$type] = $message;
    }

    public function getFlash(string $type): ?string
    {
        $message = $_SESSION[self::FLASH_KEY][$type] ?? null;
        unset($_SESSION[self::FLASH_KEY][$type]);
        return $message;
    }

    public function hasFlash(?string $type = null): bool
    {
        if ($type) {
            return !empty($_SESSION[self::FLASH_KEY][$type]);
        }
        return !empty($_SESSION[self::FLASH_KEY]);
    }

    public function setFlashModal(string $type, string $message, string $idMessage): void
    {
        $id = str_starts_with($idMessage, '#') ? $idMessage : '#' . $idMessage;
        $_SESSION[self::FLASH_KEY][$type] = $message . ' <style>' . $id . '{border:1px solid red;background-color:#ffe0e6;color:red;}</style>';
    }

    public function setFlashDanger(string $type, string $message, string $idErreur): void
    {
        $_SESSION[self::FLASH_KEY][$type] = $message . '`' . $idErreur;
    }

    /**
     * @return array<int, string|null>|null
     */
    public function getFlashDanger(string $type): ?array
    {
        $data = $_SESSION[self::FLASH_KEY][$type] ?? null;
        if ($data === null) {
            return null;
        }
        $parts = explode('`', $data);
        unset($_SESSION[self::FLASH_KEY][$type]);
        $this->clearFlash();
        return [$parts[0], $parts[1] ?? null];
    }

    public function hasFlashDanger(?string $type = null): bool
    {
        if ($type) {
            return !empty($_SESSION[self::FLASH_KEY][$type]);
        }
        return !empty($_SESSION[self::FLASH_KEY]);
    }

    public function clearFlash(): void
    {
        $_SESSION[self::FLASH_KEY] = [];
    }

    public function deleteFlash(): void
    {
        unset($_SESSION[self::FLASH_KEY]['notifs_gritter_error']);
        unset($_SESSION[self::FLASH_KEY]['notifs_gritter']);
        $this->clearFlash();
    }

    // CSRF

    public function csrfToken(): string
    {
        if (!isset($_SESSION[self::CSRF_KEY]) || $_SESSION[self::CSRF_KEY] === '') {
            $this->initCsrfToken();
        }
        return $_SESSION[self::CSRF_KEY] ?? '';
    }

    public function validateCsrfToken(string $token): bool
    {
        return hash_equals($this->csrfToken(), $token);
    }

    // Erreurs et old input

    /**
     * @param array<string, mixed> $errors
     */
    public function setErrors(array $errors): void
    {
        $_SESSION[self::ERRORS_KEY] = $errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function getErrors(): array
    {
        $errors = $_SESSION[self::ERRORS_KEY] ?? [];
        unset($_SESSION[self::ERRORS_KEY]);
        return $errors;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function setOldInput(array $input): void
    {
        $_SESSION[self::OLD_INPUT_KEY] = $input;
    }

    public function old(string $key, mixed $default = null): mixed
    {
        return $_SESSION[self::OLD_INPUT_KEY][$key] ?? $default;
    }
}