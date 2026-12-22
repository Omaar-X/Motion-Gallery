<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/** Response security headers + the per-request CSP nonce. */
final class Security
{
    private static ?string $nonce = null;

    public static function nonce(): string
    {
        return self::$nonce ??= bin2hex(random_bytes(16));
    }

    public static function sendHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');

        if (Config::get('security.hsts') === true) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if (Config::get('security.csp_enabled') === true) {
            $cdn   = Config::get('assets.gsap_source') === 'cdn' ? (string) Config::get('assets.cdn_host', '') : '';
            $nonce = self::nonce();
            $csp = [
                "default-src 'self'",
                "base-uri 'self'",
                "object-src 'none'",
                "frame-ancestors 'self'",
                "form-action 'self'",
                "script-src 'self' 'nonce-{$nonce}' {$cdn}",
                "style-src 'self' 'nonce-{$nonce}'",
                // Inline style="" attributes carry design tokens for placeholders.
                "style-src-attr 'unsafe-inline'",
                "font-src 'self'",
                "img-src 'self' data: blob:",
                "media-src 'self'",
                "connect-src 'self'",
            ];
            header('Content-Security-Policy: ' . implode('; ', $csp));
        }
    }
}


