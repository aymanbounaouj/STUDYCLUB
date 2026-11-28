<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$conn = app_connection();
$authenticatedUser = require_auth();
$canCreateClub = $authenticatedUser['role'] === 'admin';
$clubAdded = false;
$formError = '';
$nameConflict = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
  $authenticatedUser = require_role('admin');
  require_valid_csrf();
  $clubAdded = submit_inline(function () use ($conn, $authenticatedUser, &$nameConflict): void {
    $nom = submitted_text('nom_club');
    $desc = submitted_text('description');
    try {
      if (MEMBERSHIP_APPLICATIONS_ENABLED) {
        create_club($conn, $authenticatedUser, $nom, $desc);
      } else {
        once_per_submission('clubs', [$nom, $desc],
          static fn () => create_club($conn, $authenticatedUser, $nom, $desc));
      }
    } catch (InvalidSubmission $error) {
      if ($error->translationKey !== 'club.name_duplicate') { throw $error; }
      $nameConflict = true;
    }
  }, $formError);
  if ($nameConflict) {
    $clubAdded = false;
    $formError = t('club.name_duplicate');
    http_response_code(409);
  }
}

$search = handle_submission(fn()=>query_text('q'));
$list = handle_submission(fn()=>paginated($conn,'FROM clubs','id_club,nom_club,description,date_creation'.(MEMBERSHIP_APPLICATIONS_ENABLED ? ',archived_at' : ''),
  "nom_club LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!'",[literal_search($search),literal_search($search)],'id_club DESC'));
include __DIR__ . '/../includes/header.php';
?>

<main class="container" id="main-content" tabindex="-1">
  <h1><?=ui_icon('users-round','section')?><?=e(t('nav.clubs'))?></h1>

  <?php if ($canCreateClub): ?>
    <?php render_form_error($formError);?>
  <form <?= $formError!==''?'aria-describedby="form-error"':'' ?> method="POST" class="form">
      <?= csrf_field() ?>
      <label for="nom_club"><?=e(t('club.name'))?></label>
      <input type="text" name="nom_club" placeholder="<?=e(t('club.name'))?>" required id="nom_club" maxlength="100" value="<?=e($formError!==''?retained_text('nom_club',150):'')?>"<?= $nameConflict ? ' aria-invalid="true" aria-describedby="form-error"' : '' ?>>
      <label for="description"><?=e(t('common.description'))?></label>
      <textarea name="description" placeholder="<?=e(t('common.description'))?>" id="description"><?=e($formError!==''?retained_text('description',65535):'')?></textarea>
      <button type="submit" name="ajouter"><?=ui_icon('plus','action')?><span data-ui-label><?=e(t('club.create'))?></span></button><?php ui_cancel_link('clubs.php'); ?>
    </form>
  <?php endif; ?>

  <?php if ($clubAdded): ?>
    <p class="success" role="status"><?=ui_icon('circle-check')?><?=e(t('club.created'))?></p>
  <?php endif; ?>

  <h2><?=ui_icon('users-round','section')?><?=e(t('club.list'))?></h2>
  <form method="GET" class="filter-form"><label for="q"><?=e(t('club.search'))?></label><input id="q" name="q" value="<?=e($search)?>" maxlength="100"><button><?=ui_icon('search','action')?><span data-ui-label><?=e(t('common.search'))?></span></button><a href="clubs.php"><?=ui_icon('x','action')?><?=e(t('common.clear'))?></a></form>
  <?php if(in_array($authenticatedUser['role'],['admin','encadrant'],true)):?><p><a class="back-link" href="club-export.php?q=<?=e(urlencode($search))?>"><?=ui_icon('download','action')?><?=e(t('club.export'))?></a><?=e(t('club.export_help'))?></p><?php endif;?>
  <div class="table-scroll" role="region" aria-label="<?=e(t('nav.clubs'))?>" tabindex="0">
  <table>
    <tr><th scope="col"><?=e(t('common.name'))?></th><th scope="col"><?=e(t('common.description'))?></th><th scope="col"><?=e(t('common.date'))?></th></tr>
    <?php
    if (!$list['rows']) {
      echo '<tr><td colspan="3">' . ui_icon($search !== '' ? 'search-x' : 'info') . e(($search!=='' ? t('ui.no_results') : t('club.empty'))) . '</td></tr>';
    }
    foreach($list['rows'] as $c){
      echo '<tr><td><a dir="auto" href="club.php?id=' . e($c['id_club']) . '">' . e($c['nom_club']) . '</a>' . (($c['archived_at'] ?? null) !== null ? ' · '.ui_icon('archive').e(t('lifecycle.archived')) : '') . '</td><td>';
      if (mb_strlen((string)$c['description'], 'UTF-8') > 240) {
        echo '<details class="table-description"><summary>' . ui_icon('chevron-down') . ui_icon('chevron-up') . e(t('common.description'))
          . '</summary><p dir="auto" class="prose">' . e($c['description']) . '</p></details>';
      } else {
        echo '<span dir="auto">' . e($c['description']) . '</span>';
      }
      echo '</td><td>' . e(localized_datetime($c['date_creation'])) . '</td></tr>';
    }
    ?>

  </table>
  </div>
  <?php pagination_links($list,['q'=>$search]); ?>


</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
