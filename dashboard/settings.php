<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$conn = app_connection();
$authenticatedUser = require_auth();
$profileUpdated = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
  $authenticatedUser = require_auth();
  require_valid_csrf();
  $profileUpdated = submit_inline(static function () use ($conn, $authenticatedUser): void {
    update_profile($conn, $authenticatedUser, submitted_text('nom'),
      submitted_text('mot_de_passe', false), submitted_text('mot_de_passe_actuel', false));
  }, $formError);
  // End this session after a password change; other sessions fail the credential-version check.
  if ($profileUpdated && submitted_text('mot_de_passe', false) !== '') {
    logout_user();
    redirect_internal('/STUDYCLUB/login.php');
  }

  $authenticatedUser = require_auth();
}

include __DIR__ . '/../includes/header.php';
?>

<main class="container" id="main-content" tabindex="-1">
  <h1><?=ui_icon('circle-user-round','section')?><?=e(t('nav.profile'))?></h1>
  <section class="panel"><h2><?=ui_icon('settings','section')?><?=e(t('profile.account'))?></h2><p><?=e($authenticatedUser['prenom'].' '.$authenticatedUser['nom'])?></p><p><?=e(t('profile.role'))?><?=e(localized_role($authenticatedUser['role']))?></p><p><?=e(t('profile.optional_name'))?></p></section>

  <?php render_form_error($formError);?>
  <form <?= $formError!==''?'aria-describedby="form-error"':'' ?> method="POST">
    <?= csrf_field() ?>
    <label for="nom"><?=e(t('common.name'))?></label>
      <input type="text" name="nom" placeholder="<?=e(t('profile.new_name'))?>" id="nom" maxlength="100" autocomplete="family-name" value="<?=e($formError!==''?retained_text('nom',150):'')?>">
    <label for="mot_de_passe"><?=e(t('profile.optional_password'))?></label>
    <input type="password" name="mot_de_passe" placeholder="<?=e(t('profile.new_password'))?>" id="mot_de_passe" autocomplete="new-password" minlength="12" aria-describedby="password-help">
    <label for="mot_de_passe_actuel"><?=e(t('profile.current_password'))?></label>
    <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" autocomplete="current-password">
    <p id="password-help"><?=e(t('profile.password_help'))?></p>
    <button type="submit" name="update"><?=ui_icon('save','action')?><span data-ui-label><?=e(t('profile.update'))?></span></button><?php ui_cancel_link('dashboard.php'); ?>
  </form>

  <?php if ($profileUpdated): ?>
    <p class="success" role="status"><?=ui_icon('circle-check')?><?=e(t('profile.saved'))?></p>
  <?php endif; ?>

</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
