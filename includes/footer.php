<footer<?= empty($publicFooter) ? ' class="dashboard-footer"' : '' ?>>
  <p><strong>STUDYCLUB</strong> — <?= e(t('footer.created')) ?>
     <bdi lang="en" dir="ltr"><?= e(app_product_config()['creator']) ?></bdi>
     — <?= e(t('footer.creator_role')) ?></p>
</footer>
<?php ui_script_tag(); ?>
</body>
</html>
