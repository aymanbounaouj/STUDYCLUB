<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$conn = app_connection();
$authenticatedUser = require_auth();
$messageSent = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyer'])) {
  $authenticatedUser = require_auth();
  require_valid_csrf();
  $messageSent = submit_inline(function () use ($conn, $authenticatedUser): void {
    $receiverId = submitted_id('id_recepteur');
    $content = submitted_text('contenu');
    once_per_submission('messages', [$receiverId, $content],
      static fn () => send_message($conn, $authenticatedUser, $receiverId, $content));
  }, $formError);

}

$box=handle_submission(fn()=>query_text('box','inbox'));
handle_submission(fn()=>validate_submission(in_array($box,['inbox','sent'],true)));
$recipientSearch=handle_submission(fn()=>query_text('recipient'));
$list=handle_submission(fn()=>paginated($conn,'FROM messages m JOIN users u ON u.id_user='
  . ($box==='sent'?'m.id_recepteur':'m.id_emetteur'),'m.id_msg,u.nom,u.prenom,m.contenu,m.date_envoi',
  $box==='sent'?'m.id_emetteur=?':'m.id_recepteur=?',[$authenticatedUser['id_user']],'m.date_envoi DESC,m.id_msg DESC'));
include __DIR__ . '/../includes/header.php';
?>

<main class="container" id="main-content" tabindex="-1">
  <h1><?=ui_icon('mail','section')?><?=e(t('nav.messages'))?></h1>
  <nav class="tabs" aria-label="<?=e(t('common.folders'))?>"><a href="messages.php" <?=$box==='inbox'?'aria-current="page"':''?>><?=ui_icon('mail','action')?><?=e(t('message.inbox'))?></a><a href="messages.php?box=sent" <?=$box==='sent'?'aria-current="page"':''?>><?=ui_icon('mail','action')?><?=e(t('message.sent'))?></a></nav>
  <form method="GET" class="filter-form"><input type="hidden" name="box" value="<?=e($box)?>"><label for="recipient"><?=e(t('message.search'))?></label><input id="recipient" name="recipient" maxlength="100" value="<?=e($recipientSearch)?>"><button><?=ui_icon('search','action')?><span data-ui-label><?=e(t('common.search'))?></span></button></form><p><?=e(t('message.limit'))?></p>

  <!-- 🔹 Formulaire d'envoi -->
  <?php render_form_error($formError);?>
  <form <?= $formError!==''?'aria-describedby="form-error"':'' ?> method="POST" class="form-container">
    <?= csrf_field() ?>

    <label for="id_recepteur"><?=e(t('message.recipient'))?></label>
      <select name="id_recepteur" required id="id_recepteur">
      <option value=""><?=e(t('message.select'))?></option>
      <?php
      // afficher tous les utilisateurs sauf l'utilisateur connecté
      $activeRecipients = ACCOUNT_MANAGEMENT_ENABLED ? ' AND is_active=1' : '';
      $res = $conn->prepare("SELECT id_user, prenom, nom, role FROM users WHERE id_user != ?$activeRecipients AND (nom LIKE ? ESCAPE '!' OR prenom LIKE ? ESCAPE '!') ORDER BY nom,prenom,id_user LIMIT 50");
      $res->execute([$authenticatedUser['id_user'],literal_search($recipientSearch),literal_search($recipientSearch)]);
      while($u = $res->fetch()){
        echo '<option value="' . e($u['id_user']) . '"' . ($formError!==''&&retained_text('id_recepteur')===(string)$u['id_user']?' selected':'') . '>' . e($u['prenom']) . ' '
          . e($u['nom']) . ' (' . e(localized_role($u['role'])) . ')</option>';
      }
      ?>
    </select>

    <label for="contenu"><?=e(t('message.body'))?></label>
      <textarea name="contenu" placeholder="<?=e(t('message.placeholder'))?>" required id="contenu"><?=e($formError!==''?retained_text('contenu',65535):'')?></textarea>
    <button type="submit" name="envoyer"><?=ui_icon('mail','action')?><span data-ui-label><?=e(t('message.send'))?></span></button><?php ui_cancel_link('messages.php'); ?>
  </form>

  <?php if ($messageSent): ?>
    <p class="success" role="status"><?=ui_icon('circle-check')?><?=e(t('message.success'))?></p>
  <?php endif; ?>

  <!-- 🔹 Derniers messages reçus -->
  <div class="table-container">
    <h2><?= $box==='sent'?t('message.sent'):t('dashboard.inbox') ?></h2>
    <div class="table-scroll" role="region" aria-label="<?=e(t('nav.messages'))?>" tabindex="0">
  <table>
      <tr><th scope="col"><?= $box==='sent'?t('message.recipient'):t('message.sender') ?></th><th scope="col"><?=e(t('message.content'))?></th><th scope="col"><?=e(t('common.date'))?></th></tr>
      <?php
      if (!$list['rows']) {
          echo '<tr><td colspan="3">' . ($box==='sent'?t('message.no_sent'):t('message.no_received')) . '</td></tr>';
      } else {
          foreach($list['rows'] as $msg) {
              echo '<tr><td>' . e($msg['prenom']) . ' ' . e($msg['nom']) . '</td><td>'
                . e($msg['contenu']) . '<br><a href="message.php?id=' . e($msg['id_msg']) . '">' . ui_icon('eye') . e(t('message.open')) . '</a></td><td>' . e(localized_datetime($msg['date_envoi'])) . '</td></tr>';
          }
      }
      ?>
    </table>
  </div>
  <?php pagination_links($list,['box'=>$box,'recipient'=>$recipientSearch]); ?>
  </div>


</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
