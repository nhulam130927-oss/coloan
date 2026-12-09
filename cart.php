<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Xử lý nhận sản phẩm thêm từ trang chủ
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += 1;
        } else {
            $_SESSION['cart'][$product_id] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => 1,
                'note' => ''
            ];
        }
    }
    header("Location: cart.php");
    exit();
}

// Xử lý tăng/giảm/xóa số lượng món trong giỏ
if (isset($_GET['action'])) {
    $id = $_GET['id'];
    if ($_GET['action'] == 'plus') {
        $_SESSION['cart'][$id]['quantity'] += 1;
    } elseif ($_GET['action'] == 'minus') {
        $_SESSION['cart'][$id]['quantity'] -= 1;
        if ($_SESSION['cart'][$id]['quantity'] <= 0) {
            unset($_SESSION['cart'][$id]);
        }
    } elseif ($_GET['action'] == 'remove') {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: cart.php");
    exit();
}

// Xử lý cập nhật ghi chú món ăn
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_note'])) {
    foreach ($_POST['note'] as $id => $val) {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['note'] = trim($val);
        }
    }
}

// Xử lý Đặt hàng (Checkout)
$message = "";
if (isset($_POST['checkout']) && !empty($_SESSION['cart'])) {
    $user_id = $_SESSION['user_id'];
    $total_price = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_price += $item['price'] * $item['quantity'];
    }

    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, 'Chờ xác nhận')");
        $stmt->execute([$user_id, $total_price]);
        $order_id = $conn->lastInsertId();

        $stmt_detail = $conn->prepare("INSERT INTO order_details (order_id, product_id, quantity, price, note) VALUES (?, ?, ?, ?, ?)");
        foreach ($_SESSION['cart'] as $pid => $item) {
            $note = $item['note'] ?? '';
            $stmt_detail->execute([$order_id, $pid, $item['quantity'], $item['price'], $note]);
        }

        $conn->commit();
        $_SESSION['cart'] = [];
        $success_order = true;
    } catch (Exception $e) {
        $conn->rollBack();
        $message = "Lỗi đặt hàng: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng - ShopeeFood Style</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f8f9fa; color: #333; }
        .navbar { background: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 20px; font-weight: 800; color: #ea580c; text-decoration: none; }
        .container { max-width: 900px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        h2 { margin-bottom: 20px; color: #1e293b; }
        .cart-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .cart-table th, .cart-table td { padding: 14px; text-align: left; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .cart-table th { background: #f8fafc; color: #475569; }
        .qty-box { display: flex; align-items: center; gap: 8px; }
        .qty-btn { width: 28px; height: 28px; background: #f1f5f9; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; color: #333; display: flex; align-items: center; justify-content: center; text-decoration: none; }
        .qty-btn:hover { background: #ea580c; color: #fff; }
        .note-input { width: 100%; padding: 6px 10px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; margin-top: 4px; }
        .total-section { text-align: right; margin-top: 20px; border-top: 2px solid #f1f5f9; padding-top: 20px; }
        .total-price { font-size: 22px; font-weight: 800; color: #ea580c; }
        .btn-group { display: flex; justify-content: space-between; align-items: center; margin-top: 25px; }
        .btn-back { color: #64748b; text-decoration: none; font-weight: 600; font-size: 14px; }
        .btn-checkout { background: #ea580c; color: #fff; border: none; padding: 12px 30px; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; text-decoration: none; }
        .btn-checkout:hover { background: #c2410c; }
        .success-box { text-align: center; padding: 40px 0; }
        .success-box i { font-size: 60px; color: #22c55e; margin-bottom: 15px; }
    </style>
</head>
<body>

    <nav class="navbar">
        <a href="welcome.php" class="logo"><i class="fa-solid fa-utensils"></i> FastFood Express</a>
        <a href="welcome.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Tiếp tục chọn món</a>
    </nav>

    <div class="container">
        <?php if (isset($success_order)): ?>
            <div class="success-box">
                <i class="fa-solid fa-circle-check"></i>
                <h2>Đặt món thành công!</h2>
                <p style="color: #64748b; margin: 10px 0 20px;">Quán đang chuẩn bị món và sẽ giao đến bạn trong thời gian sớm nhất.</p>
                <a href="welcome.php" class="btn-checkout">Về trang chủ</a>
            </div>
        <?php elseif (empty($_SESSION['cart'])): ?>
            <div style="text-align: center; padding: 40px 0; color: #94a3b8;">
                <i class="fa-solid fa-cart-shopping" style="font-size: 48px; margin-bottom: 15px;"></i>
                <p>Giỏ hàng của bạn đang trống.</p>
                <a href="welcome.php" class="btn-checkout" style="display: inline-block; margin-top: 15px;">Xem thực đơn ngay</a>
            </div>
        <?php else: ?>
            <h2>Giỏ hàng của bạn</h2>
            <form method="POST" action="cart.php">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Tên món</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                            <th>Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grand_total = 0;
                        foreach ($_SESSION['cart'] as $id => $item): 
                            $subtotal = $item['price'] * $item['quantity'];
                            $grand_total += $subtotal;
                        ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($item['name']) ?></strong>
                                    <input type="text" name="note[<?= $id ?>]" class="note-input" placeholder="Ghi chú cho quán (VD: Ít cay, nhiều đá...)" value="<?= htmlspecialchars($item['note'] ?? '') ?>">
                                </td>
                                <td><?= number_format($item['price'], 0, ',', '.') ?>đ</td>
                                <td>
                                    <div class="qty-box">
                                        <a href="cart.php?action=minus&id=<?= $id ?>" class="qty-btn">-</a>
                                        <span><?= $item['quantity'] ?></span>
                                        <a href="cart.php?action=plus&id=<?= $id ?>" class="qty-btn">+</a>
                                    </div>
                                </td>
                                <td style="font-weight: 700; color: #ea580c;"><?= number_format($subtotal, 0, ',', '.') ?>đ</td>
                                <td>
                                    <a href="cart.php?action=remove&id=<?= $id ?>" style="color: #ef4444; text-decoration: none;"><i class="fa-solid fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="text-align: right;">
                    <button type="submit" name="update_note" style="background: #f1f5f9; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; color: #475569;">Cập nhật ghi chú</button>
                </div>
            </form>

            <div class="total-section">
                <p style="color: #64748b; margin-bottom: 5px;">Tổng cộng thanh toán:</p>
                <div class="total-price"><?= number_format($grand_total, 0, ',', '.') ?> VNĐ</div>
            </div>

            <div class="btn-group">
                <a href="welcome.php" class="btn-back"><i class="fa-solid fa-chevron-left"></i> Chọn thêm món khác</a>
                <form method="POST" action="cart.php">
                    <button type="submit" name="checkout" class="btn-checkout">Đặt đơn ngay</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>