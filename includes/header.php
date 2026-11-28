<?php
require_once __DIR__ . '/bootstrap.php';
$conn = app_connection();
$navigationUser = require_auth();
$productConfig = app_product_config();
$pageTitles = ['dashboard.php' => t('nav.dashboard'), 'clubs.php' => t('nav.clubs'),
  'membres.php' => t('nav.members'), 'evenements.php' => t('nav.events'),
  'messages.php' => t('nav.messages'), 'notifications.php' => t('nav.notifications'), 'users.php'=>t('nav.accounts'), 'settings.php' => t('nav.profile')];
$currentPage = basename($_SERVER['SCRIPT_NAME']);
if (MEMBERSHIP_APPLICATIONS_ENABLED) { $pageTitles['applications.php']=t('nav.applications'); }
$activePage = ['club.php'=>'clubs.php','club-edit.php'=>'clubs.php','event.php'=>'evenements.php',
  'event-edit.php'=>'evenements.php','message.php'=>'messages.php','account.php'=>'users.php','account-new.php'=>'users.php'][$currentPage] ?? $currentPage;
$unreadQuery = $conn->prepare('SELECT COUNT(*) FROM notifications WHERE id_user=? AND lu=0');
$unreadQuery->execute([$navigationUser['id_user']]);
$unreadCount = (int) $unreadQuery->fetchColumn();
?>
<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(locale_direction()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php
  $recordTitle = match ($currentPage) {
      'club.php' => $club['nom_club'] ?? '',
      'event.php' => $event['titre'] ?? '',
      'message.php' => t('message.detail'),
      'account-new.php' => t('account.create'),
      'club-edit.php' => t('club.edit_title'),
      'event-edit.php' => t('event.edit'),
      'account.php' => ($target['prenom'] ?? '').' '.($target['nom'] ?? ''),
      default => '',
  };
  ?>
  <title><?= e(trim($recordTitle) !== '' ? $recordTitle.' — '.($pageTitles[$activePage] ?? 'STUDYCLUB') : ($pageTitles[$activePage] ?? 'STUDYCLUB')) ?> — STUDYCLUB</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= e((string) filemtime(__DIR__ . '/../assets/css/style.css')) ?>">
</head>
<body class="dashboard-layout" data-ui-scope="<?=e((string)$navigationUser['id_user'])?>" data-ui-busy="<?=e(t('ui.saving'))?>">
<a class="skip-link" href="#main-content" tabindex="0"><?= e(t('nav.skip')) ?></a>
<aside class="sidebar">

  <a class="brand" href="dashboard.php"><img src="../assets/images/logo.png" alt="STUDYCLUB" width="152" height="152"></a>
  <p class="institution"><?= e($productConfig['institution']) ?></p>
  <?php ob_start(); ?>
  <nav aria-label="<?= e(t('nav.main')) ?>">
    <ul>
      <?php
      $navigationGroups = [
          'nav.workspace' => ['dashboard.php','clubs.php','applications.php','evenements.php'],
          'nav.administration' => ['users.php','membres.php'],
          'nav.personal' => ['messages.php','notifications.php','settings.php'],
      ];
      $navigationIcons = ['dashboard.php'=>'layout-dashboard','clubs.php'=>'users-round','applications.php'=>'clipboard-list','evenements.php'=>'calendar-days','users.php'=>'users','membres.php'=>'user-round-check','messages.php'=>'mail','notifications.php'=>'bell','settings.php'=>'settings'];
      foreach ($navigationGroups as $groupTitle => $files):
          if ($groupTitle === 'nav.administration' && $navigationUser['role'] !== 'admin') { continue; }
      ?>
      <li class="nav-group"><?= e(t($groupTitle)) ?></li>
      <?php foreach ($files as $file): if (!isset($pageTitles[$file])) { continue; } $title = $pageTitles[$file]; ?>
        <?php if (in_array($file,['membres.php','users.php'],true) && $navigationUser['role'] !== 'admin') { continue; } ?>
        <li><a href="<?= e($file) ?>"<?= $activePage === $file ? ' aria-current="page"' : '' ?>><?=ui_icon($navigationIcons[$file], 'nav')?><span class="nav-label"><?= e($title) ?></span><?php if($file==='notifications.php'):?><span class="nav-count"><?=e(t('notification.unread',['count'=>localized_number($unreadCount)]))?></span><?php endif;?></a></li>
      <?php endforeach; endforeach; ?>
      <li><form method="POST" action="../logout.php" class="logout-form">
        <?= csrf_field() ?>
        <button type="submit" class="logout"><?=ui_icon('log-out','nav')?><span data-ui-label><?= e(t('nav.logout')) ?></span></button>
      </form></li>
    </ul>
  </nav>
  <?php $navigationMarkup = ob_get_clean(); ?>
  <div class="desktop-navigation"><?= $navigationMarkup ?></div>
  <button type="button" class="mobile-menu-button" data-open-menu aria-controls="mobile-drawer" aria-expanded="false"><?=ui_icon('menu','nav')?><span data-ui-label><?=e(t('nav.main'))?></span></button>
  <dialog id="mobile-drawer" aria-labelledby="mobile-nav-title">
    <div class="drawer-heading"><h2 id="mobile-nav-title"><?=e(t('nav.main'))?></h2><button type="button" data-close-menu><?=ui_icon('x','action')?><span data-ui-label><?=e(t('common.close'))?></span></button></div>
    <?= $navigationMarkup ?>
  </dialog>
  <details class="mobile-navigation">
    <summary class="icon-disclosure"><?=ui_icon('menu','nav')?><?= e(t('nav.main')) ?><?=ui_icon('chevron-down')?><?=ui_icon('chevron-up')?></summary>
    <?= $navigationMarkup ?>
  </details>
  <?php language_switcher(); ?>
</aside>
<?php if(isset($_SESSION['product_notice'])): ?><p class="flash-message" role="status"><?=ui_icon('circle-check')?><?=e($_SESSION['product_notice'])?></p><?php unset($_SESSION['product_notice']); endif;?>
