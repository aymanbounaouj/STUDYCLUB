<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn = app_connection();
require_role('admin');
$search=handle_submission(fn()=>query_text('q'));
if(ACCOUNT_MANAGEMENT_ENABLED){handle_submission(fn()=>account_verify_schema($conn));}
$list=handle_submission(fn()=>paginated($conn,'FROM users',ACCOUNT_MANAGEMENT_ENABLED?'id_user,nom,prenom,role,is_active':'nom,prenom,role',
 "nom LIKE ? ESCAPE '!' OR prenom LIKE ? ESCAPE '!'",[literal_search($search),literal_search($search)],'nom,prenom,id_user'));
include __DIR__.'/../includes/header.php';?>
<main class="container" id="main-content" tabindex="-1"><h1><?=ui_icon('users','section')?><?=e(t('accounts.title'))?></h1><p><?=e(t('accounts.help'))?></p>
<?php if(ACCOUNT_MANAGEMENT_ENABLED): ?><p><a class="action-link" href="account-new.php"><?=ui_icon('plus','action')?><?=e(t('account.create'))?></a></p><?php else: ?><p><?=e(t('account.disabled_help'))?></p><?php endif; ?>
<form method="GET" class="filter-form"><label for="q"><?=e(t('accounts.search'))?></label><input id="q" name="q" value="<?=e($search)?>" maxlength="100"><button><?=ui_icon('search','action')?><span data-ui-label><?=e(t('common.search'))?></span></button><a href="users.php"><?=ui_icon('x','action')?><?=e(t('common.clear'))?></a></form>
<div class="table-scroll" role="region" aria-label="<?=e(t('nav.accounts'))?>" tabindex="0"><table><tr><th scope="col"><?=e(t('common.name'))?></th><th scope="col"><?=e(t('common.first_name'))?></th><th scope="col"><?=e(t('common.role'))?></th><?php if(ACCOUNT_MANAGEMENT_ENABLED): ?><th scope="col"><?=e(t('account.manage'))?></th><?php endif; ?></tr><?php foreach($list['rows'] as $row):?><tr><td><?=e($row['nom'])?></td><td><?=e($row['prenom'])?></td><td><?=e(localized_role($row['role']))?></td><?php if(ACCOUNT_MANAGEMENT_ENABLED): ?><td><?=ui_icon((int)$row['is_active']===1?'circle-user-round':'user-round-x')?><?=e(t((int)$row['is_active']===1?'account.active':'account.inactive'))?> <a href="account.php?id=<?=(int)$row['id_user']?>"><?=ui_icon('user-round-cog','action')?><?=e(t('account.manage'))?> <span><?=e($row['prenom'].' '.$row['nom'])?></span></a></td><?php endif; ?></tr><?php endforeach;?><?php if(!$list['rows']):?><tr><td colspan="<?=ACCOUNT_MANAGEMENT_ENABLED?4:3?>"><?=ui_icon($search!==''?'search-x':'info')?><?=e(($search!=='' ? t('ui.no_results') : t('accounts.empty')))?></td></tr><?php endif;?></table></div><?php pagination_links($list,['q'=>$search]);?></main><?php include __DIR__.'/../includes/footer.php';?>
