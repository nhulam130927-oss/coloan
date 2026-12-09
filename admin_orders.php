<?php
session_start();
include 'db.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Xử lý cập nhật trạng thái đơn hàng khi admin bấm đổi
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $order_id]);
    header("Location: admin_orders.php");
    exit();
}

// Lấy danh sách tất cả đơn hàng từ CSDL kèm tên tài khoản khách hàng
$stmt = $conn->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn hàng - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f1f5f9; display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 260px; background: #0f172a; color: #fff; padding: 25px 20px; display: flex; flex-direction: column; justify-content: space-between; }
        .sidebar h2 { font-size: 20px; color: #f97316; margin-bottom: 30px; display: flex; align-items: center; gap: 10px; }
        .menu-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .menu-item { padding: 12px 15px; border-radius: 8px; color: #94a3b8; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 12px; transition: 0.2s; }
        .menu-item:hover, .menu-item.active { background: #ea580c; color: #fff; }

        /* Main Content */
        .main-content { flex-grow: 1; padding: 30px; overflow-y: auto; }
        .top-header { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .top-header h1 { font-size: 20px; color: #1e293b; }
        .logout-btn { color: #ef4444; text-decoration: none; font-weight: 600; font-size: 14px; }

        /* Order Table */
        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table th, .table td { padding: 14px; text-align: left; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .table th { background: #f8fafc; color: #475569; font-weight: 600; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-block; }
        .status-cho { background: #fef3c7; color: #d97706; }
        .status-giao { background: #dbeafe; color: #2563eb; }
        .status-hoan { background: #dcfce7; color: #16a34a; }
        
        .status-form { display: flex; gap: 8px; align-items: center; }
        .status-select { padding: 6px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; outline: none; }
        .update-btn { background: #ea580c; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 12px; }
        .update-btn:hover { background: #c2410c; }
    </style>
</head>
<body>

    <!-- Sidebar Quản trị -->
    <div class="sidebar">
        <div>
            <h2><i class="fa-solid fa-gauge-high"></i> Admin Panel</h2>
            <ul class="menu-list">
                <li><a href="add_product.php" class="menu-item"><i class="fa-solid fa-burger"></i> Quản lý sản phẩm</a></li>
                <li><a href="admin_orders.php" class="menu-item active"><i class="fa-solid fa-receipt"></i> Quản lý đơn hàng</a></li>
            </ul>
        </div>
        <div>
            <a href="logout.php" class="menu-item" style="color: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
        </div>
    </div>

    <!-- Nội dung chính -->
    <div class="main-content">
        <div class="top-header">
            <h1>Quản lý danh sách đơn hàng từ khách hàng</h1>
            <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
        </div>

        <div class="card">
            <h3 style="color: #1e293b; margin-bottom: 10px;">Tất cả đơn đặt món</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Tổng tiền</th>
                        <th>Chi tiết món ăn</th>
                        <th>Trạng thái hiện tại</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($orders) > 0): ?>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><strong>#<?= $o['id'] ?></strong><br><small style="color: #94a3b8;"><?= $o['created_at'] ?></small></td>
                                <td><?= htmlspecialchars($o['username']) ?></td>
                                <td style="font-weight: 700; color: #ea580c;"><?= number_format($o['total_price'], 0, ',', '.') ?>đ</td>
                                <td>
                                    <?php
                                    $stmt_d = $conn->prepare("SELECT od.*, p.name FROM order_details od JOIN products p ON od.product_id = p.id WHERE od.order_id = ?");
                                    $stmt_d->execute([$o['id']]);
                                    $details = $stmt_d->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($details as $d):
                                    ?>
                                        <div style="font-size: 13px; margin-bottom: 3px;">
                                            • <strong><?= htmlspecialchars($d['name']) ?></strong> (x<?= $d['quantity'] ?>) 
                                            <?= !empty($d['note']) ? '<span style="color: #64748b;">(Ghi chú: '.$d['note'].')</span>' : '' ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php 
                                        $st = $o['status'];
                                        $badge_class = 'status-cho';
                                        if ($st == 'Đang giao hàng') $badge_class = 'status-giao';
                                        if ($st == 'Đã hoàn thành') $badge_class = 'status-hoan';
                                    ?>
                                    <span class="status-badge <?= $badge_class ?>"><?= $st ?></span>
                                </td>
                                <td>
                                    <form method="POST" action="admin_orders.php" class="status-form">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <select name="status" class="status-select">
                                            <option value="Chờ xác nhận" <?= $st == 'Chờ xác nhận' ? 'selected' : '' ?>>Chờ xác nhận</option>
                                            <option value="Đang giao hàng" <?= $st == 'Đang giao hàng' ? 'selected' : '' ?>>Đang giao hàng</option>
                                            <option value="Đã hoàn thành" <?= $st == 'Đã hoàn thành' ? 'selected' : '' ?>>Đã hoàn thành</option>
                                        </select>
                                        <button type="submit" name="update_status" class="update-btn">Cập nhật</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #94a3b8; padding: 30px;">Chưa có đơn hàng nào được đặt.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>