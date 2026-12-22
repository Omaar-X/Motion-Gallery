<?php
/** Login, first setup and the start-up error page. Plain forms: usable without JavaScript. */
declare(strict_types=1);

defined('MG_ROOT') or exit;

$name = (string) (site_info()['name'] ?? 'Motion Gallery');
$bad  = static fn (string $k): string => isset($fields[$k]) ? ' aria-invalid="true"' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0f0e0d">
<title><?= $mode === 'setup' ? 'First setup' : 'Sign in' ?> · <?= e($name) ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('admin/admin.css')) ?>">
</head>
<body class="gate">
<?php require __DIR__ . '/icons.php'; ?>
<main class="gate__card">
  <p class="gate__brand"><?= e($name) ?><span>Owner panel</span></p>

  <?php if ($mode === 'broken'): ?>
    <h1>Something is wrong</h1>
    <p class="notice notice--error" role="alert"><?= e($error) ?></p>

  <?php elseif ($mode === 'setup'): ?>
    <h1>Create your owner account</h1>
    <p class="gate__lead">Only the person who can open the files of this website may do this. That is what the setup key is for.</p>
    <details class="gate__help">
      <summary>Where do I find the setup key?</summary>
      <p><strong>On your own computer:</strong> run this command in the website folder.</p>
      <code>php -c dev/php.ini tools/admin-setup.php</code>
      <p><strong>On shared hosting:</strong> open the File Manager of your hosting account and look at the file <code>setup-key.txt</code> in the folder <code><?= e(basename(Vault::dir())) ?></code><?= Vault::insideWebRoot() ? ' (inside <code>storage</code>)' : ', which is next to the website folder' ?>.</p>
    </details>
    <?php if ($error !== null): ?><p class="notice notice--error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="gate__form" data-gate>
      <input type="hidden" name="csrf" value="<?= e(Auth::token()) ?>">
      <input type="hidden" name="do" value="setup">
      <label class="field"><span class="field__label">Setup key</span>
        <input class="input" name="key" required autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXXX-XXXXX-XXXXX-XXXXX"<?= $bad('key') ?>></label>
      <label class="field"><span class="field__label">Username</span>
        <input class="input" name="username" required minlength="3" maxlength="60" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e($username) ?>"<?= $bad('username') ?>></label>
      <div class="field"><label class="field__label" for="pw">Password</label>
        <span class="secret"><input class="input" id="pw" type="password" name="password" required minlength="<?= Auth::MIN_PASSWORD ?>" autocomplete="new-password"<?= $bad('new') ?>>
          <button type="button" class="secret__eye" data-eye="pw" hidden><svg class="i"><use href="#i-eye"/></svg><span class="sr">Show password</span></button></span>
        <small class="field__help">At least <?= Auth::MIN_PASSWORD ?> characters. A sentence that only you know is best.</small></div>
      <div class="field"><label class="field__label" for="pw2">Repeat the password</label>
        <input class="input" id="pw2" type="password" name="repeat" required autocomplete="new-password"<?= $bad('repeat') ?>></div>
      <button class="btn btn--primary btn--wide">Create account</button>
    </form>

  <?php else: ?>
    <h1>Sign in</h1>
    <?php if ($error !== null): ?><p class="notice notice--error" role="alert"><?= e($error) ?></p>
    <?php elseif (isset($_GET['bye'])): ?><p class="notice notice--ok" role="status">You are signed out.</p><?php endif; ?>
    <form method="post" class="gate__form" data-gate>
      <input type="hidden" name="csrf" value="<?= e(Auth::token()) ?>">
      <input type="hidden" name="do" value="login">
      <label class="field"><span class="field__label">Username</span>
        <input class="input" name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e($username) ?>"<?= $username === '' ? ' autofocus' : '' ?>></label>
      <div class="field"><label class="field__label" for="pw">Password</label>
        <span class="secret"><input class="input" id="pw" type="password" name="password" required autocomplete="current-password"<?= $username !== '' ? ' autofocus' : '' ?>>
          <button type="button" class="secret__eye" data-eye="pw" hidden><svg class="i"><use href="#i-eye"/></svg><span class="sr">Show password</span></button></span></div>
      <button class="btn btn--primary btn--wide">Sign in</button>
    </form>
  <?php endif; ?>
  <p class="gate__back"><a href="<?= e(url('')) ?>">Back to the website</a></p>
</main>
<script type="module" src="<?= e(asset('admin/js/gate.js')) ?>"></script>
</body>
</html>
