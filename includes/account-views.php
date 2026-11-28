<?php
declare(strict_types=1);

/** Shared real forms, also rendered with synthetic values by schema-free UI tests. */
function render_account_provision_form(array $values, array $errors): void
{ ?>
<p><?=e(t('account.provision_help'))?></p>
<?php render_edit_errors($errors); ?>
<form method="POST" class="panel form" autocomplete="off">
<?=csrf_field()?>
<?php foreach (['nom'=>'common.name','prenom'=>'common.first_name','email'=>'auth.email'] as $field=>$label): ?>
<label for="<?=e($field)?>"><?=e(t($label))?></label>
<input id="<?=e($field)?>" name="<?=e($field)?>" type="<?=$field==='email'?'email':'text'?>" maxlength="<?=$field==='email'?150:100?>" value="<?=e($values[$field]??'')?>" required<?=field_error_attributes($field,$errors)?>>
<?php render_field_error($field,$errors); endforeach; ?>
<label for="role"><?=e(t('common.role'))?></label>
<select id="role" name="role" required<?=field_error_attributes('role',$errors)?>>
<?php foreach(['etudiant','encadrant','admin'] as $role): ?><option value="<?=e($role)?>" <?=($values['role']??'etudiant')===$role?'selected':''?>><?=e(localized_role($role))?></option><?php endforeach; ?>
</select><?php render_field_error('role',$errors); ?>
<label for="mot_de_passe"><?=e(t('account.initial_password'))?></label>
<input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password" required<?=field_error_attributes('mot_de_passe',$errors,'password-help')?>>
<p id="password-help"><?=e(t('account.password_help'))?></p><?php render_field_error('mot_de_passe',$errors); ?>
<label for="current_password"><?=e(t('account.confirm_password'))?></label>
<input id="current_password" name="current_password" type="password" autocomplete="current-password" required<?=field_error_attributes('current_password',$errors)?>>
<?php render_field_error('current_password',$errors); ?>
<button><?=ui_icon('plus','action')?><span data-ui-label><?=e(t('account.create'))?></span></button><?php ui_cancel_link('users.php'); ?>
</form>
<?php }

function render_account_manage_form(array $target, array $values, array $errors): void
{ ?>
<p><?=e($target['prenom'].' '.$target['nom'])?> — <?=e(localized_role($target['role']))?> — <?=e(t((int)$target['is_active']===1?'account.active':'account.inactive'))?></p>
<p><?=e(t('account.manage_help'))?></p>
<?php render_edit_errors($errors); ?>
<form method="POST" class="panel form">
<?=csrf_field()?><input type="hidden" name="version" value="<?=e((string)$target['session_version'])?>">
<label for="action"><?=e(t('account.action'))?></label>
<select id="action" name="action" required<?=field_error_attributes('action',$errors)?>>
<?php foreach(['revoke','role',((int)$target['is_active']===1?'disable':'reactivate')] as $action): ?><option value="<?=e($action)?>" <?=($values['action']??'revoke')===$action?'selected':''?>><?=e(t('account.action_'.$action))?></option><?php endforeach; ?>
</select><?php render_field_error('action',$errors); ?>
<label for="role"><?=e(t('account.new_role'))?></label>
<select id="role" name="role" required aria-describedby="role-help">
<?php foreach(['etudiant','encadrant','admin'] as $role): ?><option value="<?=e($role)?>" <?=($values['role']??$target['role'])===$role?'selected':''?>><?=e(localized_role($role))?></option><?php endforeach; ?>
</select><p id="role-help"><?=e(t('account.role_help'))?></p>
<label for="current_password"><?=e(t('account.confirm_password'))?></label>
<input id="current_password" name="current_password" type="password" autocomplete="current-password" required<?=field_error_attributes('current_password',$errors)?>>
<?php render_field_error('current_password',$errors); ?>
<button><?=ui_icon('save','action')?><span data-ui-label><?=e(t('common.save_changes'))?></span></button><?php ui_cancel_link('users.php'); ?>
</form>
<?php }
