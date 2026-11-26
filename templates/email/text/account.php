<?php
$siteName = isset($siteName) && trim((string)$siteName) !== '' ? (string)$siteName : 'SJHWiki';
echo h($siteName) . "\n";
?>

<?= $subject . "\n\n" ?>
<?= $message . "\n\n" ?>
<?= $action ?>: <?= $link . "\n\n" ?>
This link is valid for <?= $expiry ?> and can be used once.

If you did not request this, you can ignore this email.
