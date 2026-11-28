<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$conn = app_connection();
$authenticatedUser = require_auth();
$upcoming = "statut='à venir' AND date_event >= ?";
$role=$authenticatedUser['role'];
$id=$authenticatedUser['id_user'];
$activeMembership = MEMBERSHIP_APPLICATIONS_ENABLED ? ' AND ended_at IS NULL' : '';
$clubLifecycleColumn = MEMBERSHIP_APPLICATIONS_ENABLED ? ',archived_at' : '';
$scope=$role==='admin'?'':($role==='encadrant'?' AND id_club IN (SELECT id_club FROM clubs WHERE responsable_id=?)':' AND id_club IN (SELECT id_club FROM membres WHERE id_user=?'.$activeMembership.')');
$params=$role==='admin'?[institution_day()]:[institution_day(),$id];
$eventQuery=$conn->prepare("SELECT id_event,titre,date_event,statut FROM evenements WHERE $upcoming $scope ORDER BY date_event ASC,id_event ASC LIMIT 3");$eventQuery->execute($params);$events=$eventQuery->fetchAll();
$eventCounter=$conn->prepare("SELECT COUNT(*) FROM evenements WHERE $upcoming $scope");$eventCounter->execute($params);$eventCount=$eventCounter->fetchColumn();
$supervisorCount = null;
$studentApplications = null;
if ($role === 'etudiant' && MEMBERSHIP_APPLICATIONS_ENABLED) {
    $requests = $conn->prepare(
        "SELECT a.id_club,c.nom_club,c.archived_at,a.statut,a.requested_at,a.reviewed_at
         FROM membership_applications a JOIN clubs c ON c.id_club=a.id_club
         WHERE a.id_user=?
         ORDER BY (a.statut='pending') DESC,a.requested_at DESC,a.id_application DESC LIMIT 5"
    );
    $requests->execute([$id]);
    $studentApplications = $requests->fetchAll(PDO::FETCH_ASSOC);
}
if($role==='admin'){
  $clubCount=$conn->query('SELECT COUNT(*) FROM clubs')->fetchColumn();$memberCount=$conn->query('SELECT COUNT(DISTINCT id_user) FROM membres WHERE 1=1'.$activeMembership)->fetchColumn();
  $supervisorCount=$conn->query("SELECT COUNT(*) FROM users WHERE role='encadrant'"
      . (ACCOUNT_MANAGEMENT_ENABLED ? ' AND is_active=1' : ''))->fetchColumn();
  if (MEMBERSHIP_APPLICATIONS_ENABLED) {
      $pendingCount=$conn->query("SELECT COUNT(*) FROM membership_applications WHERE statut='pending'")->fetchColumn();
  }
  $myClubs=$conn->query('SELECT id_club,nom_club'.$clubLifecycleColumn.' FROM clubs ORDER BY id_club DESC LIMIT 5')->fetchAll();
}else{
  $clubWhere=$role==='encadrant'?'responsable_id=?':'id_club IN (SELECT id_club FROM membres WHERE id_user=?'.$activeMembership.')';
  $clubCounter=$conn->prepare('SELECT COUNT(*) FROM clubs WHERE '.$clubWhere);$clubCounter->execute([$id]);$clubCount=$clubCounter->fetchColumn();
  $members=$conn->prepare($role==='encadrant'?'SELECT COUNT(DISTINCT m.id_user) FROM membres m JOIN clubs c ON c.id_club=m.id_club WHERE c.responsable_id=?'.(MEMBERSHIP_APPLICATIONS_ENABLED ? ' AND m.ended_at IS NULL' : '') : 'SELECT COUNT(*) FROM messages WHERE id_recepteur=?');$members->execute([$id]);$memberCount=$members->fetchColumn();
  $clubQuery=$conn->prepare('SELECT id_club,nom_club'.$clubLifecycleColumn.' FROM clubs WHERE '.$clubWhere.' ORDER BY id_club DESC LIMIT 5');$clubQuery->execute([$id]);$myClubs=$clubQuery->fetchAll();
}
include __DIR__ . '/../includes/header.php';
?>
<main class="container" id="main-content" tabindex="-1">
  <h1><?=ui_icon('layout-dashboard','section')?><?=e(t('dashboard.welcome'))?> <?= e($authenticatedUser['prenom'] . ' ' . $authenticatedUser['nom'] . ' (' . localized_role($authenticatedUser['role']) . ')') ?></h1>
  <p><?=e(['admin'=>t('dashboard.admin_intro'),'encadrant'=>t('dashboard.supervisor_intro'),'etudiant'=>t('dashboard.student_intro')][$role])?></p>
  <section class="welcome-panel" aria-label="<?=e(t('dashboard.actions'))?>"><a class="action-link" href="<?= $role === 'admin' && ($pendingCount ?? 0) > 0 ? 'applications.php' : 'clubs.php' ?>"><?=ui_icon($role === 'admin' && ($pendingCount ?? 0) > 0 ? 'clipboard-list' : 'users-round','action')?><?= $role === 'admin' ? (($pendingCount ?? 0) > 0 ? e(t('nav.applications')) : e(t('dashboard.manage'))) : e(t('dashboard.discover')) ?></a><a href="evenements.php"><?=ui_icon('calendar-days','action')?><?=e(t('dashboard.events_link'))?></a><a href="messages.php"><?=ui_icon('mail','action')?><?=e(t('dashboard.messages_link'))?></a></section>
  <section class="cards" aria-label="<?=e(t('dashboard.stats'))?>">
    <div class="card"><h2><?=ui_icon('users-round','metric')?><?=$role==='admin'?t('dashboard.total'):($role==='encadrant'?t('dashboard.assigned'):t('dashboard.mine'))?></h2><p><?= e(localized_number((int)$clubCount)) ?></p></div>
    <div class="card"><h2><?=ui_icon($role === 'etudiant' ? 'mail' : 'user-round-check','metric')?><?=$role==='etudiant'?t('dashboard.inbox'):t('dashboard.members')?></h2><p><?= e(localized_number((int)$memberCount)) ?></p></div>
    <div class="card"><h2><?=ui_icon('calendar-days','metric')?><?=e(t('dashboard.future'))?></h2><p><?= e(localized_number((int)$eventCount)) ?></p></div>
    <?php if ($supervisorCount !== null): ?>
      <div class="card"><h2><?=ui_icon('shield-check','metric')?><?=e(t('dashboard.supervisors'))?></h2><p><?=e(localized_number((int)$supervisorCount))?></p></div>
      <?php if (isset($pendingCount)): ?>
        <div class="card"><h2><?=ui_icon('clock-3','metric')?><?=e(t('dashboard.pending'))?></h2><p><?=e(localized_number((int)$pendingCount))?></p></div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
  <section class="panel"><h2><?=ui_icon('users-round','section')?><?=$role==='admin'?t('dashboard.recent'):t('dashboard.mine')?></h2><ul class="activity-list"><?php foreach($myClubs as $club):?><li><a href="club.php?id=<?=e($club['id_club'])?>"><?=e($club['nom_club'])?></a><?php if (($club['archived_at'] ?? null) !== null): ?><span><?=e(t('lifecycle.archived'))?></span><?php endif; ?></li><?php endforeach;?></ul><?php if(!$myClubs):?><p><?=$role==='encadrant'?t('dashboard.no_assigned'):t('dashboard.no_membership')?></p><?php endif;?></section>
  <?php if ($studentApplications !== null): ?>
  <section class="panel" aria-labelledby="student-applications-title">
    <h2 id="student-applications-title"><?=ui_icon('clipboard-list','section')?><?=e(t('application.mine'))?></h2>
    <?php if ($studentApplications === []): ?>
      <p><?=e(t('application.empty'))?></p>
    <?php else: ?>
      <ul class="activity-list">
        <?php foreach ($studentApplications as $application): ?>
        <li>
          <a href="club.php?id=<?=e($application['id_club'])?>"><?=e($application['nom_club'])?></a>
          <span><?=ui_application_icon($application['statut'])?><?=e(application_status_label($application['statut']))?><?php if ($application['archived_at'] !== null): ?> · <?=e(t('lifecycle.archived'))?><?php endif; ?> · <?=e(localized_datetime($application['reviewed_at'] ?? $application['requested_at']))?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <a href="applications.php"><?=e(t('nav.applications'))?></a>
  </section>
  <?php endif; ?>
  <section class="events">
    <h2><?=ui_icon('calendar-days','section')?><?=e(t('dashboard.next'))?></h2>
    <div class="table-scroll" role="region" aria-label="<?=e(t('dashboard.next'))?>" tabindex="0">
      <table>
        <tr><th scope="col"><?=e(t('common.title'))?></th><th scope="col"><?=e(t('common.date'))?></th><th scope="col"><?=e(t('common.status'))?></th></tr>
        <?php foreach ($events as $event): ?>
          <tr><td><a href="event.php?id=<?=e($event['id_event'])?>"><?= e($event['titre']) ?></a></td><td><time datetime="<?=e($event['date_event'])?>"><?=e(localized_date($event['date_event']))?></time></td><td><?= e(localized_event_status($event['statut'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$events): ?><tr><td colspan="3"><?=e(t('dashboard.no_events'))?></td></tr><?php endif; ?>
      </table>
    </div>
  </section>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
