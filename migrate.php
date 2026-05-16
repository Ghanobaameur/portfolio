<?php
/**
 * migrate.php — Run once to add new columns
 * ⚠️ DELETE this file after running it!
 */
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$db = getDB();
$results = [];

$columns = [
    'category'       => "ALTER TABLE `projects` ADD COLUMN `category`       VARCHAR(100) NOT NULL DEFAULT '' AFTER `technologies`",
    'client_name'    => "ALTER TABLE `projects` ADD COLUMN `client_name`    VARCHAR(150) NOT NULL DEFAULT '' AFTER `category`",
    'client_email'   => "ALTER TABLE `projects` ADD COLUMN `client_email`   VARCHAR(150) NOT NULL DEFAULT '' AFTER `client_name`",
    'client_phone'   => "ALTER TABLE `projects` ADD COLUMN `client_phone`   VARCHAR(50)  NOT NULL DEFAULT '' AFTER `client_email`",
    'contract_date'  => "ALTER TABLE `projects` ADD COLUMN `contract_date`  DATE DEFAULT NULL AFTER `client_phone`",
    'status'         => "ALTER TABLE `projects` ADD COLUMN `status`         VARCHAR(20)  NOT NULL DEFAULT 'completed' AFTER `contract_date`",
    'is_visible'     => "ALTER TABLE `projects` ADD COLUMN `is_visible`     TINYINT(1)  NOT NULL DEFAULT 1 AFTER `status`",
    'internal_notes' => "ALTER TABLE `projects` ADD COLUMN `internal_notes` TEXT DEFAULT NULL AFTER `is_visible`",
    'views'          => "ALTER TABLE `projects` ADD COLUMN `views`          INT UNSIGNED NOT NULL DEFAULT 0 AFTER `internal_notes`",
];

// Get existing columns
$existing = [];
foreach ($db->query("SHOW COLUMNS FROM `projects`")->fetchAll() as $col) {
    $existing[] = $col['Field'];
}

foreach ($columns as $colName => $sql) {
    if (in_array($colName, $existing)) {
        $results[] = ['col' => $colName, 'status' => 'skipped', 'msg' => 'Already exists'];
        continue;
    }
    try {
        $db->exec($sql);
        $results[] = ['col' => $colName, 'status' => 'ok', 'msg' => 'Added ✓'];
    } catch (PDOException $e) {
        $results[] = ['col' => $colName, 'status' => 'error', 'msg' => $e->getMessage()];
    }
}

$allOk = !array_filter($results, fn($r) => $r['status'] === 'error');
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Migration</title>
  <style>
    body { font-family: monospace; background: #0d1117; color: #c9d1d9; padding: 40px; margin: 0; }
    h1   { color: #5b8dee; margin-bottom: 8px; font-family: Georgia, serif; }
    p    { color: #8b949e; margin-bottom: 28px; font-size: .88rem; }
    table { border-collapse: collapse; width: 100%; max-width: 680px; }
    th, td { padding: 10px 14px; text-align: left; border-bottom: 1px solid #21262d; font-size: .88rem; }
    th   { color: #8b949e; font-size: .75rem; text-transform: uppercase; background: #161b22; }
    .ok      { color: #3fb950; }
    .skipped { color: #8b949e; }
    .error   { color: #f85149; }
    .box { margin-top: 28px; max-width: 680px; padding: 16px 20px; border-radius: 8px; font-size: .88rem; }
    .box-ok    { background: rgba(63,185,80,.1);  border: 1px solid #3fb950; color: #3fb950; }
    .box-error { background: rgba(248,81,73,.1);  border: 1px solid #f85149; color: #f85149; }
    .box-warn  { background: rgba(210,153,34,.1); border: 1px solid #d29922; color: #d29922; margin-top: 16px; }
  </style>
</head>
<body>
<h1>Database Migration</h1>
<p>Adding new columns to <code>projects</code> table…</p>

<table>
  <thead>
    <tr><th>Column</th><th>Result</th><th>Message</th></tr>
  </thead>
  <tbody>
    <?php foreach ($results as $r): ?>
    <tr>
      <td><strong><?= htmlspecialchars($r['col']) ?></strong></td>
      <td class="<?= $r['status'] ?>"><?= htmlspecialchars($r['status']) ?></td>
      <td><?= htmlspecialchars($r['msg']) ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php if ($allOk): ?>
<div class="box box-ok">
  ✅ Migration completed successfully! All columns are ready.
</div>
<?php else: ?>
<div class="box box-error">
  ❌ Some columns failed to add. Check the errors above.
</div>
<?php endif; ?>

<div class="box box-warn">
  ⚠️ <strong>Important:</strong> Delete <code>migrate.php</code> from your server after this step!
</div>
</body>
</html>
