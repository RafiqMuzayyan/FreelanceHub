<?php
$logoutBtnClass = $logoutBtnClass ?? 'btn btn-ghost btn-sm btn-block';
$logoutBtnLabel = $logoutBtnLabel ?? 'Keluar';
?>
<form method="POST" action="<?= e(app_url('auth/logout.php')) ?>">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <button type="submit" class="<?= e($logoutBtnClass) ?>"><?= e($logoutBtnLabel) ?></button>
</form>
<?php unset($logoutBtnClass, $logoutBtnLabel); ?>