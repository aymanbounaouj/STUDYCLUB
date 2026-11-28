<?php
require_once __DIR__ . '/includes/bootstrap.php';
$conn = app_connection();
require_guest();

$message = '';
$invalidCredentialsMessage = t('auth.invalid');

function reject_rate_limited_login(int $retryAfter): never
{
  header('Retry-After: ' . max(1, $retryAfter));
  header('Cache-Control: no-store');
  app_safe_error_response(
    429,
    t('auth.unavailable'),
    t('auth.retry')
  );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_valid_csrf();
  require_once __DIR__ . '/includes/rate-limiter.php';
  [$email, $password] = handle_submission(static fn (): array => [
    strtolower(submitted_text('email')), submitted_text('mot_de_passe', false)
  ]);
  $requestIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

  try {
    $rateLimiter = new LoginRateLimiter();
    $attemptResult = $rateLimiter->withAttemptLock($requestIp, function () use ($rateLimiter, $email, $password, $requestIp, $conn): array {
      $rateStatus = $rateLimiter->check($email, $requestIp);

      if ($rateStatus['blocked']) {
        return ['retry_after' => $rateStatus['retry_after']];
      }

      $wellFormed = valid_text($email, 150) && $password !== '' && strlen($password) <= 4096
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
      $user = false;

      if ($wellFormed) {
        $stmt = $conn->prepare(
          'SELECT id_user, nom, prenom, email, mot_de_passe, role' . (ACCOUNT_MANAGEMENT_ENABLED ? ', is_active, session_version' : '') . ' FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
      }

      // The fixed bcrypt salt and checksum are dummy data. Match the PHP
      // default work factor without computing a second hash under admission.
      $defaultCost = PHP_VERSION_ID >= 80400 ? '12' : '10';
      $dummyHash = '$2y$' . $defaultCost . '$' . str_repeat('.', 53);
      $storedHash = is_array($user) && is_string($user['mot_de_passe'] ?? null)
        ? $user['mot_de_passe']
        : $dummyHash;
      $passwordMatches = password_verify($password, $storedHash);
      $validRole = is_array($user) && in_array($user['role'] ?? null, STUDYCLUB_ROLES, true);

      if ($wellFormed && $validRole && $passwordMatches && (!ACCOUNT_MANAGEMENT_ENABLED || (int)($user['is_active'] ?? 0) === 1)) {
        $rateLimiter->recordSuccess($email, $requestIp);
        return ['user' => $user];
      }

      $rateLimiter->recordFailure($email, $requestIp);
      return [];
    });

    if (isset($attemptResult['retry_after'])) {
      reject_rate_limited_login($attemptResult['retry_after']);
    }
    if (isset($attemptResult['user'])) {
      $user = $attemptResult['user'];
      clear_authentication_state();
      regenerate_studyclub_session();
      rotate_csrf_token();
      $_SESSION['id_user'] = (int) $user['id_user'];
      $_SESSION['nom'] = (string) $user['nom'];
      $_SESSION['prenom'] = (string) $user['prenom'];
      $_SESSION['role'] = (string) $user['role'];
      $_SESSION['authenticated_at'] = time();
      $_SESSION['last_activity'] = time();
      $_SESSION['credential_version'] = hash('sha256', $user['mot_de_passe']);
      if (ACCOUNT_MANAGEMENT_ENABLED) { $_SESSION['account_session_version'] = (int)$user['session_version']; }
      redirect_internal('/STUDYCLUB/dashboard/dashboard.php');
    }

    $message = $invalidCredentialsMessage;
  } catch (RateLimitStorageException $exception) {
    app_log_throwable($exception);
    reject_rate_limited_login(60);
  }
}
?>

<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(locale_direction()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e(t('auth.login_page'))?></title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= e((string) filemtime(__DIR__ . '/assets/css/style.css')) ?>">
</head>
<body data-ui-scope="visitor" data-ui-busy="<?=e(t('ui.saving'))?>">
<a class="skip-link" href="#main-content" tabindex="0"><?= e(t('nav.skip')) ?></a>

  <main class="login-box" id="main-content" tabindex="-1">
    <a class="brand" href="index.php"><img src="assets/images/logo.png" alt="STUDYCLUB" width="152" height="152"></a><?php language_switcher(); ?><h1><?=ui_icon('log-in','section')?><?= e(t('auth.login_title')) ?></h1>

    <?php if(!empty($message)): ?>
      <p class="msg" role="alert"><?=ui_icon('circle-alert')?><?= e($message) ?></p>
    <?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <label for="email"><?= e(t('auth.email')) ?></label>
      <input type="email" name="email" placeholder="<?= e(t('auth.email')) ?>" required id="email" maxlength="150" autocomplete="email">
      <label for="mot_de_passe"><?= e(t('auth.password')) ?></label>
      <input type="password" name="mot_de_passe" placeholder="<?= e(t('auth.password')) ?>" required id="mot_de_passe" autocomplete="current-password">
      <button type="submit"><?=ui_icon('log-in','action')?><span data-ui-label><?= e(t('auth.login')) ?></span></button>
    </form>

    <?php if (!ACCOUNT_MANAGEMENT_ENABLED): ?><a href="register.php"><?= e(t('auth.no_account')) ?></a><?php endif; ?>

    <!-- 🔙 Bouton Retour -->
    <a href="index.php" class="btn-retour"><?=ui_icon('arrow-left','action')?><?= e(t('auth.back')) ?></a>
  </main>

<?php ui_script_tag(); ?>
</body>
</html>
