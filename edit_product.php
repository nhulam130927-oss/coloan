<?php
session_start();
include 'db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: add_product.php");
    exit();
}

// Lấy thông tin món ăn cần sửa
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Không tìm thấy món ăn!");
}

$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $category_id = $_POST['category_id'];
    $image = trim($_POST['image']);

    if (!empty($name) && !empty($price)) {
        $update = $conn->prepare("UPDATE products SET name = ?, price = ?, category_id = ?, image = ? WHERE id = ?");
        $update->execute([$name, $price, $category_id, $image, $id]);
        header("Location: add_product.php");
        exit();
    } else {
        $message = "Vui lòng nhập tên và giá món ăn!";
    }
}

$categories = $conn->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa món ăn</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #fcf8f2; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); width: 100%; max-width: 500px; }
        h2 { color: #111; margin-top: 0; margin-bottom: 20px; text-align: center; }
        .form-group { margin-bottom: 18px; }
        label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; font-size: 14px; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 12px 14px; border: 1px solid #e0e0e0; border-radius: 8px; font-size: 14px; outline: none; }
        input:focus, select:focus { border-color: #ea580c; }
        button { width: 100%; padding: 14px; background-color: #ea580c; color: #fff; border: none; border-radius: 8px; font-weight: bold; font-size: 16px; cursor: pointer; transition: background-color 0.2s; margin-top: 10px; }
        button:hover { background-color: #c2410c; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none; font-size: 14px; }
        .back-link:hover { color: #ea580c; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Sửa thông tin món ăn</h2>
        <?php if (!empty($message)): ?>
            <p style="color: red; text-align: center;"><?= $message ?></p>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <label>Tên món ăn *</label>
                <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Giá (VNĐ) *</label>
                <input type="number" name="price" value="<?= $product['price'] ?>" required>
            </div>

            <div class="form-group">
                <label>Đường dẫn hình ảnh</label>
                <input type="text" name="image" value="<?= htmlspecialchars($product['image']) ?>">
            </div>

            <div class="form-group">
                <label>Danh mục</label>
                <select name="category_id">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($cat['id'] == $product['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit">Cập nhật món ăn</button>
        </form>
        <a href="add_product.php" class="back-link">Quay lại trang quản trị</a>
    </div>
</body>
</html>