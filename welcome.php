<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Lấy tham số tìm kiếm & lọc danh mục
$search = trim($_GET['search'] ?? '');
$category_id = $_GET['cat'] ?? '';

// Xây dựng câu lệnh SQL linh hoạt
$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND p.name LIKE ?";
    $params[] = "%$search%";
}

if (!empty($category_id)) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách danh mục để làm bộ lọc
$categories = $conn->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

// Tính tổng số lượng trong giỏ hàng
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastFood Express - Khám phá món ngon mỗi ngày</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; scroll-behavior: smooth; }
        
        body { background-color: #fcf9f2; color: #2d241e; }

        /* --- HEADER NAVIGATION --- */
        .navbar { background: #fcf9f2; position: sticky; top: 0; z-index: 100; padding: 18px 0; border-bottom: 1px solid #f0e6d6; }
        .nav-container { max-width: 1250px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 30px; }
        .logo { font-size: 24px; font-weight: 800; color: #1e1915; text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .logo span { background: #e67e22; color: white; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        
        .nav-menu { display: flex; gap: 30px; list-style: none; font-size: 15px; font-weight: 600; }
        .nav-menu a { text-decoration: none; color: #5c5146; transition: color 0.2s; }
        .nav-menu a:hover, .nav-menu a.active { color: #d35400; }

        .nav-actions { display: flex; align-items: center; gap: 20px; font-size: 18px; color: #332d29; }
        .nav-actions a { color: #332d29; text-decoration: none; position: relative; transition: color 0.2s; }
        .nav-actions a:hover { color: #d35400; }
        .cart-badge-dot { position: absolute; top: -5px; right: -8px; background: #e67e22; color: #fff; border-radius: 50%; width: 18px; height: 18px; font-size: 11px; font-weight: bold; display: flex; align-items: center; justify-content: center; }

        /* Avatar & Dropdown Menu */
        .user-profile-menu { position: relative; display: inline-block; }
        .avatar-btn { background: none; border: none; cursor: pointer; padding: 0; display: flex; align-items: center; }
        .user-avatar { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #e67e22; box-shadow: 0 3px 10px rgba(230, 126, 34, 0.2); }

        .dropdown-content {
            display: none; position: absolute; right: 0; top: 48px;
            background-color: #ffffff; min-width: 220px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-radius: 16px;
            overflow: hidden; z-index: 1000; border: 1px solid #f0e6d6;
        }
        .dropdown-content.show { display: block; }
        .dropdown-header { padding: 15px; background: #fdf5ed; color: #d35400; display: flex; flex-direction: column; }
        .dropdown-header strong { font-size: 15px; }
        .dropdown-header span { font-size: 12px; opacity: 0.8; }
        .dropdown-content hr { border: none; border-top: 1px solid #f0e6d6; margin: 0; }
        .dropdown-content a {
            color: #4a3f35; padding: 12px 18px; text-decoration: none;
            display: flex; align-items: center; gap: 12px; font-size: 14px; font-weight: 500; transition: background 0.2s;
        }
        .dropdown-content a:hover { background-color: #fcf9f2; color: #d35400; }
        .dropdown-content a.logout-link { color: #e74c3c; }
        .dropdown-content a.logout-link:hover { background-color: #fdf2f2; }

        /* --- MAIN CONTAINER --- */
        .container { max-width: 1250px; margin: 20px auto; padding: 0 30px; }

        /* --- HERO BANNER SANG TRỌNG --- */
        .hero-banner { 
            background: linear-gradient(135deg, #f7ecd9 0%, #f3e2c6 100%); 
            border-radius: 30px; padding: 50px 60px; margin-bottom: 40px; 
            display: flex; justify-content: space-between; align-items: center;
            position: relative; overflow: hidden; border: 1px solid #eadecb;
        }
        .hero-text { max-width: 550px; }
        .hero-tag { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #b9770e; margin-bottom: 12px; display: block; }
        .hero-text h1 { font-size: 42px; line-height: 1.2; font-weight: 800; color: #1e1915; margin-bottom: 15px; font-family: 'Georgia', serif; }
        .hero-text p { color: #6e6155; font-size: 15px; line-height: 1.6; margin-bottom: 25px; }
        
        .hero-search { background: #ffffff; border-radius: 35px; padding: 8px 8px 8px 20px; display: flex; align-items: center; box-shadow: 0 8px 25px rgba(0,0,0,0.05); width: 100%; max-width: 480px; }
        .hero-search i { color: #e67e22; font-size: 18px; margin-right: 12px; }
        .hero-search input { border: none; outline: none; width: 100%; font-size: 14px; background: transparent; color: #332d29; }
        .hero-search button { background: #e67e22; color: #fff; border: none; width: 42px; height: 42px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 16px; transition: background 0.2s; }
        .hero-search button:hover { background: #d35400; }

        .hero-image-box img { width: 450px; height: 320px; object-fit: cover; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.12); }

        /* --- DANH MỤC TRÒN TRỰC QUAN --- */
        .category-section { margin-bottom: 45px; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; }
        .section-title { font-size: 24px; font-weight: 800; color: #1e1915; font-family: 'Georgia', serif; }
        
        .category-grid { display: flex; gap: 25px; overflow-x: auto; padding-bottom: 10px; }
        .cat-card {
            min-width: 125px; background: #ffffff; border: 1px solid #f0e6d6; border-radius: 22px;
            padding: 22px 10px; text-align: center; text-decoration: none; color: #5c5146;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02); transition: all 0.2s; display: flex; flex-direction: column; align-items: center; gap: 12px;
        }
        .cat-icon-circle {
            width: 65px; height: 65px; border-radius: 50%; background: #fdf5ed;
            display: flex; align-items: center; justify-content: center; font-size: 26px; color: #e67e22;
            transition: all 0.2s; box-shadow: inset 0 2px 5px rgba(230,126,34,0.1);
        }
        .cat-card span { font-size: 14px; font-weight: 700; color: #2d241e; }
        .cat-card:hover, .cat-card.active { background: #e67e22; color: #ffffff; border-color: #e67e22; transform: translateY(-4px); box-shadow: 0 10px 25px rgba(230, 126, 34, 0.25); }
        .cat-card:hover .cat-icon-circle, .cat-card.active .cat-icon-circle { background: rgba(255,255,255,0.25); color: #ffffff; }
        .cat-card:hover span, .cat-card.active span { color: #ffffff; }

        /* --- LƯỚI SẢN PHẨM --- */
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 25px; margin-bottom: 50px; }
        .product-card { background: #fff; border-radius: 22px; overflow: hidden; border: 1px solid #f0e6d6; box-shadow: 0 6px 20px rgba(0,0,0,0.03); transition: transform 0.2s, box-shadow 0.2s; display: flex; flex-direction: column; justify-content: space-between; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.08); }
        
        .img-box { width: 100%; height: 190px; overflow: hidden; position: relative; background: #f8fafc; }
        .img-box img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s; }
        .product-card:hover .img-box img { transform: scale(1.06); }
        
        .category-badge { position: absolute; top: 14px; left: 14px; background: rgba(255, 255, 255, 0.92); padding: 5px 12px; border-radius: 12px; font-size: 11px; font-weight: 800; color: #d35400; backdrop-filter: blur(4px); box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .favorite-btn { position: absolute; top: 14px; right: 14px; background: rgba(255, 255, 255, 0.9); width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #7f8c8d; cursor: pointer; border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: color 0.2s; }
        .favorite-btn:hover { color: #e74c3c; }

        .product-info { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .product-name { font-size: 17px; font-weight: 700; color: #1e1915; margin-bottom: 8px; line-height: 1.4; }
        .product-price { font-size: 18px; font-weight: 800; color: #d35400; margin-bottom: 16px; }

        .add-cart-btn { width: 100%; background: #fdf5ed; color: #d35400; border: 1.5px solid #fae5d3; padding: 12px; border-radius: 14px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: flex; justify-content: center; align-items: center; gap: 8px; font-size: 14px; }
        .add-cart-btn:hover { background: #e67e22; color: #ffffff; border-color: #e67e22; box-shadow: 0 4px 15px rgba(230, 126, 34, 0.25); }

        /* --- PHẦN GIỚI THIỆU (ABOUT US) --- */
        .about-section { background: #ffffff; border-radius: 25px; padding: 50px; margin-bottom: 50px; border: 1px solid #f0e6d6; display: flex; gap: 40px; align-items: center; }
        .about-content { flex: 1; }
        .about-content h2 { font-size: 28px; font-family: 'Georgia', serif; color: #1e1915; margin-bottom: 15px; }
        .about-content p { color: #6e6155; line-height: 1.7; font-size: 15px; margin-bottom: 15px; }
        .about-img { flex: 1; }
        .about-img img { width: 100%; height: 300px; object-fit: cover; border-radius: 16px; }

        /* --- PHẦN LIÊN HỆ (CONTACT US) --- */
        .contact-section { background: #f7ecd9; border-radius: 25px; padding: 50px; margin-bottom: 50px; border: 1px solid #eadecb; display: flex; gap: 40px; }
        .contact-info { flex: 1; }
        .contact-info h2 { font-size: 28px; font-family: 'Georgia', serif; color: #1e1915; margin-bottom: 15px; }
        .contact-info p { color: #6e6155; line-height: 1.6; margin-bottom: 20px; }
        .contact-details div { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; font-weight: 600; color: #332d29; }
        .contact-details i { color: #e67e22; font-size: 18px; }
        
        .contact-form { flex: 1; background: #ffffff; padding: 30px; border-radius: 20px; box-shadow: 0 8px 25px rgba(0,0,0,0.04); }
        .form-group { margin-bottom: 15px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px 15px; border: 1.5px solid #e2e8f0; border-radius: 12px; font-size: 14px; outline: none; background: #f8fafc; }
        .form-group input:focus, .form-group textarea:focus { border-color: #e67e22; background: #fff; }
        .submit-btn { background: #e67e22; color: white; border: none; padding: 12px 25px; border-radius: 12px; font-weight: 700; cursor: pointer; transition: background 0.2s; width: 100%; }
        .submit-btn:hover { background: #d35400; }

        .no-data { text-align: center; grid-column: 1 / -1; padding: 60px 0; color: #95a5a6; font-size: 16px; }

        @media (max-width: 900px) {
            .hero-banner, .about-section, .contact-section { flex-direction: column; padding: 30px; }
            .hero-image-box img, .about-img img { width: 100%; height: 220px; }
            .nav-menu { display: none; }
        }
    </style>
</head>
<body>

    <!-- Header Navigation -->
    <nav class="navbar" id="home">
        <div class="nav-container">
            <a href="#home" class="logo"><span><i class="fa-solid fa-utensils"></i></span> FastFood Express</a>
            
            <ul class="nav-menu">
                <li><a href="#home" class="active">Trang chủ</a></li>
                <li><a href="#menu">Thực đơn</a></li>
                <li><a href="orders.php">Đơn hàng</a></li>
                <li><a href="#about">Giới thiệu</a></li>
                <li><a href="#contact">Liên hệ</a></li>
            </ul>

            <div class="nav-actions">
                <a href="cart.php" title="Giỏ hàng">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-badge-dot"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>

                <!-- Avatar với Dropdown Menu -->
                <div class="user-profile-menu">
                    <button type="button" class="avatar-btn" onclick="toggleDropdown()">
                        <img src="https://picsum.photos/id/64/100/100" alt="User Avatar" class="user-avatar">
                    </button>
                    <div id="dropdownMenu" class="dropdown-content">
                        <div class="dropdown-header">
                            <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
                            <span>Thành viên VIP</span>
                        </div>
                        <hr>
                        <a href="orders.php"><i class="fa-solid fa-receipt"></i> Lịch sử đơn hàng</a>
                        <a href="cart.php"><i class="fa-solid fa-cart-shopping"></i> Giỏ hàng của tôi</a>
                        <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- 1. TRANG CHỦ: Hero Banner -->
        <div class="hero-banner">
            <div class="hero-text">
                <span class="hero-tag">ĐỒ ĂN NHANH CHẤT LƯỢNG CAO & GIAO HÀNG SIÊU TỐC</span>
                <h1>Món Ngon Tuyệt Hảo <br>Giao Ngay Tận Cửa</h1>
                <p>Khám phá các món Pizza nướng lò củi, Burger bò đậm vị phô mai và đồ uống tươi mát từ các đầu bếp hàng đầu.</p>
                
                <form method="GET" action="welcome.php#menu" class="hero-search">
                    <i class="fa-solid fa-location-dot"></i>
                    <input type="text" name="search" placeholder="Nhập tên món ăn bạn muốn tìm kiếm..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="fa-solid fa-arrow-right"></i></button>
                </form>
            </div>
            <div class="hero-image-box">
                <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?q=80&w=600&auto=format&fit=crop" alt="Burger and Pizza">
            </div>
        </div>

        <!-- 2. THỰC ĐƠN (MENU & CATEGORIES) -->
        <div id="menu" class="category-section">
            <div class="section-header">
                <div class="section-title">Danh mục món ăn</div>
            </div>
            <div class="category-grid">
                <a href="welcome.php#menu" class="cat-card <?= empty($category_id) ? 'active' : '' ?>">
                    <div class="cat-icon-circle"><i class="fa-solid fa-border-all"></i></div>
                    <span>Tất cả</span>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php 
                        $iconClass = "fa-utensils";
                        $catNameLower = mb_strtolower($cat['name']);
                        if (strpos($catNameLower, 'pizza') !== false) $iconClass = "fa-pizza-slice";
                        elseif (strpos($catNameLower, 'burger') !== false || strpos($catNameLower, 'món chính') !== false) $iconClass = "fa-burger";
                        elseif (strpos($catNameLower, 'đồ uống') !== false || strpos($catNameLower, 'nước') !== false) $iconClass = "fa-cup-straw";
                        elseif (strpos($catNameLower, 'ăn vặt') !== false) $iconClass = "fa-ice-cream";
                    ?>
                    <a href="welcome.php?cat=<?= $cat['id'] ?>#menu" class="cat-card <?= ($category_id == $cat['id']) ? 'active' : '' ?>">
                        <div class="cat-icon-circle"><i class="fa-solid <?= $iconClass ?>"></i></div>
                        <span><?= htmlspecialchars($cat['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section-header">
            <div class="section-title">Thực đơn nổi bật</div>
        </div>
        <div class="product-grid">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $item): ?>
                    <div class="product-card">
                        <div class="img-box">
                            <span class="category-badge"><?= htmlspecialchars($item['category_name'] ?? 'Đồ ăn nhanh') ?></span>
                            <button class="favorite-btn" title="Yêu thích"><i class="fa-regular fa-heart"></i></button>
                            <img src="<?= !empty($item['image']) ? htmlspecialchars($item['image']) : 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?q=80&w=400&auto=format&fit=crop' ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        </div>
                        <div class="product-info">
                            <div>
                                <h3 class="product-name"><?= htmlspecialchars($item['name']) ?></h3>
                                <div class="product-price"><?= number_format($item['price'], 0, ',', '.') ?> VNĐ</div>
                            </div>
                            <form method="POST" action="cart.php">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="add-cart-btn">
                                    <i class="fa-solid fa-cart-plus"></i> Thêm vào giỏ
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data">
                    <i class="fa-solid fa-store-slash" style="font-size: 48px; margin-bottom: 12px; display: block;"></i>
                    <p>Không tìm thấy món ăn phù hợp với yêu cầu của bạn.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- 3. GIỚI THIỆU (ABOUT US) -->
        <div id="about" class="about-section">
            <div class="about-content">
                <h2>Về FastFood Express</h2>
                <p>Chào mừng bạn đến với FastFood Express — điểm đến lý tưởng cho những tín đồ yêu thích đồ ăn nhanh chuẩn vị quốc tế. Chúng tôi cam kết mang lại những chiếc Pizza thơm phức phô mai kéo sợi, những phần Burger bò mọng nước và đồ uống tươi mát mỗi ngày.</p>
                <p>Với tiêu chí <strong>Nhanh chóng - Tươi ngon - An toàn vệ sinh</strong>, đội ngũ đầu bếp và shipper của chúng tôi luôn sẵn sàng phục vụ bạn tận tâm mọi lúc mọi nơi.</p>
            </div>
            <div class="about-img">
                <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?q=80&w=600&auto=format&fit=crop" alt="About Us">
            </div>
        </div>

        <!-- 4. LIÊN HỆ (CONTACT US) -->
        <div id="contact" class="contact-section">
            <div class="contact-info">
                <h2>Liên hệ với chúng tôi</h2>
                <p>Bạn có thắc mắc về đơn hàng, góp ý thực đơn hoặc muốn đặt tiệc nhanh? Hãy liên hệ ngay với FastFood Express để được hỗ trợ tức thì.</p>
                <div class="contact-details">
                    <div><i class="fa-solid fa-location-dot"></i> Số 123, Đường Cầu Giấy, Hà Nội</div>
                    <div><i class="fa-solid fa-phone"></i> Hotline: 0988 123 456</div>
                    <div><i class="fa-solid fa-envelope"></i> Email: support@fastfoodexpress.vn</div>
                    <div><i class="fa-solid fa-clock"></i> Giờ mở cửa: 08:00 - 22:30 hàng ngày</div>
                </div>
            </div>
            <div class="contact-form">
                <form action="#" method="POST">
                    <div class="form-group">
                        <input type="text" placeholder="Họ và tên của bạn" required>
                    </div>
                    <div class="form-group">
                        <input type="email" placeholder="Địa chỉ email của bạn" required>
                    </div>
                    <div class="form-group">
                        <textarea rows="4" placeholder="Nội dung cần hỗ trợ hoặc góp ý..." required></textarea>
                    </div>
                    <button type="submit" class="submit-btn">Gửi tin nhắn</button>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript xử lý Dropdown Menu -->
    <script>
        function toggleDropdown() {
            document.getElementById("dropdownMenu").classList.toggle("show");
        }

        window.onclick = function(event) {
            if (!event.target.closest('.user-profile-menu')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }
    </script>
</body>
</html>