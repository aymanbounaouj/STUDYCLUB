<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$conn = app_connection();
require_role('admin');
$memberAdded = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
  $actor = require_role('admin');
  require_valid_csrf();
  $memberAdded = submit_inline(static function () use ($conn, $actor): void {
    add_membership($conn, $actor, submitted_id('id_user'), submitted_id('id_club'), submitted_text('role_membre'));
  }, $formError);

}

$activeMembers = MEMBERSHIP_APPLICATIONS_ENABLED ? 'm.ended_at IS NULL AND ' : '';
$memberSearch=handle_submission(fn()=>query_text('q'));
$memberList=handle_submission(fn()=>paginated($conn,'FROM membres m JOIN users u ON u.id_user=m.id_user JOIN clubs c ON c.id_club=m.id_club',
  'u.nom,u.prenom,c.nom_club,m.role_membre,m.date_adhesion',$activeMembers."(u.nom LIKE ? ESCAPE '!' OR u.prenom LIKE ? ESCAPE '!' OR c.nom_club LIKE ? ESCAPE '!')",
  [literal_search($memberSearch),literal_search($memberSearch),literal_search($memberSearch)],'m.date_adhesion DESC,m.id_membre DESC'));
include __DIR__ . '/../includes/header.php';
?>

<main class="container" id="main-content" tabindex="-1">
  <h1><?=ui_icon('user-round-check','section')?><?=e(t('nav.members'))?></h1>

  <!-- 🌟 Formulaire d'ajout -->
  <?php render_form_error($formError);?>
  <form <?= $formError!==''?'aria-describedby="form-error"':'' ?> method="POST" class="form">
    <?= csrf_field() ?>
    <label for="id_user"><?=e(t('common.user'))?></label>
      <select name="id_user" required id="id_user">
      <option value=""><?=e(t('member.select'))?></option>
      <?php
      $users = $conn->query("SELECT id_user, nom, prenom FROM users ORDER BY nom ASC");
      while($u = $users->fetch()){
        echo '<option value="' . e($u['id_user']) . '"' . ($formError!==''&&retained_text('id_user')===(string)$u['id_user']?' selected':'') . '>' . e($u['nom']) . ' '
          . e($u['prenom']) . '</option>';
      }
      ?>
    </select>

    <label for="id_club"><?=e(t('common.club'))?></label>
      <select name="id_club" required id="id_club">
      <option value=""><?=e(t('club.select'))?></option>
      <?php
      $clubs = $conn->query('SELECT id_club, nom_club FROM clubs'.(MEMBERSHIP_APPLICATIONS_ENABLED ? ' WHERE archived_at IS NULL' : '').' ORDER BY nom_club ASC');
      while($c = $clubs->fetch()){
        echo '<option value="' . e($c['id_club']) . '"' . ($formError!==''&&retained_text('id_club')===(string)$c['id_club']?' selected':'') . '>' . e($c['nom_club']) . '</option>';
      }
      ?>
    </select>

    <label for="role_membre"><?=e(t('member.role_label'))?></label>
      <select name="role_membre" id="role_membre">
      <option value="Membre" <?=$formError!==''&&retained_text('role_membre')==='Membre'?'selected':''?>><?=e(t('member.member'))?></option>
      <option value="Président" <?=$formError!==''&&retained_text('role_membre')==='Président'?'selected':''?>><?=e(t('member.president'))?></option>
      <option value="Secrétaire" <?=$formError!==''&&retained_text('role_membre')==='Secrétaire'?'selected':''?>><?=e(t('member.secretary'))?></option>
    </select>

    <button type="submit" name="ajouter"><?=ui_icon('user-round-check','action')?><span data-ui-label><?=e(t('member.add'))?></span></button><?php ui_cancel_link('membres.php'); ?>
  </form>

  <?php if ($memberAdded): ?>
    <p class="success" role="status"><?=ui_icon('circle-check')?><?=e(t('member.created'))?></p>
  <?php endif; ?>

  <hr>

  <!-- 🔹 Tableau des membres -->
  <h2><?=ui_icon('user-round-check','section')?><?=e(t('member.list'))?></h2>
  <form method="GET" class="filter-form"><label for="q"><?=e(t('member.search'))?></label><input id="q" name="q" value="<?=e($memberSearch)?>" maxlength="100"><button><?=ui_icon('search','action')?><span data-ui-label><?=e(t('common.search'))?></span></button></form>
  <div class="table-scroll" role="region" aria-label="<?=e(t('nav.members'))?>" tabindex="0">
  <table>
    <tr>
      <th scope="col"><?=e(t('common.name'))?></th>
      <th scope="col"><?=e(t('common.first_name'))?></th>
      <th scope="col"><?=e(t('common.club'))?></th>
      <th scope="col"><?=e(t('common.role'))?></th>
      <th scope="col"><?=e(t('member.date'))?></th>
    </tr>

    <?php
    if ($memberList['rows']) {
      foreach($memberList['rows'] as $m) {
        echo '<tr><td>' . e($m['nom']) . '</td><td>' . e($m['prenom'])
          . '</td><td>' . e($m['nom_club']) . '</td><td>' . e(localized_role($m['role_membre']))
          . '</td><td>' . e(localized_date($m['date_adhesion'])) . '</td></tr>';
      }
    } else {
      echo "<tr><td colspan='5'>" . e(t('member.empty')) . "</td></tr>";
    }
    ?>
  </table>
  </div>
  <?php pagination_links($memberList,['q'=>$memberSearch]); ?>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
