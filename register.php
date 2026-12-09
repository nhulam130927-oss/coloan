<?php
session_start();
include 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Mặc định đăng ký từ bên ngoài luôn là khách hàng (user)
    $role = 'user'; 

    if (empty($username) || empty($email) || empty($phone) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ tất cả các trường bắt buộc!';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->rowCount() > 0) {
            $error = 'Tên đăng nhập hoặc Email này đã tồn tại!';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $insert = $conn->prepare("INSERT INTO users (username, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
            if ($insert->execute([$username, $email, $phone, $hashed_password, $role])) {
                $success = 'Đăng ký thành công! Đang chuyển hướng...';
                header("refresh:2;url=login.php");
            } else {
                $error = 'Đã có lỗi xảy ra, vui lòng thử lại sau.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - FastFood Express</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { 
            background-color: #f8f9fa; 
            display: flex; justify-content: center; align-items: center; 
            min-height: 100vh; padding: 20px 0;
        }

        .auth-container {
            display: flex;
            width: 980px;
            max-width: 95%;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .auth-left {
            flex: 1;
            background: linear-gradient(135deg, #ea580c, #c2410c);
            padding: 40px;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .left-header .logo { font-size: 24px; font-weight: 800; display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .left-header p { font-size: 14px; opacity: 0.9; line-height: 1.5; }
        
        .left-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            margin: 15px 0;
        }
        .left-footer { font-size: 12px; opacity: 0.8; }

        .auth-right {
            flex: 1;
            padding: 40px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title { font-size: 26px; font-weight: 800; color: #1e293b; margin-bottom: 4px; }
        .form-subtitle { font-size: 13px; color: #64748b; margin-bottom: 20px; }

        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; }
        .input-box { position: relative; }
        .input-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 14px; }
        .form-group input {
            width: 100%; padding: 10px 14px 10px 42px;
            border: 1.5px solid #cbd5e1; border-radius: 12px;
            font-size: 13px; outline: none; background: #f8fafc; transition: all 0.2s;
        }
        .form-group input:focus { border-color: #ea580c; background: #fff; box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.1); }

        .auth-btn {
            width: 100%; background: #ea580c; color: #fff; border: none;
            padding: 11px; border-radius: 12px; font-size: 15px; font-weight: 700;
            cursor: pointer; transition: background 0.2s; margin-top: 8px;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25);
        }
        .auth-btn:hover { background: #c2410c; }

        .alert-error {
            background: #fef2f2; color: #ef4444; padding: 8px 12px;
            border-radius: 8px; font-size: 12px; margin-bottom: 12px;
            border: 1px solid #fecaca; display: flex; align-items: center; gap: 6px;
        }
        .alert-success {
            background: #f0fdf4; color: #16a34a; padding: 8px 12px;
            border-radius: 8px; font-size: 12px; margin-bottom: 12px;
            border: 1px solid #bbf7d0; text-align: center; font-weight: 600;
        }

        .auth-footer { text-align: center; margin-top: 20px; font-size: 13px; color: #64748b; }
        .auth-footer a { color: #ea580c; text-decoration: none; font-weight: 700; }
        .auth-footer a:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .auth-container { flex-direction: column; }
            .auth-left { display: none; }
            .auth-right { padding: 30px 20px; }
        }
    </style>
</head>
<body>

    <div class="auth-container">
        <!-- Phần trái: Banner đồ ăn -->
        <div class="auth-left">
            <div class="left-header">
                <div class="logo"><i class="fa-solid fa-utensils"></i> FastFood Express</div>
                <p>Đăng ký tài khoản ngay để nhận hàng ngàn ưu đãi hấp dẫn và đặt món dễ dàng!</p>
            </div>
            <img src="https://images.unsplash.com/photo-1550547660-d9450f859349?q=80&w=500&auto=format&fit=crop" alt="Food Banner" class="left-image">
            <div class="left-footer">&copy; 2026 FastFood Express. All rights reserved.</div>
        </div>

        <!-- Phần phải: Form đăng ký -->
        <div class="auth-right">
            <div class="form-title">Đăng ký</div>
            <div class="form-subtitle">Tạo tài khoản thành viên mới</div>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= $error ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert-success"><i class="fa-solid fa-circle-check"></i> <?= $success ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <label>Tên đăng nhập *</label>
                    <div class="input-box">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="username" placeholder="Nhập tên đăng nhập" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Địa chỉ Gmail *</label>
                    <div class="input-box">
                        <i class="fa-solid fa-envelope"></i>
                        <input type="email" name="email" placeholder="vd: nhulam@gmail.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <div class="input-box">
                        <i class="fa-solid fa-phone"></i>
                        <input type="text" name="phone" placeholder="Nhập số điện thoại" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Mật khẩu *</label>
                    <div class="input-box">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" class="auth-btn">Đăng ký ngay</button>
            </form>

            <div class="auth-footer">
                Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a>
            </div>
        </div>
    </div>

</body>
</html>