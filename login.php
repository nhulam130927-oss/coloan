<?php
session_start();
include 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ tên đăng nhập và mật khẩu!';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: admin_orders.php");
            } else {
                header("Location: welcome.php");
            }
            exit();
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - FastFood Express</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { 
            background-color: #f8f9fa; 
            display: flex; justify-content: center; align-items: center; 
            min-height: 100vh;
        }

        /* Khung chia đôi 2 cột hoàn hảo */
        .auth-container {
            display: flex;
            width: 950px;
            max-width: 95%;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        /* Cột bên trái: Banner minh họa đồ ăn */
        .auth-left {
            flex: 1;
            background: linear-gradient(135deg, #ea580c, #c2410c);
            padding: 50px 40px;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .left-header .logo { font-size: 24px; font-weight: 800; display: flex; align-items: center; gap: 10px; margin-bottom: 15px; }
        .left-header p { font-size: 15px; opacity: 0.9; line-height: 1.5; }
        
        .left-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            margin: 20px 0;
        }
        .left-footer { font-size: 12px; opacity: 0.8; }

        /* Cột bên phải: Form nhập liệu */
        .auth-right {
            flex: 1;
            padding: 50px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title { font-size: 28px; font-weight: 800; color: #1e293b; margin-bottom: 6px; }
        .form-subtitle { font-size: 14px; color: #64748b; margin-bottom: 30px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
        .input-box { position: relative; }
        .input-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 15px; }
        .form-group input {
            width: 100%; padding: 12px 15px 12px 45px;
            border: 1.5px solid #cbd5e1; border-radius: 12px;
            font-size: 14px; outline: none; background: #f8fafc; transition: all 0.2s;
        }
        .form-group input:focus { border-color: #ea580c; background: #fff; box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.1); }

        .auth-btn {
            width: 100%; background: #ea580c; color: #fff; border: none;
            padding: 13px; border-radius: 12px; font-size: 16px; font-weight: 700;
            cursor: pointer; transition: background 0.2s; margin-top: 10px;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25);
        }
        .auth-btn:hover { background: #c2410c; }

        .alert-error {
            background: #fef2f2; color: #ef4444; padding: 10px 14px;
            border-radius: 10px; font-size: 13px; margin-bottom: 20px;
            border: 1px solid #fecaca; display: flex; align-items: center; gap: 8px;
        }

        .auth-footer { text-align: center; margin-top: 25px; font-size: 14px; color: #64748b; }
        .auth-footer a { color: #ea580c; text-decoration: none; font-weight: 700; }
        .auth-footer a:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .auth-container { flex-direction: column; }
            .auth-left { display: none; }
            .auth-right { padding: 35px 25px; }
        }
    </style>
</head>
<body>

    <div class="auth-container">
        <!-- Phần trái: Banner đồ ăn -->
        <div class="auth-left">
            <div class="left-header">
                <div class="logo"><i class="fa-solid fa-utensils"></i> FastFood Express</div>
                <p>Thế giới đồ ăn nhanh ngon miệng, giao hàng nóng hổi ngay trước cửa nhà bạn!</p>
            </div>
            <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?q=80&w=500&auto=format&fit=crop" alt="Food Banner" class="left-image">
            <div class="left-footer">&copy; 2026 FastFood Express. All rights reserved.</div>
        </div>

        <!-- Phần phải: Form đăng nhập -->
        <div class="auth-right">
            <div class="form-title">Đăng nhập</div>
            <div class="form-subtitle">Chào mừng bạn quay trở lại!</div>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= $error ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label>Tên đăng nhập</label>
                    <div class="input-box">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="username" placeholder="Nhập tên đăng nhập" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Mật khẩu</label>
                    <div class="input-box">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" class="auth-btn">Đăng nhập</button>
            </form>

            <div class="auth-footer">
                Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
            </div>
        </div>
    </div>

</body>
</html>