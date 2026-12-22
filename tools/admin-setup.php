<?php
/**
 * First owner account, or a forgotten password. For the command line only.
 *
 *   php -c dev/php.ini tools/admin-setup.php           show the one-time setup key
 *   php -c dev/php.ini tools/admin-setup.php --reset   forget the present account (content stays) and show a new key
 *
 * The password itself is chosen on the setup page in the browser, so it never appears in a terminal, a log or a file.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/bootstrap.php';

try {
    if (($argv[1] ?? '') === '--reset') {
        Auth::reset();
        echo "The owner account was removed. All content is unchanged.\n\n";
    }
    if (Auth::exists()) {
        echo "An owner account already exists (user name: " . Auth::username() . ").\nForgot the password?  php -c dev/php.ini tools/admin-setup.php --reset\n";
        exit(0);
    }
    $file = Auth::prepareSetup();
    echo "1. Open  /admin  on your website (on this computer: http://localhost:8080/admin)\n";
    echo "2. Enter this one-time setup key:   " . trim((string) file_get_contents($file)) . "\n";
    echo "3. Choose your user name and password there.\n\nThe key stops working as soon as the account exists.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
