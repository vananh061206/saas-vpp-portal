<?php
require_once __DIR__ . '/config.php';
$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly ASC")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO tenants (slug, company_name, app_url, api_token, db_server_name, plan_id) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([
            trim($_POST['slug']),
            trim($_POST['company_name']),
            rtrim(trim($_POST['app_url']), '/'),
            trim($_POST['api_token']),
            trim($_POST['db_server_name']),
            (int)$_POST['plan_id']
        ]);
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8"><title>Khai báo khách hàng</title>
  <style>body{font-family:Arial;background:#f1f5f9;padding:30px}.box{max-width:500px;margin:auto;background:#fff;padding:20px;border-radius:8px}input,select,button{width:100%;padding:8px;margin:6px 0 12px;box-sizing:border-box}button{background:#2563eb;color:#fff;border:none;font-weight:bold}</style>
</head>
<body>
<div class="box">
  <h3>Khai báo khách hàng SaaS mới</h3>
  <form method="post">
    <label>Mã khách (slug)</label><input name="slug" placeholder="khach1" required>
    <label>Tên doanh nghiệp</label><input name="company_name" placeholder="Công ty VPP Ánh Dương" required>
    <label>URL Web App Azure</label><input name="app_url" placeholder="https://vpp-khach1.azurewebsites.net" required>
    <label>API Token (trùng METRICS_TOKEN)</label><input name="api_token" value="bi-mat-saas-2026" required>
    <label>Tên MySQL Server trên Azure</label><input name="db_server_name" placeholder="db-vpp-khach1.mysql.database.azure.com" required>
    <label>Gói cước</label>
    <select name="plan_id"><?php foreach($plans as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?> (<?= $p['storage_limit_mb'] ?> MB)</option><?php endforeach; ?></select>
    <button type="submit">Lưu khách hàng</button>
  </form>
  <a href="index.php">← Quay lại</a>
</div>
</body>
</html>