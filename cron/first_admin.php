<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/core/bootstrap.php';
$db = VnServer\Core\Database::getInstance();
$password = rtrim((string)fgets(STDIN), "\r\n");
if (strlen($password) < 14 || strlen($password) > 72) {
    fwrite(STDERR, "Supply a 14–72 byte initial password via stdin.\n");
    exit(1);
}
$db->beginTransaction();
$existing = $db->fetchAll('SELECT * FROM vn_admin_users FOR UPDATE');
if (!$existing) {
    $db->insert('vn_admin_users', ['username'=>'admin', 'password_hash'=>password_hash($password, PASSWORD_DEFAULT)]);
} elseif (count($existing) === 1 && $existing[0]['must_change_password'] && $existing[0]['username'] === 'admin') {
    $db->query('UPDATE vn_admin_users SET password_hash=?, session_version=session_version+1, must_change_password=0 WHERE id=?',
        [password_hash($password, PASSWORD_DEFAULT), $existing[0]['id']]);
} else {
    $db->rollBack();
    fwrite(STDERR, "An administrator already exists.\n");
    exit(1);
}
$db->commit();
