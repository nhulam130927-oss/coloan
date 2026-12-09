<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử đơn hàng</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f8f9fa; color: #333; }
        .navbar { background: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 20px; font-weight: 800; color: #ea580c; text-decoration: none; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .order-card { background: #fff; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; }
        .order-header { display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 12px; font-size: 14px; }
        .status { background: #ffedd5; color: #ea580c; padding: 4px 10px; border-radius: 20px; font-weight: bold; font-size: 12px; }
        .order-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 15px; border-top: 1px solid #f1f5f9; padding-top: 12px; }
    </style>
</head>
<body>

    <nav class="navbar">
        <a href="welcome.php" class="logo"><i class="fa-solid fa-utensils"></i> FastFood Express</a>
        <a href="welcome.php" style="color: #64748b; text-decoration: none; font-weight: 600; font-size: 14px;"><i class="fa-solid fa-arrow-left"></i> Quay lại trang chủ</a>
    </nav>

    <div class="container">
        <h2>Lịch sử đơn hàng của bạn</h2>
        <br>
        <?php if (count($orders) > 0): ?>
            <?php foreach ($orders as $o): ?>
                <div class="order-card">
                    <div class="order-header">
                        <span><strong>Mã đơn:</strong> #<?= $o['id'] ?> | <?= $o['created_at'] ?></span>
                        <span class="status"><?= $o['status'] ?></span>
                    </div>
                    <div>
                        <?php
                        $stmt_d = $conn->prepare("SELECT od.*, p.name FROM order_details od JOIN products p ON od.product_id = p.id WHERE od.order_id = ?");
                        $stmt_d->execute([$o['id']]);
                        $details = $stmt_d->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($details as $d):
                        ?>
                            <div style="display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 6px;">
                                <span><?= htmlspecialchars($d['name']) ?> (x<?= $d['quantity'] ?>) <?= !empty($d['note']) ? '<i style="color: #888;">['.$d['note'].']</i>' : '' ?></span>
                                <span><?= number_format($d['price'] * $d['quantity'], 0, ',', '.') ?>đ</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="order-footer">
                        <span style="font-size: 14px; color: #64748b;">Tổng tiền thanh toán:</span>
                        <strong style="color: #ea580c; font-size: 18px;"><?= number_format($o['total_price'], 0, ',', '.') ?> VNĐ</strong>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #94a3b8; text-align: center; padding: 40px 0;">Bạn chưa có đơn hàng nào.</p>
        <?php endif; ?>
    </div>

</body>
</html>