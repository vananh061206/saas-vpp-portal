<?php
require_once __DIR__ . '/config.php';

$tenantId = (int)($_GET['tenant_id'] ?? $_POST['tenant_id'] ?? 0);
$stmt = $pdo->prepare("SELECT t.*, p.name AS plan_name, p.price_monthly, p.storage_limit_mb FROM tenants t JOIN plans p ON t.plan_id = p.id WHERE t.id = ?");
$stmt->execute([$tenantId]);
$tenant = $stmt->fetch();
if (!$tenant) die('Không tìm thấy khách hàng.');

$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly ASC")->fetchAll();
$done = false;
$selectedPlan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_pay'])) {
    $newPlanId = (int)$_POST['new_plan_id'];
    $st = $pdo->prepare("SELECT * FROM plans WHERE id = ?");
    $st->execute([$newPlanId]);
    $selectedPlan = $st->fetch();

    if ($selectedPlan && $selectedPlan['id'] != $tenant['plan_id']) {
        $amount = max(0, (int)$selectedPlan['price_monthly'] - (int)$tenant['price_monthly']);
        $ref = 'PAY-' . date('YmdHis') . '-' . rand(100, 999);

        $pdo->prepare("INSERT INTO billing_orders (tenant_id, from_plan_id, to_plan_id, amount, payment_status, payment_ref) VALUES (?, ?, ?, ?, 'PAID', ?)")
            ->execute([$tenant['id'], $tenant['plan_id'], $selectedPlan['id'], $amount, $ref]);
        $pdo->prepare("UPDATE tenants SET plan_id = ? WHERE id = ?")
            ->execute([$selectedPlan['id'], $tenant['id']]);
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Nâng cấp gói - <?= htmlspecialchars($tenant['company_name']) ?></title>
  <style>
    body { font-family: Arial, sans-serif; background: #f1f5f9; padding: 30px; }
    .box { max-width: 650px; margin: auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
    .plan { border: 1px solid #cbd5e1; padding: 12px; border-radius: 6px; margin-bottom: 10px; display: block; }
    button { background: #16a34a; color: #fff; border: none; padding: 10px 18px; border-radius: 5px; cursor: pointer; font-weight: bold; }
    .ok { background: #dcfce7; color: #166534; padding: 14px; border-radius: 6px; }
  </style>
</head>
<body>
<div class="box">
  <h2>Nâng cấp tài nguyên: <?= htmlspecialchars($tenant['company_name']) ?></h2>
  <p>Gói hiện tại: <b><?= htmlspecialchars($tenant['plan_name']) ?></b> (<?= number_format($tenant['price_monthly']) ?> đ/tháng)</p>

  <?php if ($done): ?>
    <div class="ok">
      <b>Thanh toán thành công!</b> Đã nâng lên gói <b><?= htmlspecialchars($selectedPlan['name']) ?></b>.<br><br>
      <b>Bước tiếp theo trên Azure Portal (dành riêng cho khách này):</b>
      <ol>
        <li>Vào App Service của khách → <b>Settings → Environment variables</b> → đổi <code>STORAGE_LIMIT_MB</code> thành <b><?= (int)$selectedPlan['storage_limit_mb'] ?></b>.</li>
        <li>Vào App Service Plan của khách → <b>Scale up</b> để tăng CPU/RAM.</li>
        <li>Vào MySQL Flexible Server của khách → <b>Compute + storage</b> để tăng vCore/RAM/Disk.</li>
      </ol>
      <a href="index.php">← Quay lại Dashboard SaaS</a>
    </div>
  <?php else: ?>
    <form method="post">
      <input type="hidden" name="tenant_id" value="<?= $tenant['id'] ?>">
      <?php foreach ($plans as $p): if ($p['id'] == $tenant['plan_id']) continue;
        $diff = max(0, (int)$p['price_monthly'] - (int)$tenant['price_monthly']); ?>
        <label class="plan">
          <input type="radio" name="new_plan_id" value="<?= $p['id'] ?>" required>
          <b>Gói <?= htmlspecialchars($p['name']) ?></b> — <?= htmlspecialchars($p['cpu_label']) ?>, <?= htmlspecialchars($p['ram_label']) ?>, <?= $p['storage_limit_mb'] ?> MB<br>
          <small>Cấu hình Azure: <?= htmlspecialchars($p['azure_tier_note']) ?> | Phí chênh lệch nâng cấp: <b><?= number_format($diff) ?> đ</b></small>
        </label>
      <?php endforeach; ?>
      <p style="font-size:13px; color:#475569;"><i>(Mô phỏng thanh toán cho đồ án: chọn gói bên trên rồi bấm nút xác nhận thanh toán; hoặc bạn có thể gắn ảnh QR tĩnh của nhóm tại đây.)</i></p>
      <button type="submit" name="confirm_pay" value="1">Xác nhận đã thanh toán & Nâng cấp</button>
      &nbsp;<a href="index.php">Hủy</a>
    </form>
  <?php endif; ?>
</div>
</body>
</html>