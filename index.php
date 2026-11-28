<?php require_once __DIR__ . '/includes/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="<?=e(current_locale())?>" dir="<?=e(locale_direction())?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e(t('home.title'))?></title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= e((string) filemtime(__DIR__ . '/assets/css/style.css')) ?>">
</head>
<body data-ui-scope="visitor" data-ui-busy="<?=e(t('ui.saving'))?>">
<a class="skip-link" href="#main-content" tabindex="0"><?=e(t('nav.skip'))?></a>
<main id="main-content" tabindex="-1">
<?php language_switcher(); ?>

  <!-- 🌟 HERO SECTION -->
  <section class="hero">
    <div class="hero-text">
      <h1><?=e(t('home.welcome'))?> <span>STUDYCLUB</span></h1>
      <p><?=e(t('home.intro'))?> <strong><?=e(t('home.management'))?></strong> <?=e(t('home.detail'))?></p>
      <a href="login.php" class="btn-primary"><?=ui_icon('log-in','action')?><?=e(t('auth.login'))?></a>
      <?php if (!ACCOUNT_MANAGEMENT_ENABLED): ?><a href="register.php" class="btn-outline"><?=ui_icon('plus','action')?><?=e(t('auth.register'))?></a><?php endif; ?>
    </div>

    <div class="hero-image">
      <img src="assets/images/logo.png" alt="STUDYCLUB">
    </div>
  </section>

  <!-- 💡 FEATURES SECTION -->
  <section class="features">
    <h2><?=e(t('home.features'))?></h2>
    <div class="cards">
      <div class="feature-card">
        <h3><?=ui_icon('user-round-check','section')?><?=e(t('home.members'))?></h3>
        <p><?=e(t('home.members_help'))?></p>
      </div>
      <div class="feature-card">
        <h3><?=ui_icon('calendar-days','section')?><?=e(t('home.events'))?></h3>
        <p><?=e(t('home.events_help'))?></p>
      </div>
      <div class="feature-card">
        <h3><?=ui_icon('mail','section')?><?=e(t('nav.messages'))?></h3>
        <p><?=e(t('home.messages_help'))?></p>
      </div>
      <div class="feature-card">
        <h3><?=ui_icon('layout-dashboard','section')?><?=e(t('nav.dashboard'))?></h3>
        <p><?=e(t('home.dashboard_help'))?></p>
      </div>
    </div>
  </section>

</main>
<?php $publicFooter = true; require __DIR__ . '/includes/footer.php'; ?>
