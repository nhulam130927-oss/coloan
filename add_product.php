<?php
session_start();
include 'db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$status = "";

// 1. Xử lý THÊM sản phẩm mới
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $category_id = $_POST['category_id'];
    $image = trim($_POST['image']);

    if (!empty($name) && !empty($price)) {
        try {
            $stmt = $conn->prepare("INSERT INTO products (name, price, category_id, image) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $price, $category_id, $image]);
            $message = "Thêm món ăn thành công!";
            $status = "success";
        } catch (PDOException $e) {
            $message = "Lỗi khi thêm: " . $e->getMessage();
            $status = "error";
        }
    } else {
        $message = "Vui lòng nhập tên và giá món ăn!";
        $status = "error";
    }
}

// 2. Xử lý XÓA sản phẩm
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    try {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$delete_id]);
        header("Location: add_product.php");
        exit();
    } catch (PDOException $e) {
        $message = "Không thể xóa sản phẩm này!";
        $status = "error";
    }
}

$categories = $conn->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$products = $conn->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sản phẩm - Admin Dashboard</title>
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

        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 25px; }
        h3 { color: #1e293b; margin-bottom: 15px; font-size: 18px; }

        .msg { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .msg.success { background: #dcfce7; color: #16a34a; }
        .msg.error { background: #fee2e2; color: #dc2626; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group.full { grid-column: span 2; }
        label { display: block; font-weight: 600; margin-bottom: 6px; color: #334155; font-size: 13px; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; background: #fff; }
        input:focus, select:focus { border-color: #ea580c; }
        
        .btn-submit { background: #ea580c; color: #fff; border: none; padding: 12px 25px; border-radius: 8px; font-weight: bold; font-size: 14px; cursor: pointer; transition: background 0.2s; }
        .btn-submit:hover { background: #c2410c; }

        /* Table */
        .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table th, .table td { padding: 14px; text-align: left; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .table th { background: #f8fafc; color: #475569; font-weight: 600; }
        .action-links a { text-decoration: none; font-weight: 600; margin-right: 12px; font-size: 13px; }
        .edit-btn { color: #2563eb; }
        .edit-btn:hover { text-decoration: underline; }
        .del-btn { color: #ef4444; }
        .del-btn:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <!-- Sidebar Quản trị đồng bộ -->
    <div class="sidebar">
        <div>
            <h2><i class="fa-solid fa-gauge-high"></i> Admin Panel</h2>
            <ul class="menu-list">
                <li><a href="add_product.php" class="menu-item active"><i class="fa-solid fa-burger"></i> Quản lý sản phẩm</a></li>
                <li><a href="admin_orders.php" class="menu-item"><i class="fa-solid fa-receipt"></i> Quản lý đơn hàng</a></li>
            </ul>
        </div>
        <div>
            <a href="logout.php" class="menu-item" style="color: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
        </div>
    </div>

    <!-- Nội dung chính -->
    <div class="main-content">
        <div class="top-header">
            <h1>Quản lý sản phẩm hệ thống</h1>
            <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="msg <?= $status ?>"><?= $message ?></div>
        <?php endif; ?>

        <!-- Form Thêm món ăn -->
        <div class="card">
            <h3>Thêm món ăn mới</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tên món ăn *</label>
                        <input type="text" name="name" placeholder="Ví dụ: Cơm gà sốt cay" required>
                    </div>

                    <div class="form-group">
                        <label>Giá (VNĐ) *</label>
                        <input type="number" name="price" placeholder="Ví dụ: 45000" required>
                    </div>

                    <div class="form-group">
                        <label>Đường dẫn hình ảnh</label>
                        <input type="text" name="image" placeholder="Ví dụ: https://via.placeholder.com/300 hoặc images/com-ga.jpg">
                    </div>

                    <div class="form-group">
                        <label>Danh mục</label>
                        <select name="category_id">
                            <option value="">-- Chọn danh mục --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn-submit"><i class="fa-solid fa-plus"></i> Thêm món ăn</button>
            </form>
        </div>

        <!-- Bảng danh sách sản phẩm -->
        <div class="card">
            <h3>Danh sách món ăn hiện có</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên món</th>
                        <th>Giá</th>
                        <th>Danh mục</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td><strong>#<?= $p['id'] ?></strong></td>
                                <td><?= htmlspecialchars($p['name']) ?></td>
                                <td style="font-weight: 700; color: #ea580c;"><?= number_format($p['price'], 0, ',', '.') ?> VNĐ</td>
                                <td><?= htmlspecialchars($p['category_name'] ?? 'Chưa phân loại') ?></td>
                                <td class="action-links">
                                    <a href="edit_product.php?id=<?= $p['id'] ?>" class="edit-btn"><i class="fa-solid fa-pen-to-square"></i> Sửa</a>
                                    <a href="add_product.php?delete_id=<?= $p['id'] ?>" class="del-btn" onclick="return confirm('Bạn có chắc chắn muốn xóa món này không?')"><i class="fa-solid fa-trash"></i> Xóa</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #94a3b8; padding: 30px;">Chưa có sản phẩm nào.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>