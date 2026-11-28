<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (ACCOUNT_MANAGEMENT_ENABLED) {
    app_safe_error_response(404, t('account.registration_closed'), t('account.registration_help'));
}
$conn = app_connection();
require_guest();

$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    [$nom, $prenom, $email, $plainPassword] = handle_submission(static fn (): array => [
        submitted_text('nom'), submitted_text('prenom'), strtolower(submitted_text('email')),
        submitted_text('mot_de_passe', false)
    ]);
    $role = 'etudiant';

    $errors=array_map(static fn(string $key):string=>t($key),registration_errors($nom,$prenom,$email,$plainPassword));
    if ($errors) {
        $message = t('auth.registration_invalid');
    } else {
        $password = password_hash($plainPassword, PASSWORD_DEFAULT);

        if ($password === false) {
            throw new RuntimeException('Password hashing failed during registration.');
        }

        try {
            $sql = $conn->prepare(
                'INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)'
            );
            $sql->execute([$nom, $prenom, $email, $password, $role]);
            redirect_internal('/STUDYCLUB/login.php');
        } catch (PDOException $exception) {
            app_log_throwable($exception);
            $message = t('auth.registration_failed');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?=e(current_locale())?>" dir="<?=e(locale_direction())?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e(t('auth.register_page'))?></title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= e((string) filemtime(__DIR__ . '/assets/css/style.css')) ?>">
</head>
<body data-ui-scope="visitor" data-ui-busy="<?=e(t('ui.saving'))?>">
<a class="skip-link" href="#main-content" tabindex="0"><?=e(t('nav.skip'))?></a>

  <main class="register-box" id="main-content" tabindex="-1">
    <a class="brand" href="index.php"><img src="assets/images/logo.png" alt="STUDYCLUB" width="152" height="152"></a><?php language_switcher(); ?><h1><?=ui_icon('user-round-cog','section')?><?=e(t('auth.create'))?></h1>

    <?php if ($message !== ''): ?>
      <p class="msg" role="alert"><?= e($message) ?></p>
    <?php endif; ?>

    <?php render_edit_errors($errors); ?>
    <form method="POST">
      <?= csrf_field() ?>
      <label for="nom"><?=e(t('common.name'))?></label>
      <input type="text" name="nom" placeholder="<?=e(t('common.name'))?>" required id="nom" maxlength="100" autocomplete="family-name" value="<?=e(retained_text('nom'))?>"<?=field_error_attributes('nom',$errors)?>><?php render_field_error('nom',$errors); ?>
      <label for="prenom"><?=e(t('common.first_name'))?></label>
      <input type="text" name="prenom" placeholder="<?=e(t('common.first_name'))?>" required id="prenom" maxlength="100" autocomplete="given-name" value="<?=e(retained_text('prenom'))?>"<?=field_error_attributes('prenom',$errors)?>><?php render_field_error('prenom',$errors); ?>
      <label for="email"><?=e(t('auth.email'))?></label>
      <input type="email" name="email" placeholder="<?=e(t('auth.email'))?>" required id="email" maxlength="150" autocomplete="email" value="<?=e(retained_text('email',150))?>"<?=field_error_attributes('email',$errors)?>><?php render_field_error('email',$errors); ?>
      <label for="mot_de_passe"><?=e(t('auth.password'))?></label>
      <input type="password" name="mot_de_passe" placeholder="<?=e(t('auth.password'))?>" required id="mot_de_passe" autocomplete="new-password" minlength="12"<?=field_error_attributes('mot_de_passe',$errors,'password-help')?>><?php render_field_error('mot_de_passe',$errors); ?>
      <p id="password-help"><?=e(t('auth.password_help'))?></p>
      <button type="submit"><?=ui_icon('plus','action')?><span data-ui-label><?=e(t('auth.register'))?></span></button>
    </form>

    <!-- 🔙 Bouton Retour -->
    <a href="login.php" class="btn-retour"><?=e(t('auth.back_login'))?></a>

  </main>

<?php ui_script_tag(); ?>
</body>
</html>
