<?php
require_once __DIR__ . '/../includes/auth.php';
$user = null;
if (isLoggedIn()) {
    require_once __DIR__ . '/../includes/db.php';
    $stmt = $pdo->prepare('SELECT full_name,email FROM users WHERE id=? LIMIT 1');
    $stmt->execute([getCurrentUserId()]);
    $user = $stmt->fetch();
}
$displayName = $user ? ($user['full_name'] ?: $user['email']) : null;
function homeEsc($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CV AI - Trang chủ</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/app-consistent.css">
    <link rel="stylesheet" href="css/polish-effects.css?v=2">

   <link rel="stylesheet" href="css/global-font-fix.css?v=4">
    <link rel="stylesheet" href="css/home-scroll-effects.css?v=3">
</head>

<body>

    <!-- ================= HEADER ================= -->

    <header class="header">

        <div class="logo">
            CV<span>AI</span>
        </div>

        <nav class="menu">
            <a href="#home">Trang chủ</a>
            <a href="#gioithieu">Giới thiệu</a>
            <a href="#tinh-nang">Tính năng</a>
            <a href="cv-templates.php">Mẫu CV</a>
            <a href="dashboard.php">CV của tôi</a>
        </nav>

        <div class="header-button" id="accountHeader">
            <a href="<?= $user ? 'account.php' : 'login.php' ?>" class="btn-dangnhap"><?= $user ? homeEsc($displayName) : 'Đăng nhập' ?></a>
            <a href="<?= $user ? 'create-cv-form.php' : 'register.php' ?>" class="btn-taocv">Tạo CV</a>
        </div>

    </header>


    <!-- ================= MÁY BAY ================= -->

    <div class="may-bay">

        <div class="than-may-bay"></div>

        <div class="canh-may-bay"></div>

    </div>


    <!-- ================= HOME ================= -->

    <section class="home" id="home">

        <div class="home-content">

            <p class="small-title">
                ✦ TẠO CV THÔNG MINH
            </p>

            <h1>
                CV đẹp hơn.
                <br>

                <span>Chạm gần hơn</span>

                <br>

                đến công việc mơ ước.
            </h1>

            <p class="description">

                Tạo CV chuyên nghiệp chỉ trong vài phút.
                Nhận sự hỗ trợ từ AI để hoàn thiện nội dung,
                trình bày đẹp mắt và nổi bật trước nhà tuyển dụng.

            </p>

            <div class="home-buttons">

                <a href="<?= $user ? 'create-cv-form.php' : 'register.php' ?>" class="button-primary">
                    Tạo CV ngay →
                </a>

                <a href="#gioithieu" class="button-secondary">
                    Khám phá thêm
                </a>

            </div>

            <div class="info">

                <div class="info-item">

                    <strong>8</strong>

                    <p>Mẫu CV</p>

                </div>

                <div class="info-item">

                    <strong>AI</strong>

                    <p>Hỗ trợ viết CV</p>

                </div>

                <div class="info-item">

                    <strong>100%</strong>

                    <p>Dễ sử dụng</p>

                </div>

            </div>

        </div>


        <!-- CV -->

        <div class="home-image">

            <div class="circle"></div>

            <div class="cv-card">

                <div class="cv-top">

                    <div class="avatar"></div>

                    <div>

                        <div class="line big"></div>

                        <div class="line small"></div>

                    </div>

                </div>

                <div class="cv-line"></div>

                <div class="cv-section">

                    <div class="section-title"></div>

                    <div class="section-line"></div>

                    <div class="section-line short"></div>

                    <div class="section-line"></div>

                </div>

                <div class="cv-section">

                    <div class="section-title"></div>

                    <div class="section-line"></div>

                    <div class="section-line short"></div>

                </div>

                <div class="cv-footer">

                    <span></span>
                    <span></span>
                    <span></span>

                </div>

            </div>

        </div>

    </section>


    <!-- ================= GIỚI THIỆU ================= -->

    <section class="section gioi-thieu" id="gioithieu">

        <div class="section-content">

            <p class="small-title">
                ✦ GIỚI THIỆU
            </p>

            <h2>
                Một chiếc CV tốt
                <br>
                có thể mở ra cơ hội.
            </h2>

            <p>

                CVAI giúp bạn tạo một chiếc CV chuyên nghiệp
                mà không cần phải mất hàng giờ để thiết kế.

                Bạn chỉ cần cung cấp thông tin cá nhân,
                học vấn, kinh nghiệm và kỹ năng.

                AI sẽ hỗ trợ bạn hoàn thiện nội dung.

            </p>

        </div>


        <div class="number-box">

            <span>01</span>

            <h3>
                Nhập thông tin
            </h3>

            <p>
                Điền thông tin cá nhân của bạn.
            </p>

        </div>

    </section>


    <!-- ================= TÍNH NĂNG ================= -->

    <section class="section tinh-nang" id="tinh-nang">

        <div class="section-title-center">

            <p class="small-title">
                ✦ TÍNH NĂNG
            </p>

            <h2>
                Mọi thứ bạn cần
                <br>
                để tạo CV đẹp.
            </h2>

        </div>


        <div class="features">

            <div class="feature-card">

                <span>01</span>

                <h3>
                    AI hỗ trợ
                </h3>

                <p>
                    AI giúp cải thiện câu chữ,
                    mô tả kinh nghiệm và kỹ năng
                    chuyên nghiệp hơn.
                </p>

            </div>


            <div class="feature-card">

                <span>02</span>

                <h3>
                    Mẫu CV đẹp
                </h3>

                <p>
                    Nhiều mẫu CV hiện đại,
                    phù hợp với nhiều ngành nghề.
                </p>

            </div>


            <div class="feature-card">

                <span>03</span>

                <h3>
                    Xuất PDF
                </h3>

                <p>
                    Hoàn thành CV và xuất thành
                    file PDF để gửi nhà tuyển dụng.
                </p>

            </div>

        </div>

    </section>


    <!-- ================= MẪU CV ================= -->

    <section class="section mau-cv" id="mau-cv">

        <div class="section-content">

            <p class="small-title">
                ✦ MẪU CV
            </p>

            <h2>
                Chọn phong cách
                <br>
                phù hợp với bạn.
            </h2>

            <p>

                Từ tối giản đến hiện đại,
                lựa chọn mẫu CV phù hợp với
                ngành nghề và cá tính của bạn.

            </p>

            <a href="cv-templates.php" class="button-primary">
                Xem tất cả mẫu →
            </a>

        </div>


        <div class="mau-container">

            <div class="mau mau-1">

                <div class="mau-header"></div>

                <div class="mau-content"></div>

            </div>

            <div class="mau mau-2">

                <div class="mau-header"></div>

                <div class="mau-content"></div>

            </div>

            <div class="mau mau-3">

                <div class="mau-header"></div>

                <div class="mau-content"></div>

            </div>

        </div>

    </section>


    <!-- ================= CTA ================= -->

    <section class="cta">

        <div>

            <p class="small-title">
                ✦ BẮT ĐẦU NGAY
            </p>

            <h2>
                Sẵn sàng tạo CV
                <br>
                của riêng bạn?
            </h2>

            <a href="<?= $user ? 'create-cv-form.php' : 'register.php' ?>" class="cta-button">
                Tạo CV miễn phí →
            </a>

        </div>

    </section>


    <!-- ================= FOOTER ================= -->

    <footer>

        <div class="logo">
            CV<span>AI</span>
        </div>

        <p>
            © 2026 CVAI. Tạo CV thông minh với AI.
        </p>

    </footer>


    <!-- ================= JAVASCRIPT ================= -->

    <script src="js/home-scroll-effects.js?v=3"></script>

    <script>

        const mayBay = document.querySelector(".may-bay");

        window.addEventListener("scroll", function () {

            let viTriCuon = window.scrollY;

            /*
                Máy bay di chuyển theo scroll
            */

            let x = Math.sin(viTriCuon * 0.003) * 150;

            let y = viTriCuon * 0.45;

            let xoay = Math.sin(viTriCuon * 0.005) * 15 - 10;

            mayBay.style.transform =
                `translate(${x}px, ${y}px) rotate(${xoay}deg)`;

        });

    </script>

</body>

</html>
```
