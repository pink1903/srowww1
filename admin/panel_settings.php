<?php
/**
 * CMS Admin - Cài đặt panel (đặt lại thời gian chơi)
 */
require_once __DIR__ . '/auth_check.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cài đặt đặt lại giờ chơi - CMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_common.css">
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1><i class="fas fa-cog"></i> CMS Dashboard</h1>
                <p>Quản lý nội dung</p>
            </div>
            <ul class="nav-menu">
                <li><a href="cms/"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="slider.php"><i class="fas fa-images"></i> Slider (5 ảnh)</a></li>
                <li><a href="refine.php"><i class="fas fa-gem"></i> Công thức luyện hóa</a></li>
                <li><a href="panel_settings.php" class="active"><i class="fas fa-clock"></i> Cài đặt đặt lại giờ chơi</a></li>
                <li><a href="news.php"><i class="fas fa-newspaper"></i> Tin Bài</a></li>
                <li><a href="social.php"><i class="fas fa-share-alt"></i> Social Links</a></li>
                <li><a href="server_info.php"><i class="fas fa-server"></i> Thông Tin Server</a></li>
                <li><a href="weekly_events.php"><i class="fas fa-calendar-week"></i> Sự Kiện Trong Tuần</a></li>
                <li><a href="qrcode.php"><i class="fas fa-qrcode"></i> QR Code</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Lịch Sử Giao Dịch</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Quản Lý User</a></li>
                <li><a href="lucky_wheel.php"><i class="fas fa-dharmachakra"></i> Vòng Quay May Mắn</a></li>
                <li><a href="tichnap/index.php"><i class="fas fa-gift"></i> Mốc Nạp Tích Lũy</a></li>
            </ul>
        </aside>
        <main class="main-content">
            <div class="page-header">
                <h2><i class="fas fa-clock"></i> Cài đặt đặt lại thời gian chơi</h2>
                <p>Bật/tắt chức năng và giới hạn đặt lại thời gian chơi trên trang cá nhân (dashboard).</p>
            </div>
            <div class="alert alert-success" id="alertSuccess" style="display: none;"></div>
            <div class="alert alert-error" id="alertError" style="display: none;"></div>

            <div class="refine-card" style="background: #16213e; padding: 20px; border-radius: 10px; border: 1px solid #0f1624; margin-bottom: 20px;">
                <h6 style="color: #e8c088; margin-bottom: 15px;"><i class="fas fa-clock"></i> Đặt lại thời gian chơi</h6>
                <form id="form-panel">
                    <div class="form-group">
                        <label class="d-flex align-items-center">
                            <input type="checkbox" id="reset_playtime_enabled" value="1" style="margin-right: 10px;">
                            Bật chức năng đặt lại thời gian chơi
                        </label>
                        <small style="color: #87ceeb;">Tắt thì người chơi sẽ không thấy nút "Đặt lại thời gian chơi" trên dashboard.</small>
                    </div>
                    <div class="form-group">
                        <label>Số Silk trừ mỗi lần</label>
                        <input type="number" id="reset_playtime_silk" min="0" value="500" style="max-width:120px; padding: 6px 10px; border-radius: 5px; border: 1px solid #0f1624; background: rgba(0,0,0,0.3); color: #fff;">
                    </div>
                    <div class="form-group">
                        <label>Giới hạn mỗi ngày (số lần)</label>
                        <input type="number" id="reset_playtime_limit_per_day" min="0" value="1" style="max-width:120px; padding: 6px 10px; border-radius: 5px; border: 1px solid #0f1624; background: rgba(0,0,0,0.3); color: #fff;">
                        <small style="color: #87ceeb;">Mỗi tài khoản tối đa bao nhiêu lần đặt lại trong một ngày.</small>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Lưu</button>
                </form>
            </div>
        </main>
    </div>
    <script>
(function() {
    var api = '../api/cms/settings.php';
    function showToast(type, msg) {
        var el = type === 'success' ? document.getElementById('alertSuccess') : document.getElementById('alertError');
        var other = type === 'success' ? document.getElementById('alertError') : document.getElementById('alertSuccess');
        other.style.display = 'none';
        el.textContent = msg;
        el.style.display = 'block';
        setTimeout(function() { el.style.display = 'none'; }, 4000);
    }
    function load() {
        fetch(api).then(function(r) { return r.json(); }).then(function(res) {
            if (res.success) {
                document.getElementById('reset_playtime_enabled').checked = (res.reset_playtime_enabled | 0) === 1;
                document.getElementById('reset_playtime_silk').value = res.reset_playtime_silk != null ? res.reset_playtime_silk : 500;
                document.getElementById('reset_playtime_limit_per_day').value = res.reset_playtime_limit_per_day != null ? res.reset_playtime_limit_per_day : 1;
            }
        }).catch(function() {});
    }
    document.getElementById('form-panel').onsubmit = function(e) {
        e.preventDefault();
        var payload = {
            action: 'set_panel',
            reset_playtime_enabled: document.getElementById('reset_playtime_enabled').checked ? 1 : 0,
            reset_playtime_silk: parseInt(document.getElementById('reset_playtime_silk').value, 10) || 0,
            reset_playtime_limit_per_day: parseInt(document.getElementById('reset_playtime_limit_per_day').value, 10) || 0
        };
        fetch(api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.success) { showToast('success', 'Đã lưu cài đặt.'); } else showToast('error', res.error || 'Lỗi');
            })
            .catch(function() { showToast('error', 'Lỗi kết nối.'); });
    };
    load();
})();
    </script>
</body>
</html>
