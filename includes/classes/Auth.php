<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * The single owner account: first setup, login, logout, password change, session rules, CSRF tokens, login throttling.
 * Everything is stored in the private folder (see Vault). Only password hashes are ever written.
 */
final class Auth
{
    public const COOKIE       = 'mg_admin';
    public const MIN_PASSWORD = 10;
    public const MAX_PASSWORD = 72;                 // bytes; bcrypt ignores anything longer
    private const IDLE        = 3600;               // signed out after 1 hour without activity
    private const LIFETIME    = 43200;              // and after 12 hours in any case
    private const FAILS       = 5;                  // wrong attempts before a pause
    private const PAUSE       = 900;                // first pause, doubles each time (up to 4 hours)

    private static bool $started = false;

    /* ------------------------------------------------------------- account */

    public static function exists(): bool
    {
        $a = Store::read('@admin');
        return is_string($a['password_hash'] ?? null) && $a['password_hash'] !== '';
    }

    public static function username(): string
    {
        return (string) (Store::read('@admin')['username'] ?? '');
    }

    /** @return array<string,mixed> facts for the account page (never the hash) */
    public static function info(): array
    {
        $a = Store::read('@admin');
        return ['username' => (string) ($a['username'] ?? ''), 'created' => $a['created'] ?? null, 'changed' => $a['changed'] ?? null, 'last_login' => $a['last_login'] ?? null, 'previous_login' => $a['previous_login'] ?? null];
    }

    public static function create(string $username, string $password): void
    {
        self::checkUsername($username);
        self::checkPassword($password, $username);
        Store::transaction(static function () use ($username, $password): void {
            if (self::exists()) {
                throw new UserError('An administrator already exists.', 409);
            }
            $now = gmdate('c');
            Store::write('@admin', ['username' => $username, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'epoch' => bin2hex(random_bytes(8)), 'created' => $now, 'changed' => $now]);
            Store::write('@throttle', []);
            @unlink(self::setupFile());
        });
        Activity::log('Administrator account created', $username);
    }

    /** Used by tools/admin-setup.php --reset: whoever can run commands on the server owns it. Ends every session. */
    public static function reset(): void
    {
        Store::transaction(static function (): void {
            Store::remove('@admin');
            Store::write('@throttle', []);
        });
        Activity::log('Owner account removed (reset)');
    }

    public static function changePassword(string $current, string $new): void
    {
        $a = Store::read('@admin');
        self::guard('password');
        if (!password_verify($current, (string) ($a['password_hash'] ?? ''))) {
            self::fail('password');
            throw new UserError('The current password is not correct.', 422, ['current' => 'Not correct']);
        }
        self::checkPassword($new, (string) $a['username']);
        if (hash_equals($current, $new)) {
            throw new UserError('Choose a password that is different from the current one.', 422, ['new' => 'Same as the current password']);
        }
        self::update(['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'changed' => gmdate('c')], true);
        self::clear('password');
        Activity::log('Password changed');
    }

    public static function changeUsername(string $current, string $username): void
    {
        self::guard('password');
        if (!password_verify($current, (string) (Store::read('@admin')['password_hash'] ?? ''))) {
            self::fail('password');
            throw new UserError('The current password is not correct.', 422, ['current' => 'Not correct']);
        }
        self::checkUsername($username);
        self::update(['username' => $username], false);
        self::clear('password');
        Activity::log('Username changed', $username);
    }

    /** End every session except the current one. */
    public static function signOutOthers(): void
    {
        self::update([], true);
        Activity::log('Signed out on all other devices');
    }

    /** @param array<string,mixed> $changes */
    private static function update(array $changes, bool $newEpoch): void
    {
        Store::transaction(static function () use ($changes, $newEpoch): void {
            $a = array_merge(Store::read('@admin'), $changes);
            if ($newEpoch) {
                $a['epoch'] = bin2hex(random_bytes(8));
            }
            Store::write('@admin', $a);
            if ($newEpoch && self::$started) {
                self::open();
                session_regenerate_id(true);
                $_SESSION['epoch'] = $a['epoch'];
            }
        });
    }

    private static function checkUsername(string $u): void
    {
        if (!preg_match('/^[A-Za-z0-9._@-]{3,60}$/', $u)) {
            throw new UserError('The username needs 3 to 60 characters: letters, digits, dot, dash, underscore or @.', 422, ['username' => '3–60 letters, digits, . - _ @']);
        }
    }

    private static function checkPassword(string $p, string $username): void
    {
        $why = null;
        if (strlen($p) < self::MIN_PASSWORD) {
            $why = 'The password needs at least ' . self::MIN_PASSWORD . ' characters.';
        } elseif (strlen($p) > self::MAX_PASSWORD) {
            $why = 'The password can be at most ' . self::MAX_PASSWORD . ' bytes long.';
        } elseif (strcasecmp($p, $username) === 0 || preg_match('/^(.)\1+$/', $p) || in_array(strtolower($p), ['1234567890', '0123456789', 'password123', 'motiongallery', 'motion gallery', 'qwertyuiop', 'admin12345', 'password1234'], true)) {
            $why = 'This password is too easy to guess.';
        }
        if ($why !== null) {
            throw new UserError($why, 422, ['new' => $why]);
        }
    }

    /* --------------------------------------------------------- first setup */

    private static function setupFile(): string
    {
        return Vault::file('setup-key.txt');
    }

    /** Creates the one-time key when there is no account yet. Only someone with access to the server's files can read it. */
    public static function prepareSetup(): string
    {
        $file = self::setupFile();
        if (!self::exists() && !is_file($file)) {
            Store::put($file, strtoupper(implode('-', str_split(bin2hex(random_bytes(10)), 5))) . "\n");
            @chmod($file, 0600);
        }
        return $file;
    }

    public static function setup(string $key, string $username, string $password): void
    {
        if (self::exists()) {
            throw new UserError('An administrator already exists.', 409);
        }
        self::guard('setup');
        $clean = static fn (string $k): string => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $k) ?? '');
        $real  = $clean((string) @file_get_contents(self::setupFile()));
        if ($real === '' || !hash_equals($real, $clean($key))) {
            self::fail('setup');
            throw new UserError('The setup key is not correct. Copy it from the file setup-key.txt on the server.', 422, ['key' => 'Not correct']);
        }
        self::create($username, $password);
        self::login($username, $password);
    }

    /* -------------------------------------------------------------- session */

    public static function start(): void
    {
        if (self::$started) {
            return;
        }
        self::$started = true;
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) self::LIFETIME);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_save_path(Vault::dir('sessions'));
        session_name(self::COOKIE);
        session_set_cookie_params(['lifetime' => 0, 'path' => base_path() . '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => str_starts_with(site_url(), 'https:')]);
        self::open();
    }

    private static function open(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
            throw new UserError('The server could not start a session.', 500);
        }
    }

    /** True when this request belongs to the signed-in owner. */
    public static function check(): bool
    {
        self::start();
        $s = $_SESSION;
        if (!isset($s['user'], $s['epoch'], $s['since'], $s['seen'])) {
            return false;
        }
        $a   = Store::read('@admin');
        $now = time();
        if (!hash_equals((string) ($a['epoch'] ?? ''), (string) $s['epoch']) || $now - (int) $s['seen'] > self::IDLE || $now - (int) $s['since'] > self::LIFETIME) {
            $_SESSION = [];
            return false;
        }
        if ($now - (int) $s['seen'] > 20 && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['seen'] = $now;
        }
        return true;
    }

    /** Let parallel requests of the same browser continue (uploads). */
    public static function release(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public static function login(string $username, string $password): void
    {
        self::start();
        self::guard('login');
        $a    = Store::read('@admin');
        $hash = (string) ($a['password_hash'] ?? '');
        // Always do the expensive check, so the answer takes equally long for a wrong name.
        $ok   = password_verify($password, $hash !== '' ? $hash : '$2y$12$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        if ($hash === '' || !$ok || strcasecmp($username, (string) $a['username']) !== 0) {
            self::fail('login');
            throw new UserError('Username or password is not correct.', 401);
        }
        self::clear('login');
        $changes = ['last_login' => gmdate('c'), 'previous_login' => $a['last_login'] ?? null];
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $changes['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        self::update($changes, false);
        session_regenerate_id(true);
        $_SESSION = ['user' => $a['username'], 'epoch' => $a['epoch'], 'since' => time(), 'seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
        Activity::log('Signed in');
    }

    public static function logout(): void
    {
        self::start();
        self::open();
        $_SESSION = [];
        session_destroy();
        $path = base_path() . '/';
        foreach ([self::COOKIE, Preview::COOKIE] as $name) {
            setcookie($name, '', ['expires' => 1, 'path' => $path, 'httponly' => true, 'samesite' => 'Strict']);
        }
    }

    /* ----------------------------------------------------------------- CSRF */

    public static function token(): string
    {
        self::start();
        if (!isset($_SESSION['csrf'])) {
            self::open();
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf'];
    }

    public static function verifyToken(mixed $given): void
    {
        self::start();
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        $host   = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $other  = $origin !== '' && strcasecmp((string) preg_replace('#^https?://#i', '', $origin), $host) !== 0;
        if ($other || !is_string($given) || $given === '' || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $given)) {
            throw new UserError('This page has been open for too long. Reload it and try again.', 419);
        }
    }

    /* ----------------------------------------------------------- throttling */

    private static function who(string $kind): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        if (str_contains($ip, ':')) {                          // IPv6: one household owns a whole /64
            $bin = @inet_pton($ip);
            $ip  = $bin !== false ? bin2hex(substr($bin, 0, 8)) : $ip;
        }
        return $kind . '-' . substr(hash('sha256', $ip), 0, 24);
    }

    private static function guard(string $kind): void
    {
        $e = Store::read('@throttle')[self::who($kind)] ?? null;
        if (is_array($e) && (int) ($e['until'] ?? 0) > time()) {
            $min = (int) ceil(((int) $e['until'] - time()) / 60);
            throw new UserError("Too many wrong attempts. Please wait {$min} " . ($min === 1 ? 'minute' : 'minutes') . ' and try again.', 429);
        }
    }

    private static function fail(string $kind): void
    {
        Store::transaction(static function () use ($kind): void {
            $now = time();
            $all = array_filter(Store::read('@throttle'), static fn ($e): bool => is_array($e) && (int) ($e['last'] ?? 0) > $now - 86400);
            $key = self::who($kind);
            $e   = $all[$key] ?? ['fails' => 0, 'pauses' => 0];
            $e['fails']++;
            $e['last'] = $now;
            if ($e['fails'] >= self::FAILS) {
                $e['until'] = $now + min(self::PAUSE * (2 ** (int) $e['pauses']), 14400);
                $e['pauses']++;
                $e['fails'] = 0;
                Activity::log('Login paused after ' . self::FAILS . ' wrong attempts');
            }
            $all[$key] = $e;
            Store::write('@throttle', $all);
        });
    }

    private static function clear(string $kind): void
    {
        $key = self::who($kind);
        if (isset(Store::read('@throttle')[$key])) {
            Store::transaction(static function () use ($key): void {
                $all = Store::read('@throttle');
                unset($all[$key]);
                Store::write('@throttle', $all);
            });
        }
    }
}
