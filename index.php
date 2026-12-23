<?php
require_once __DIR__ . '/config.php';

$notice = '';
if (isset($_POST['run_migrate'])) {
    $tenantId = (int)$_POST['tenant_id'];
    $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ?");
    $stmt->execute([$tenantId]);
    $t = $stmt->fetch();
    if ($t) {
        $url = rtrim($t['app_url'], '/') . '/migrate.php?token=' . urlencode($t['api_token']);
        $res = callTenantEndpoint($url);
        $text = $res ? json_encode($res, JSON_UNESCAPED_UNICODE) : 'Không gọi được migrate.php';
        $pdo->prepare("INSERT INTO update_logs (tenant_id, action, result_text) VALUES (?, 'DB_MIGRATE', ?)")
            ->execute([$tenantId, $text]);
        $notice = "Kết quả nâng cấp DB cho {$t['company_name']}: {$text}";
    }
}

$tenants = $pdo->query("
    SELECT t.*, p.name AS plan_name, p.cpu_label, p.ram_label, p.storage_limit_mb, p.azure_tier_note, p.price_monthly
    FROM tenants t
    JOIN plans p ON t.plan_id = p.id
    ORDER BY t.id
")->fetchAll();

$orders = $pdo->query("
    SELECT b.*, t.company_name, pf.name AS from_name, pt.name AS to_name
    FROM billing_orders b
    JOIN tenants t ON b.tenant_id = t.id
    JOIN plans pf ON b.from_plan_id = pf.id
    JOIN plans pt ON b.to_plan_id = pt.id
    ORDER BY b.id DESC LIMIT 10
")->fetchAll();

$logs = $pdo->query("
    SELECT l.*, t.company_name FROM update_logs l
    JOIN tenants t ON l.tenant_id = t.id
    ORDER BY l.id DESC LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>SaaS Control Portal - Quản lý văn phòng phẩm</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 0; background: #f1f5f9; color: #0f172a; }
    header { background: #0f172a; color: #fff; padding: 18px 32px; display: flex; justify-content: space-between; align-items: center; }
    header a { color: #38bdf8; text-decoration: none; font-weight: bold; }
    .container { max-width: 1200px; margin: 24px auto; padding: 0 16px; }
    .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.08); margin-bottom: 20px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 18px; }
    .bar-bg { background: #e2e8f0; height: 10px; border-radius: 99px; overflow: hidden; margin: 6px 0 12px; }
    .bar-fill { background: #0284c7; height: 100%; }
    .btn { display: inline-block; padding: 8px 12px; border-radius: 5px; font-size: 13px; text-decoration: none; border: none; cursor: pointer; font-weight: bold; }
    .btn-blue { background: #2563eb; color: #fff; }
    .btn-green { background: #16a34a; color: #fff; }
    .btn-dark { background: #334155; color: #fff; }
    .notice { background: #fef9c3; color: #854d0e; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; word-break: break-word; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border-bottom: 1px solid #e2e8f0; padding: 8px; text-align: left; font-size: 13px; }
  </style>
</head>
<body>
<header>
  <div>
    <h2 style="margin:0">Hệ thống Quản trị SaaS — Văn phòng phẩm</h2>
    <small>Kiến trúc Silo trên Microsoft Azure (Mỗi khách hàng 1 App Service & 1 MySQL độc lập)</small>
  </div>
  <a href="add_tenant.php">+ Khai báo khách hàng mới</a>
</header>

<div class="container">
  <?php if ($notice): ?><div class="notice"><?= htmlspecialchars($notice) ?></div><?php endif; ?>

  <div class="grid">
    <?php foreach ($tenants as $t):
      $metricsUrl = rtrim($t['app_url'], '/') . '/metrics.php?token=' . urlencode($t['api_token']);
      $m = callTenantEndpoint($metricsUrl);
      $usedMb = $m['total_used_mb'] ?? 0;
      $limitMb = (float)$t['storage_limit_mb'];
      $pct = $limitMb > 0 ? min(100, round($usedMb / $limitMb * 100, 1)) : 0;
    ?>
      <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:start;">
          <div>
            <h3 style="margin:0 0 4px"><?= htmlspecialchars($t['company_name']) ?></h3>
            <small>DB Server: <b><?= htmlspecialchars($t['db_server_name']) ?></b></small>
          </div>
          <span style="background:#dbeafe; color:#1e40af; padding:4px 10px; border-radius:99px; font-size:12px; font-weight:bold;">
            Gói <?= htmlspecialchars($t['plan_name']) ?>
          </span>
        </div>

        <p style="font-size:13px; margin:12px 0 6px;">
          <b>Cấu hình cấp phát:</b> <?= htmlspecialchars($t['cpu_label']) ?> | <?= htmlspecialchars($t['ram_label']) ?> | Hạn mức: <?= $limitMb ?> MB<br>
          <small style="color:#64748b"><?= htmlspecialchars($t['azure_tier_note']) ?></small>
        </p>

        <?php if ($m): ?>
          <p style="font-size:13px; margin:8px 0;">
            <b>Phiên bản:</b> <?= htmlspecialchars($m['app_version']) ?> (Schema v<?= (int)$m['schema_version'] ?>) |
            <b>Số SP:</b> <?= (int)$m['product_count'] ?><br>
            <b>Dung lượng thực dùng:</b> <?= $usedMb ?> / <?= $limitMb ?> MB (DB: <?= $m['db_size_mb'] ?> MB, Ảnh: <?= $m['files_size_mb'] ?> MB)
          </p>
          <div class="bar-bg"><div class="bar-fill" style="width:<?= $pct ?>%"></div></div>
        <?php else: ?>
          <p style="color:#b91c1c; font-size:13px;">Chưa lấy được số liệu từ <?= htmlspecialchars($t['app_url']) ?>/metrics.php</p>
        <?php endif; ?>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <a class="btn btn-blue" target="_blank" href="<?= htmlspecialchars($t['app_url']) ?>">Mở Web Khách</a>
          <a class="btn btn-green" href="upgrade.php?tenant_id=<?= $t['id'] ?>">Nâng cấp gói (Trả tiền)</a>
          <form method="post" style="margin:0">
            <input type="hidden" name="tenant_id" value="<?= $t['id'] ?>">
            <button class="btn btn-dark" name="run_migrate" value="1">Chạy Migration DB</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h3 style="margin-top:0">Lịch sử thanh toán & nâng cấp gói</h3>
    <table>
      <tr><th>Thời gian</th><th>Khách hàng</th><th>Thay đổi gói</th><th>Số tiền</th><th>Mã GD</th><th>Trạng thái</th></tr>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= htmlspecialchars($o['created_at']) ?></td>
          <td><?= htmlspecialchars($o['company_name']) ?></td>
          <td><?= htmlspecialchars($o['from_name']) ?> → <b><?= htmlspecialchars($o['to_name']) ?></b></td>
          <td><?= number_format($o['amount']) ?> đ</td>
          <td><?= htmlspecialchars($o['payment_ref']) ?></td>
          <td><?= htmlspecialchars($o['payment_status']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="card">
    <h3 style="margin-top:0">Nhật ký cập nhật / Migration DB</h3>
    <table>
      <tr><th>Thời gian</th><th>Khách hàng</th><th>Hành động</th><th>Chi tiết</th></tr>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= htmlspecialchars($l['created_at']) ?></td>
          <td><?= htmlspecialchars($l['company_name']) ?></td>
          <td><?= htmlspecialchars($l['action']) ?></td>
          <td><code><?= htmlspecialchars($l['result_text']) ?></code></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
</body>
</html>