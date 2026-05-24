<?php
require_once __DIR__ . '/includes/home_content.php';

// Load content from database
$sliders = HomeContent::getSliders();
$socialLinks = HomeContent::getSocialLinks();
$serverInfo = HomeContent::getServerInfo();
$weeklyEvents = HomeContent::getWeeklyEvents();
$qrcode = HomeContent::getQRCode();
$newsAll = HomeContent::getNews();
$newsHot = HomeContent::getNews('Tin Nóng');
$newsEvent = HomeContent::getNews('Sự Kiện');
$newsUpdate = HomeContent::getNews('Cập Nhật');

// Server info is just plain text, no parsing needed
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Song Long Tranh Bá - Game nhập vai huyền thoại 2006</title>
    <title>Song Long Tranh Bá - Game nhập vai huyền thoại 2006</title>
    <meta name="description" content="Trang web chính thức của Song Long Tranh Bá. Game nhập vai huyền thoại 2006."/>
    <meta name="keywords" content="Song Long Tranh Bá, Game nhập vai huyền thoại 2006, Game online, Free game"/>
    
    <link rel="icon" href="images/favicon.ico"/>
    
    <link rel="stylesheet" href="assets/css/swiper-bundle.min.css" />
    <link rel="stylesheet" href="assets/css/vendor.css" />
    <link rel="stylesheet" href="assets/css/main1bce.css?v=6" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/font-override.css" />
    
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Logo trung tâm phóng to gấp 3 (150px -> 450px), canh giữa ngang & dọc ngay hàng menu. */
        .navbar .logo-top {
            width: 450px;
            left: 50%;
            top: 41px;
            transform: translate(-50%, -50%);
        }

        .job-menu-item {
            margin-left: 340px !important;
        }
        
        @media (max-width: 1199px) {
            .job-menu-item {
                margin-left: 0 !important;
            }
        }
        
        .auth-links {
            display: flex;
            gap: 10px;
            margin-right: 15px;
        }
        
        .btn-auth {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 20px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }
        
        .btn-login {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .btn-login:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }
        
        .btn-register {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color: #000;
            font-weight: 700;
        }
        
        .btn-register:hover {
            background: linear-gradient(135deg, #ffed4e 0%, #ffd700 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
        }
        
        .btn-auth i {
            font-size: 12px;
        }

        /* Menu desktop: 2 nhóm (trái: nav, phải: auth), mỗi nhóm flex:1 dãn đều lấp khoảng trống,
           chừa một khoảng giữa đủ cho logo */
        @media only screen and (min-width: 1200px) {
            .navbar .navbar-content.vi { left: 0; }
            /* Mở rộng khổ header (>1200px) để các mục menu dãn ra 2 bên mà KHÔNG cần thu hẹp khe giữa cho logo.
               Tăng/giảm max-width để các mục cách nhau xa/gần hơn. */
            .navbar .container {
                max-width: 1600px;
                padding-left: 40px;
                padding-right: 40px;
            }
            .navbar .navbar-content {
                position: relative;
                float: none;
                width: 100%;
                max-width: none;
                display: flex;
                align-items: center;
                /* khoảng giữa chừa cho logo (logo rộng 450px) — tăng/giảm số này để nới/thu khe giữa */
                column-gap: 470px;
            }
            .navbar .navbar-content ul#menu,
            .navbar .navbar-content ul.menu-auth {
                float: none;
                flex: 1;
                display: flex;
                flex-wrap: nowrap;
                align-items: center;
                justify-content: space-between;
                white-space: nowrap;
                margin: 0;
                padding: 0;
            }
            .navbar .navbar-content ul#menu li,
            .navbar .navbar-content ul.menu-auth li {
                float: none;
                margin: 0 9px;
                white-space: nowrap;
            }
            .navbar .navbar-content ul#menu a,
            .navbar .navbar-content ul.menu-auth a { font-size: 14px; }

            /* Huỷ khe 120px ở giữa của layout cũ — giờ logo nằm trong khoảng trống do space-between tạo ra */
            .navbar .navbar-content ul#menu li:nth-child(3) { margin-right: 9px; }
            .navbar .navbar-content ul#menu li:nth-child(4) { margin-left: 9px; }
        }

        /* Login / Register / Download items inside the top menu */
        .menu-auth {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .menu-auth-item {
            margin: 0 7px;
        }

        .menu-auth-item:before,
        .menu-auth-item:after {
            display: none !important;
        }

        .menu-auth-item a {
            display: inline-flex;
            align-items: center;
            padding: 5px 14px;
            border-radius: 18px;
            line-height: 1.2;
            font-size: 14px !important;
            font-weight: 700;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .menu-auth-item a.menu-login {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.35);
        }

        .menu-auth-item a.menu-login:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }

        .menu-auth-item a.menu-register {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color: #000;
        }

        .menu-auth-item a.menu-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
        }

        .menu-auth-item a.menu-download {
            background: linear-gradient(135deg, #ff8a00 0%, #ff5e00 100%);
            color: #fff;
        }

        .menu-auth-item a.menu-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 94, 0, 0.45);
        }
        .slide-new-info-new-home{
            width: 100% !important;
        }
        .img-icongame{
            border-radius: 50% !important;
        }
        .home-page{
            background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.5)), url('/images/bg.jpg') no-repeat center center fixed;
			background-size: cover;
        }
		
        
        @media (max-width: 1199px) {
            .auth-links {
                display: none !important;
            }
        }
        
        /* Combined Leaderboard and Slider Container */
        .leaderboard-slider-container {
            display: flex;
            gap: 20px;
            align-items: flex-start;
            position: relative;
            margin-bottom: 10px;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            margin-top:80px;
        }

        /* Kéo mục "Sự Kiện Trong Tuần" lên, thu hẹp khoảng trống sau khi bỏ ticker vòng quay */
        #news.new-home {
            margin-top: 20px;
        }
        
        .leaderboard-section-left {
            flex: 0 0 40%;
            min-width: 0;
            max-width: 40%;
            position: relative;
            box-sizing: border-box;
            overflow: hidden;
        }
        
        .slide-section-right {
            flex: 1 1 60%;
            min-width: 0;
            position: relative;
            box-sizing: border-box;
            overflow: hidden;
        }
        
        .slide-section-right .slide-new-info-new-home {
            width: 100%;
            height: 100%;
        }
        
        .slide-section-right .slide-hotevent {
            width: 100%;
            height: 100%;
        }
        
        .slide-section-right .slide-new-home {
            width: 100%;
            height: 100%;
        }
        
        .home-leaderboard-box {
            background: rgba(0, 0, 0, 0.85);
            border: 2px solid #FFD700;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(255, 215, 0, 0.3);
            min-height: 200px;
        }
        
        .home-leaderboard-title {
            color: #FFD54F;
            font-size: 18px;
            font-weight: bold;
            margin: 0 0 15px 0;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-shadow: 0 2px 6px rgba(255, 183, 0, 0.4);
        }
        
        .home-leaderboard-title i {
            color: #ffd700;
        }

        /* Thông Tin Máy Chủ: nếu nội dung quá dài thì cuộn dọc, tiêu đề giữ cố định phía trên.
           Đổi max-height để chỉnh chiều cao tối đa trước khi hiện thanh cuộn. */
        .home-server-info {
            max-height: 360px;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;                              /* Firefox */
            scrollbar-color: #FFD700 rgba(0, 0, 0, 0.3);
        }
        .home-server-info::-webkit-scrollbar {                  /* Chrome/Safari/Edge */
            width: 8px;
        }
        .home-server-info::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
        }
        .home-server-info::-webkit-scrollbar-thumb {
            background: #FFD700;
            border-radius: 8px;
        }
        .home-server-info::-webkit-scrollbar-thumb:hover {
            background: #ffe34d;
        }

        @media (max-width: 992px) {
            .leaderboard-slider-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .leaderboard-section-left,
            .slide-section-right {
                flex: 1 1 100%;
                width: 100%;
                min-width: 100%;
                max-width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .home-leaderboard-box {
                padding: 15px;
            }

            .home-leaderboard-title {
                font-size: 16px;
            }

            .home-server-info {
                max-height: 240px;
            }
        }
        
    </style>
    
    <script type="text/javascript" src="assets/js/jquery-1.11.2.min.js"></script>
</head>


<body class="home-page">


<div class="fog"></div>

<canvas id="particles"></canvas>
    <div class="header">
        <input id="toggle-hambuger" type="checkbox" style="display:none">
        <nav class="navbar clearfix">
            <div class="container">
                <a href="index.php">
                    <img src="assets/images/logo.png" style="border-radius: 50%" alt="Silkroad Logo" class="logo-top hidden-1199">
                </a>

                <a href="index.php" class="hidden-1200">
                    <img class="icon-game" src="assets/images/icon-game.png">
                </a>

                <div class="info-game hidden-1200">
                    <p class="name-game t-upper">CON ĐƯỜNG TƠ LỤA<br>PC</p>
                </div>
                
                <div class="right-nav">
                    <div class="link-head-setting hidden-1200">
                        <div class="link-hs icon-fp d-flex a-center j-center link-show-com-pc link-show-com-mb t-center p-relative">
                            <img src="assets/images/icons/com.png" alt="">
                            <div class="list-link-show-com p-absolute t-upper">
                                <?php if (isset($socialLinks['facebook'])): ?>
                                <a target="_blank" href="<?php echo htmlspecialchars($socialLinks['facebook']['url']); ?>">Facebook</a>
                                <?php endif; ?>
                                <?php if (isset($socialLinks['facebook_group'])): ?>
                                <a target="_blank" href="<?php echo htmlspecialchars($socialLinks['facebook_group']['url']); ?>">Group Facebook</a>
                                <?php endif; ?>
                                <?php if (isset($socialLinks['discord'])): ?>
                                <a target="_blank" href="<?php echo htmlspecialchars($socialLinks['discord']['url']); ?>">Discord</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="icon-hamburger hidden-1200">
                        <label for="toggle-hambuger" id="hambuger">
                            <div class="inner-hambuger"></div>
                        </label>
                    </div>
                </div>

                <div class="navbar-content t-upper vi">
                    <ul id="menu">
                        <li class=""><a href="index.php" class="a100 home-page">Trang Chủ</a></li>
                        <li class=""><a href="#tin-tuc" class="a100">Tin Tức</a></li>
                        <li class=""><a href="#social-links" class="a100">MXH</a></li>
                        <li class=""><a href="#hoat-dong" class="a100">Hoạt Động</a></li>
                    </ul>
                    <ul id="menu-auth" class="menu-auth">
                        <li class="menu-auth-item"><a href="login.php" class="a100 menu-login">Đăng Nhập</a></li>
                        <li class="menu-auth-item"><a href="register.php" class="a100 menu-register">Đăng Ký</a></li>
                        <li class="menu-auth-item"><a href="download.php" class="a100 menu-download">Tải Game</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </div>

    <div class="new-home container">
        <!-- <div class="title-frame t-center t-upper d-flex a-center j-center">
            <img src="assets/images/title/img-title3860.png" alt="">
            <div class="name-title vi">Hệ Thống JOB</div>
            <img src="assets/images/title/img-title3860.png" style="transform: scaleX(-1);">
        </div> -->

        <!-- Combined Section: BẢNG XẾP HẠNG (Trái) và SLIDER (Phải) -->
        <div class="leaderboard-slider-container m-auto">
            <!-- Thông Tin Máy Chủ - Bên Trái -->
            <div class="leaderboard-section-left">
                <div class="home-leaderboard-box">
                    <h3 class="home-leaderboard-title">
                        <i class="fas fa-server"></i> Thông Tin Máy Chủ
                    </h3>
                    <div class="home-server-info">
                        <?php if ($serverInfo): ?>
                        <div class="server-info-text" style="white-space: pre-line; color: #e8c088; padding: 10px 20px; line-height: 1.8; text-align: center;">
                            <?php echo nl2br(htmlspecialchars($serverInfo)); ?>
                        </div>
                        <?php else: ?>
                        <div style="color: #87ceeb; padding: 20px; text-align: center;">
                            Chưa có thông tin server
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Slider - Bên Phải -->
            <div class="slide-section-right">
                <div class="">
                    <div class="slide-hotevent p-relative">
                        <div class="slide-new-home slick-custom-dots">
                            <?php foreach ($sliders as $slider): ?>
                            <a href="<?php echo htmlspecialchars($slider['LinkURL'] ?: '#'); ?>" class="item-slide-nh">
                                <img src="<?php echo htmlspecialchars($slider['ImagePath']); ?>" alt="Slider">
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>

    <div class="new-home" id="news">
        <div class="title-frame t-center t-upper d-flex a-center j-center">
            <img src="assets/images/title/img-title3860.png" alt="">
            <div class="name-title vi">
  Sự Kiện Trong Tuần
</div>
            <img src="assets/images/title/img-title3860.png" style="transform: scaleX(-1);">
        </div>

        <div class="slide-new-info-new-home">
            <section class="event-schedule-section-new" id="hoat-dong">
                <div class="container">
                    <div class="event-schedule-grid-new">
                <div class="event-title-box-new">
                    <div class="box-border-new event-labels-box">
                        <div class="event-labels-content">
                            <div class="label-time">THỜI GIAN</div>
                            <div class="label-day">NGÀY</div>
                            <div class="label-divider">
                                <div class="divider-line"></div>
                                <div class="divider-emblem"></div>
                            </div>
                            <div class="label-event-name">TÊN SỰ KIỆN</div>
                        </div>
                    </div>
                </div>

                <div class="event-banner-middle-new">
                    <div class="slide-hotevent p-relative">
                        <div class="list-hotevent d-flex a-center j-center">
                                <div class="list-item-hotevent p-relative f-cambria d-flex a-center j-center t-center">
                                <img src="assets/images/box-new/line-hotevents.png" class="line-hev p-absolute">
                                
                                <?php foreach ($weeklyEvents as $event): ?>
                                <div class="item-hotevent">
                                    <div class="time-day-hev">
                                        <div class="time-hev"><?php echo htmlspecialchars($event['EventTime']); ?></div>
                                        <div class="day-hev"><?php echo htmlspecialchars($event['EventDay']); ?></div>
                                    </div>
                                    <div class="dot-hev">
                                        <img src="assets/images/box-new/dot-hot-event.png" alt="">
                                    </div>
                                    <div class="title-hev"><?php echo htmlspecialchars($event['EventTitle']); ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="qr-code-box-new">
                    <div class="box-border-new qr-container-new">
                        <div class="qr-text-new">
                            <?php 
                            $qrText = $qrcode ? $qrcode['Description'] : 'Quét QR để vào cộng đồng';
                            // Split text into lines if too long
                            $words = explode(' ', $qrText);
                            $lines = [];
                            $currentLine = '';
                            foreach ($words as $word) {
                                if (strlen($currentLine . ' ' . $word) <= 20) {
                                    $currentLine = $currentLine ? $currentLine . ' ' . $word : $word;
                                } else {
                                    if ($currentLine) $lines[] = $currentLine;
                                    $currentLine = $word;
                                }
                            }
                            if ($currentLine) $lines[] = $currentLine;
                            $displayText = implode('<br>', array_slice($lines, 0, 3)); // Max 3 lines
                            ?>
                            <div class="qr-title-text"><?php echo $displayText; ?></div>
                        </div>
                        <div class="qr-image-container-new">
                            <?php if ($qrcode && $qrcode['ImagePath']): ?>
                            <img src="<?php echo htmlspecialchars($qrcode['ImagePath']); ?>" alt="QR Code" class="qr-image-new">
                            <?php else: ?>
                            <div class="qr-placeholder-new">
                                <span style="color: rgba(0, 0, 0, 0.3); font-size: 12px;">QR Code</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                    </div>
                </div>
            </section>
        </div>

    </div>

    <style>
        .event-schedule-section-new {
            width: 100%;
            padding: 60px 0;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 12px;
        }

        .event-schedule-section-new .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .server-and-news {
            width: 100%;
        }

        .server-news-section-new .svinfo-right {
            background: rgba(0, 0, 0, 0.6);
            border-radius: 8px;
            padding: 15px;
        }

        .server-news-section-new .title-svinfo-right {
            color: #FFD54F;
            text-shadow: 0 1px 6px rgba(255, 183, 0, 0.4);
        }

        .server-news-section-new .title-svinfo-right .t-upper {
            color: #FFD54F;
        }

        .server-news-section-new .list-svinfo {
            background: rgba(0, 0, 0, 0.4);
            border-radius: 8px;
        }

        .server-news-section-new .item-svinfo {
            color: #FFE082;
        }

        .server-news-section-new .if-left-svinfo {
            color: #E0D0B0;
        }

        .server-news-section-new .if-right-svinfo {
            color: #FFD54F;
        }

        .server-news-section-new .join-socialright {
            background: rgba(0, 0, 0, 0.5);
            border-radius: 8px;
            padding: 10px;
        }

        .server-news-section-new .title-jsocialright {
            color: #FFD54F;
            text-shadow: 0 1px 4px rgba(255, 183, 0, 0.4);
        }

        .server-news-section-new .link-socialright {
            transition: all 0.3s;
        }

        .server-news-section-new .link-socialright:hover {
            transform: scale(1.1);
            opacity: 0.8;
        }

        .server-news-section-new .tab-new-nh {
            background: rgba(0, 0, 0, 0.72);
            border-radius: 8px 8px 0 0;
            justify-content: center;
        }

        .server-news-section-new .item-tab-new-nh {
            color: #FFE9B0;
            background: rgba(0, 0, 0, 0.55);
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.7);
        }

        .server-news-section-new .item-tab-new-nh:hover {
            background: rgba(255, 183, 0, 0.15);
            border-bottom-color: rgba(255, 213, 79, 0.5);
            color: #FFFFFF;
        }

        .server-news-section-new .item-tab-new-nh.active {
            background: rgba(255, 183, 0, 0.2);
            border-bottom-color: #FFD54F;
            color: #FFD54F;
        }

        .server-news-section-new .list-new-detail-nh {
            background: rgba(0, 0, 0, 0.78);
            border-radius: 0 0 8px 8px;
        }

        .server-news-section-new .item-news {
            color: #FFF3DC;
            border-bottom: 1px solid rgba(255, 213, 79, 0.18);
            transition: all 0.3s ease;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.75);
        }

        .server-news-section-new .item-news:hover {
            background: rgba(255, 183, 0, 0.12);
            color: #FFFFFF;
        }

        .server-news-section-new .cat {
            color: #FFC777;
        }

        .server-news-section-new .title-news {
            color: #FFF6E5;
            font-weight: 600;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
        }

        .server-news-section-new .date-news {
            color: rgba(255, 224, 170, 0.95);
        }

        .event-schedule-grid-new {
            display: grid;
            grid-template-columns: 200px 1fr 200px;
            gap: 30px;
            align-items: stretch;
        }

        .event-title-box-new {
            height: 100%;
        }

        .box-border-new {
            border: 2px solid #FFD700;
            border-radius: 8px;
            background: rgba(0, 0, 0, 0.7);
            box-shadow: 0 0 0 1px rgba(255, 215, 0, 0.3), 0 4px 15px rgba(0, 0, 0, 0.4);
            padding: 15px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .event-labels-box {
            background: rgba(10, 10, 10, 0.9);
            padding: 20px 15px;
        }

        .event-labels-content {
            text-align: center;
            width: 100%;
        }

        .label-time {
            color: #D4AF37;
            font-weight: 700;
            font-size: 1.1rem;
            line-height: 1.4;
            margin-bottom: 5px;
            font-family: sans-serif;
            text-transform: uppercase;
        }

        .label-day {
            color: #D4AF37;
            font-weight: 700;
            font-size: 0.95rem;
            line-height: 1.4;
            margin-bottom: 15px;
            font-family: sans-serif;
            text-transform: uppercase;
        }

        .label-divider {
            position: relative;
            margin: 15px 0;
            height: 2px;
        }

        .divider-line {
            width: 100%;
            height: 2px;
            background: #D4AF37;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
        }

        .divider-emblem {
            width: 16px;
            height: 16px;
            background: #D4AF37;
            transform: rotate(45deg);
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%) rotate(45deg);
            border: 2px solid #1a1a1a;
        }

        .label-event-name {
            color: #FFE082;
            font-weight: 700;
            font-size: 1.1rem;
            line-height: 1.4;
            margin-top: 15px;
            font-family: sans-serif;
            text-transform: uppercase;
        }

        .event-banner-middle-new {
            height: 200px;
            position: relative;
        }

        .event-banner-middle-new .slide-hotevent {
            height: 100%;
            width: inherit;
        }

        .event-banner-middle-new .list-hotevent {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
        }

        .event-banner-middle-new .list-item-hotevent {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            position: relative;
            gap: 30px;
            padding: 0 20px;
        }

        .event-banner-middle-new .item-hotevent {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            flex: 1;
            min-width: 0;
        }

        .qr-code-box-new {
            height: 100%;
        }

        .qr-container-new {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 12px;
            gap: 8px;
            height: 100%;
            box-sizing: border-box;
        }

        .qr-text-new {
            width: 100%;
            text-align: center;
            flex-shrink: 0;
        }

        .qr-title-text {
            color: #FFD54F;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.4;
            font-family: sans-serif;
            margin-bottom: 0;
            min-height: 35px;
            max-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .qr-image-container-new {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 1;
            min-height: 0;
        }

        .qr-image-new {
            max-width: 100%;
            max-height: 110px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 8px;
        }

        .qr-placeholder-new {
            width: 110px;
            height: 110px;
            background: rgba(0, 0, 0, 0.05);
            border: 2px dashed rgba(0, 0, 0, 0.2);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @media (max-width: 1024px) {
            .event-schedule-grid-new {
                grid-template-columns: 180px 1fr 180px;
                gap: 20px;
            }

            .event-banner-middle-new {
                height: 180px; 
            }

            .qr-container-new {
                padding: 10px;
                gap: 6px;
            }

            .qr-title-text {
                font-size: 10px;
                min-height: 30px;
                max-height: 35px;
            }

            .qr-image-new {
                max-height: 100px;
            }

            .qr-placeholder-new {
                width: 100px;
                height: 100px;
            }
        }

        @media (max-width: 768px) {
            .event-schedule-grid-new {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .event-title-box-new,
            .qr-code-box-new,
            .event-banner-middle-new {
                height: auto;
            }

            .event-banner-middle-new {
                min-height: 250px;
            }

            .box-border-new {
                min-height: 150px;
            }

            .qr-placeholder-new {
                max-width: 200px;
                margin: 0 auto;
            }
        }

        .server-news-section-new {
            width: 100%;
            padding: 60px 0;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 12px;
        }

        .server-news-section-new .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .server-news-section-new .new-tabhome-inforight {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            align-items: start;
            justify-items: center;
        }

        .final-section-new {
            padding: 60px 0;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 12px;
            width: 100%;
        }

        .final-section-new .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .final-section-grid-new {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            align-items: start;
        }

        .fanpage-box-new {
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .fanpage-header-new {
            background: rgba(0, 0, 0, 0.6); 
            color: #FFD54F;
            padding: 15px 20px;
            text-align: center;
            border: none;
            border-radius: 8px 8px 0 0;
        }

        .fanpage-title-new {
            font-size: 1.2rem;
            font-weight: 700;
            color: #FFD54F;
            text-shadow: 0 2px 6px rgba(0, 0, 0, 0.6);
            letter-spacing: 2px;
        }

        .fanpage-content-new {
            background: rgba(0, 0, 0, 0.5);
            border: none;
            padding: 30px;
            flex: 1;
            border-radius: 0 0 8px 8px;
        }

        .fanpage-links-new {
            display: flex;
            flex-direction: column;
            gap: 15px;
            padding: 10px 0;
        }

        .fanpage-link-item-new {
            padding: 12px 20px;
            background: rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 213, 79, 0.3);
            border-radius: 8px;
            text-decoration: none;
            color: #FFE082;
            transition: all 0.3s;
        }

        .fanpage-link-item-new:hover {
            background: rgba(255, 183, 0, 0.2);
            border-color: rgba(255, 213, 79, 0.6);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 183, 0, 0.2);
        }

        .fanpage-link-item-new span {
            color: #FFE082;
            transition: color 0.3s;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
        }

        .fanpage-link-item-new:hover span {
            color: #FFFFFF;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.5);
        }

        .fanpage-link-item-new img {
            width: 24px;
            height: 24px;
            margin-right: 10px;
        }

        .fanpage-link-item-new span {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .job-system-mini-new {
            height: 100%;
        }

        .jobsystem-mini-wrapper {
            position: relative;
            width: 100%;
            height: 100%;
        }

        .bg-main-job-mini {
            position: relative;
            width: 100%;
            height: 480px;
            overflow: hidden;
        }

        .img-job-behind-mini {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.3;
        }

        .main-job-chienma-mini {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 90%;
            height: 80%;
            display: flex;
            justify-content: center;
            align-items: flex-end;
            gap: 70px;
        }

        .it-job-cma-mini {
            flex: 0 0 auto;
            max-width: none;
            position: relative;
            transition: transform 0.3s;
            text-decoration: none;
            display: block;
        }

        .it-job-cma-mini:hover {
            transform: scale(1.08);
        }

        .img-cmald-mini {
            width: auto;
            height: 300px;
            object-fit: contain;
            display: block;
        }

        .name-job-cma-mini {
            position: absolute;
            bottom: -34px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 1.3rem;
            font-weight: 700;
            color: #FFD54F;
            text-shadow: 2px 2px 6px rgba(0, 0, 0, 0.9), 0 0 10px rgba(0, 0, 0, 0.7);
            white-space: nowrap;
            letter-spacing: 1px;
        }

        .it-job-cma-mini:hover .name-job-cma-mini {
            color: #FFFFFF;
            text-shadow: 0 0 12px rgba(255, 215, 0, 0.8);
        }
        .footer-session { 
            margin-top: 26px ;
        }
        .right-news{
            width: 100% !important;
            max-width: 820px;
            margin-left: auto;
            margin-right: auto;
        }

        @media (max-width: 968px) {
            .final-section-grid-new {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .bg-main-job-mini {
                height: 300px;
            }

            .main-job-chienma-mini {
                gap: 24px;
            }

            .img-cmald-mini {
                height: 170px;
            }

            .name-job-cma-mini {
                font-size: 1rem;
                bottom: -26px;
            }
        }

        @media (max-width: 968px) {
            .server-news-grid-new {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .server-info-content-new {
                min-height: 300px;
            }
        }
    </style>

    <div class="new-home" id="tin-tuc">
        <div class="title-frame t-center t-upper d-flex a-center j-center">
            <img src="assets/images/title/img-title3860.png" alt="">
            <div class="name-title vi">TIN TỨC & SỰ KIỆN</div>
            <img src="assets/images/title/img-title3860.png" style="transform: scaleX(-1);">
        </div>

        <div class="slide-new-info-new-home">
            <section class="server-news-section-new">
                <div class="container">
                    <div class="new-tabhome-inforight d-flex j-center p-relative">
                        <div class="new-tab-home p-relative right-news">
                            <div class="tab-new-nh f-utm_nyala t-upper d-flex a-center">
                                <div class="item-tab-new-nh c-pointer active" data-new="1">Tất Cả</div>
                                <div class="item-tab-new-nh c-pointer" data-new="2">Tin HOT</div>
                                <div class="item-tab-new-nh c-pointer" data-new="3">Sự Kiện</div>
                                <div class="item-tab-new-nh c-pointer" data-new="4">Cập Nhật</div>
                            </div>
                            <div class="list-new-detail-nh">
                                <div class="dt-new-nh active" id="new1">
                                    <div class="list-item-news">
                                        <?php foreach ($newsAll as $news): ?>
                                        <a href="<?php echo htmlspecialchars($news['LinkURL']); ?>" class="item-news d-flex a-center f-cambria">
                                            <div class="cat">[<?php echo htmlspecialchars($news['Category']); ?>]</div>
                                            <div class="title-news"><?php echo htmlspecialchars($news['Title']); ?></div>
                                            <div class="date-news hidden-1199"><?php echo date('d/m', strtotime($news['CreatedDate'])); ?></div>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="dt-new-nh" id="new2">
                                    <div class="list-item-news">
                                        <?php foreach ($newsHot as $news): ?>
                                        <a href="<?php echo htmlspecialchars($news['LinkURL']); ?>" class="item-news d-flex a-center f-cambria">
                                            <div class="cat">[<?php echo htmlspecialchars($news['Category']); ?>]</div>
                                            <div class="title-news"><?php echo htmlspecialchars($news['Title']); ?></div>
                                            <div class="date-news hidden-1199"><?php echo date('d/m', strtotime($news['CreatedDate'])); ?></div>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="dt-new-nh" id="new3">
                                    <div class="list-item-news">
                                        <?php foreach ($newsEvent as $news): ?>
                                        <a href="<?php echo htmlspecialchars($news['LinkURL']); ?>" class="item-news d-flex a-center f-cambria">
                                            <div class="cat">[<?php echo htmlspecialchars($news['Category']); ?>]</div>
                                            <div class="title-news"><?php echo htmlspecialchars($news['Title']); ?></div>
                                            <div class="date-news hidden-1199"><?php echo date('d/m', strtotime($news['CreatedDate'])); ?></div>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="dt-new-nh" id="new4">
                                    <div class="list-item-news">
                                        <?php foreach ($newsUpdate as $news): ?>
                                        <a href="<?php echo htmlspecialchars($news['LinkURL']); ?>" class="item-news d-flex a-center f-cambria">
                                            <div class="cat">[<?php echo htmlspecialchars($news['Category']); ?>]</div>
                                            <div class="title-news"><?php echo htmlspecialchars($news['Title']); ?></div>
                                            <div class="date-news hidden-1199"><?php echo date('d/m', strtotime($news['CreatedDate'])); ?></div>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="new-home">
            <div class="title-frame t-center t-upper d-flex a-center j-center">
                <img src="assets/images/title/img-title3860.png" alt="">
                <div class="name-title vi">Fanpage</div>
                <img src="assets/images/title/img-title3860.png" style="transform: scaleX(-1);">
            </div>

            <div class="slide-new-info-new-home">
                <section class="final-section-new">
                    <div class="container">
                <div class="final-section-grid-new" id="social-links">
                    <div class="job-system-mini-new">
                        <div class="jobsystem-mini-wrapper">
                            <div class="bg-main-job-mini p-relative t-center">
                                <img src="assets/images/job/img-behind.png" class="img-job-behind-mini">
                                <div class="main-job-chienma-mini f-assassin t-upper t-center d-flex a-center j-center p-absolute">
                                    <a href="https://www.24h.com.vn/" target="_blank" class="it-job-cma-mini it-job-cma1-mini c-pointer p-relative">
                                        <img src="assets/images/job/img-hunter.png" class="img-cmald-mini">
                                        <div class="name-job-cma-mini d-flex a-center j-center p-absolute">FANPAGE</div>
                                    </a>

                                    <a href="https://www.24h.com.vn/" target="_blank" class="it-job-cma-mini it-job-cma2-mini c-pointer p-relative">
                                        <img src="assets/images/job/img-trader.png" class="img-cmald-mini">
                                        <div class="name-job-cma-mini d-flex a-center j-center p-absolute">NHÓM FB</div>
                                    </a>

                                    <a href="https://www.24h.com.vn/" target="_blank" class="it-job-cma-mini it-job-cma3-mini c-pointer p-relative">
                                        <img src="assets/images/job/img-thief.png" class="img-cmald-mini">
                                        <div class="name-job-cma-mini d-flex a-center j-center p-absolute">ZALO</div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

    </div>

    <div class="foot-frame footer-session d-flex a-center j-center">
    Trò chơi không mang mục đích kinh doanh, chúng tôi đam mê giải trí đơn thuần
    </div>

    <div class="nav-right">
        <div class="t-center">
            <img src="assets/images/icon-game.png" class="img-icongame" alt="">
        </div>
        <div class="name-game-nr f-utm_nyala t-center t-upper">Song Long Tranh Bá2</div>

        <div class="link-sp-topup t-center t-upper">
            <a href="ranking.php" class="hover-zoom t-upper t-center d-flex a-center j-center m-auto btn-orange">Xếp Hạng</a>
        </div>

        <!-- <div class="list-social-right p-absolute">
            <a target="_blank" href="https://www.facebook.com/srosonglong/" class="t-upper t-center d-flex a-center j-center m-auto">
                <img class="hover-zoom" src="assets/images/icons/fb.png" alt="">
            </a>
            <a target="_blank" href="https://discord.gg/vRzYDVcDvN" class="t-upper t-center d-flex a-center j-center m-auto">
                <img class="hover-zoom" src="assets/images/icons/discord.png" alt="">
            </a>
        </div> -->
        

        <span class="i-control text-center f-utm_cafeta i-control-open">
            <span class="i-txt"></span>
        </span>
    </div>

    <div class="popup" id="popup-job" style="display: none;">
        <a class="close-popup-full"></a>
        <div class="content-popup">
            <div class="wrapper-popup">
                <div class="inside-wp m-auto p-relative">
                    <div class="main-pop-job">
                        <div class="img-pop-job">
                            <img src="assets/images/job/img-pop1.jpg" alt="" class="">
                        </div>
                        <div class="info-pop-job f-calibri">
                            <div class="name-big1 f-cambriaB t-upper">HUNTER</div>
                            <div class="des-big1">Người bảo vệ thương nhân.</div>
                            <div class="line-pop-job t-center">
                                <img src="assets/images/popup/line.png" alt="">
                            </div>
                            <div class="name-big2 f-cambriaB">Gameplay</div>
                            <div class="des-big2">Mô tả chi tiết</div>
                        </div>
                    </div>
                </div>
                <a class="close-popup"></a>
            </div>
        </div>
    </div>

    <script type="text/javascript" src="assets/js/swiper-bundle.min.js"></script>
    <script type="text/javascript" src="assets/js/vendor.js"></script>
    <script type="text/javascript" src="assets/js/app.js"></script>

    <script>
        // Smooth scroll for anchor links
        $('a[href^="#"]').on('click', function(e) {
            var target = $(this.hash);
            if (target.length) {
                e.preventDefault();
                $('html, body').animate({
                    scrollTop: target.offset().top - 80
                }, 800);
            }
        });

        // News tabs
        $('.item-tab-new-nh').click(function() {
            let _id = $(this).attr("data-new");
            $('.item-tab-new-nh').removeClass('active');
            $(this).addClass('active');
            $('.dt-new-nh').removeClass('active');
            $('#new' + _id).addClass('active');
        });

        // News slider (using slick from vendor.js)
        if (typeof $.fn.slick !== 'undefined') {
            $('.slide-new-home').slick({
                infinite: true,
                dots: true,
                arrows: false,
                autoplay: true,
                autoplaySpeed: 3000
            });
        }

        // Gameplay Swiper
        var gamePlaySlide = new Swiper(".list-gpl", {
            autoHeight: false,
            slidesPerView: 2,
            spaceBetween: 10,
            mousewheel: false,
            navigation: {
                nextEl: ".next-slide-gpl",
                prevEl: ".prev-slide-gpl",
            },
            breakpoints: {
                768: {
                    slidesPerView: 3,
                    spaceBetween: 15,
                },
                1200: {
                    slidesPerView: 4,
                    spaceBetween: 20,
                },
                1600: {
                    slidesPerView: 5,
                    spaceBetween: 25,
                },
            },
        });

        // Job hover parallax effect
        window.addEventListener('DOMContentLoaded', function() {
            const parallaxElements = document.querySelectorAll('.it-job-cma');

            parallaxElements.forEach(function(element) {
                element.addEventListener('mouseenter', function() {
                    element.style.transition = 'transform 0.3s ease';
                });

                element.addEventListener('mouseleave', function() {
                    element.style.transition = 'none';
                });

                element.addEventListener('mousemove', function(e) {
                    const mouseX = e.clientX;
                    const mouseY = e.clientY;
                    const speed = parseFloat(element.getAttribute('data-speed'));
                    const width = window.innerWidth / 2;
                    const height = window.innerHeight / 2;
                    const offsetX = width - mouseX;
                    const offsetY = height - mouseY;
                    const translateX = offsetX / width * speed;
                    const translateY = offsetY / height * speed;
                    element.style.transform = `translate(${translateX}px, ${translateY}px)`;
                });
            });
        });

        // Job popup
        $(document).ready(function() {
            $("body").on("click", ".it-job-cma", function() {
                let _src = $(this).data("src");
                let _name = $(this).data("name");
                let _des1 = $(this).data("des1");
                let _des2 = $(this).data("des2");

                $("#popup-job .img-pop-job img").attr('src', _src);
                $("#popup-job .name-big1").html(_name);
                $("#popup-job .des-big1").html(_des1);
                $("#popup-job .des-big2").html(_des2);
                $("#popup-job").show();
            });

            $("body").on("click", ".close-popup, .close-popup-full", function() {
                $(this).parents(".popup").hide();
            });

            // Mobile menu toggle
            $('.i-control').click(function() {
                $('.nav-right').toggleClass('open');
                $(this).toggleClass('i-control-open');
            });

            // Hamburger menu
            $('#toggle-hambuger').change(function() {
                if($(this).is(':checked')) {
                    $('.navbar-content').addClass('active');
                } else {
                    $('.navbar-content').removeClass('active');
                }
            });
            
        });
    </script>
</body>
</html>
