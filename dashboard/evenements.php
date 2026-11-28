<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$conn = app_connection();
$authenticatedUser = require_auth();
$canCreateEvent = in_array($authenticatedUser['role'], ['admin', 'encadrant'], true);
$eventAdded = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
  $authenticatedUser = require_any_role(['admin', 'encadrant']);
  require_valid_csrf();
  $eventAdded = submit_inline(function () use ($conn, $authenticatedUser): void {
    $titre = submitted_text('titre');
    $description = submitted_text('description');
    $dateEvent = submitted_text('date_event');
    $statut = submitted_text('statut');
    $clubId = submitted_id('id_club');
    once_per_submission('events', [$titre, $description, $dateEvent, $statut, $clubId],
      static fn () => add_event($conn, $authenticatedUser, $titre, $description, $dateEvent, $statut, $clubId));
  }, $formError);

}

$search = handle_submission(fn()=>query_text('q'));
$statusFilter = handle_submission(fn()=>query_text('status'));
handle_submission(fn()=>validate_submission(in_array($statusFilter,['','à venir','terminé'],true)));
$where = "e.titre LIKE ? ESCAPE '!'";
$params = [literal_search($search)];
$today = institution_day();
if ($statusFilter === 'à venir') {
    $where .= " AND e.statut='à venir' AND e.date_event>=?";
    $params[] = $today;
} elseif ($statusFilter === 'terminé') {
    $where .= " AND (e.statut='terminé' OR (e.statut='à venir' AND e.date_event<?))";
    $params[] = $today;
}
$list=handle_submission(fn()=>paginated($conn,'FROM evenements e LEFT JOIN clubs c ON c.id_club=e.id_club',
  'e.id_event,e.titre,e.date_event,e.statut,c.nom_club',$where,$params,'e.date_event DESC,e.id_event DESC'));
include __DIR__ . '/../includes/header.php';
?>

<main class="container" id="main-content" tabindex="-1">
  <h1><?=ui_icon('calendar-days','section')?><?=e(t('nav.events'))?></h1>
  <?php if ($canCreateEvent): ?>
    <?php render_form_error($formError);?>
  <form <?= $formError!==''?'aria-describedby="form-error"':'' ?> method="POST" class="form">
      <?= csrf_field() ?>
      <label for="titre"><?=e(t('common.title'))?></label>
      <input type="text" name="titre" placeholder="<?=e(t('common.title'))?>" required id="titre" maxlength="150" value="<?=e($formError!==''?retained_text('titre',150):'')?>">
      <label for="description"><?=e(t('common.description'))?></label>
      <textarea name="description" placeholder="<?=e(t('common.description'))?>" id="description"><?=e($formError!==''?retained_text('description',65535):'')?></textarea>
      <label for="date_event"><?=e(t('event.date'))?></label>
      <input type="date" name="date_event" required id="date_event" aria-describedby="event-date-help" value="<?=e($formError!==''?retained_text('date_event',150):'')?>">
      <label for="id_club"><?=e(t('event.organizer'))?></label>
      <select name="id_club" id="id_club" required>
        <option value=""><?=e(t('club.select'))?></option>
        <?php
        $availableClubs = $conn->prepare($authenticatedUser['role'] === 'admin'
          ? 'SELECT id_club, nom_club FROM clubs'.(MEMBERSHIP_APPLICATIONS_ENABLED ? ' WHERE archived_at IS NULL' : '').' ORDER BY nom_club'
          : 'SELECT id_club, nom_club FROM clubs WHERE responsable_id=?'.(MEMBERSHIP_APPLICATIONS_ENABLED ? ' AND archived_at IS NULL' : '').' ORDER BY nom_club');
        $availableClubs->execute($authenticatedUser['role'] === 'admin' ? [] : [$authenticatedUser['id_user']]);
        foreach ($availableClubs as $club) {
          echo '<option value="' . e($club['id_club']) . '"' . ($formError!==''&&retained_text('id_club')===(string)$club['id_club']?' selected':'') . '>' . e($club['nom_club']) . '</option>';
        }
        ?>
      </select>
      <?php if ($authenticatedUser['role'] === 'encadrant'): ?>
        <p id="supervisor-club-help"><?=e(t('event.supervisor_help'))?></p>
      <?php endif; ?>
      <label for="statut"><?=e(t('common.status'))?></label>
      <select name="statut" id="statut" aria-describedby="event-date-help">
        <option value="à venir" <?=retained_text('statut')!=='terminé'?'selected':''?>><?=e(t('event.upcoming'))?></option>
        <option value="terminé" <?=$formError!==''&&retained_text('statut')==='terminé'?'selected':''?>><?=e(t('event.completed'))?></option>
      </select>
      <p id="event-date-help"><?=e(t('event.rules'))?></p>
      <button type="submit" name="ajouter" <?= $availableClubs->rowCount()===0?'disabled':'' ?> <?= $authenticatedUser['role']==='encadrant'?'aria-describedby="supervisor-club-help"':'' ?>><?=ui_icon('plus','action')?><span data-ui-label><?=e(t('common.add'))?></span></button><?php ui_cancel_link('evenements.php'); ?>
    </form>
  <?php endif; ?>

  <?php if ($eventAdded): ?>
    <p class="success" role="status"><?=ui_icon('circle-check')?><?=e(t('event.created'))?></p>
  <?php endif; ?>

  <h2><?=ui_icon('calendar-days','section')?><?=e(t('event.list'))?></h2>
  <form method="GET" class="filter-form"><label for="q"><?=e(t('event.search'))?></label><input id="q" name="q" value="<?=e($search)?>" maxlength="100"><label for="status"><?=e(t('common.status'))?></label><select id="status" name="status"><option value=""><?=e(t('common.all'))?></option><?php foreach(['à venir','terminé'] as $s):?><option value="<?=e($s)?>" <?=$statusFilter===$s?'selected':''?>><?=e(localized_event_status($s))?></option><?php endforeach;?></select><button><?=ui_icon('filter','action')?><span data-ui-label><?=e(t('common.filter'))?></span></button><a href="evenements.php"><?=ui_icon('x','action')?><?=e(t('common.clear'))?></a></form>
  <div class="table-scroll" role="region" aria-label="<?=e(t('nav.events'))?>" tabindex="0">
  <table>
    <tr><th scope="col"><?=e(t('common.title'))?></th><th scope="col"><?=e(t('common.date'))?></th><th scope="col"><?=e(t('common.status'))?></th><th scope="col"><?=e(t('common.club'))?></th></tr>
    <?php
    if (!$list['rows']) {
      echo '<tr><td colspan="4">' . ui_icon($search !== '' ? 'search-x' : 'info') . e(($search!=='' ? t('ui.no_results') : t('event.empty'))) . '</td></tr>';
    }
    foreach($list['rows'] as $e){
      echo '<tr><td><a href="event.php?id=' . e($e['id_event']) . '">' . e($e['titre']) . '</a></td><td>' . e(localized_date($e['date_event']))
        . '</td><td>' . e(localized_event_status(effective_event_status((string)$e['statut'], $e['date_event'], $today))) . '</td><td>' . e($e['nom_club'] ?? t('club.unspecified')) . '</td></tr>';
    }
    ?>
  </table>
  </div>
  <?php pagination_links($list,['q'=>$search,'status'=>$statusFilter]); ?>


</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
