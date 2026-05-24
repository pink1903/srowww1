<?php
/**
 * CMS Admin - Công thức luyện hóa dung hợp
 */
require_once __DIR__ . '/auth_check.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Công thức luyện hóa - CMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_common.css">
    <style>
        .refine-input-row { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; flex-wrap: wrap; }
        .refine-input-row input[type="text"] { flex: 1; min-width: 180px; }
        .refine-input-row input[type="number"] { width: 60px; }
        .refine-card { background: #16213e; padding: 20px; border-radius: 10px; border: 1px solid #0f1624; margin-bottom: 20px; }
        .refine-list table { width: 100%; border-collapse: collapse; color: #fff; }
        .refine-list th, .refine-list td { padding: 10px; text-align: left; border-bottom: 1px solid #0f1624; }
        .refine-list th { color: #e8c088; }
        .btn-del-refine { background: rgba(200,80,80,0.3); color: #ff9999; border: none; padding: 6px 12px; border-radius: 5px; cursor: pointer; }
        .btn-del-refine:hover { background: rgba(200,80,80,0.5); }
    </style>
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
                <li><a href="refine.php" class="active"><i class="fas fa-gem"></i> Công thức luyện hóa</a></li>
                <li><a href="panel_settings.php"><i class="fas fa-clock"></i> Cài đặt đặt lại giờ chơi</a></li>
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
                <h2><i class="fas fa-gem"></i> Công thức luyện hóa dung hợp</h2>
                <p>Thiết lập công thức: tên, loại (2–10 item), mỗi item CodeName + số lượng + yêu cầu cường hóa (+)</p>
            </div>
            <div class="alert alert-success" id="alertSuccess" style="display: none;"></div>
            <div class="alert alert-error" id="alertError" style="display: none;"></div>

            <div class="refine-card">
                <h6 style="color: #e8c088; margin-bottom: 15px;"><i class="fas fa-plus-circle"></i> Thêm công thức</h6>
                <form id="form-refine">
                    <div class="form-group">
                        <label>Tên công thức</label>
                        <input type="text" id="refine-name" placeholder="Ví dụ: Thời trang cánh cấp 1" style="max-width:400px;">
                    </div>
                    <div class="form-group">
                        <label>Loại công thức (số item đầu vào)</label>
                        <select id="refine-type" class="refine-select">
                            <?php for ($i = 2; $i <= 10; $i++) echo '<option value="' . $i . '">' . $i . ' item</option>'; ?>
                        </select>
                    </div>
                    <div id="refine-inputs-container"></div>
                    <div class="form-group">
                        <label>Item đầu ra (CodeName)</label>
                        <input type="text" id="refine-output" placeholder="ITEM_CANH_CAP1" style="max-width:400px;">
                    </div>
                    <div class="form-group">
                        <label>Tỉ lệ % thành công (0–100)</label>
                        <input type="number" id="refine-success-rate" min="0" max="100" value="100" style="max-width:100px;">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Thêm</button>
                </form>
            </div>

            <div class="refine-card">
                <h6 style="color: #e8c088; margin-bottom: 15px;"><i class="fas fa-list"></i> Danh sách công thức</h6>
                <div id="refine-list" class="refine-list">Đang tải...</div>
            </div>
        </main>
    </div>
    <script>
(function() {
    var api = '../api/cms/refine.php';
    function showToast(type, msg) {
        var el = type === 'success' ? document.getElementById('alertSuccess') : document.getElementById('alertError');
        var other = type === 'success' ? document.getElementById('alertError') : document.getElementById('alertSuccess');
        other.style.display = 'none';
        el.textContent = msg;
        el.style.display = 'block';
        setTimeout(function() { el.style.display = 'none'; }, 4000);
    }
    function renderInputRows(n) {
        n = Math.min(10, Math.max(2, parseInt(n, 10) || 2));
        var container = document.getElementById('refine-inputs-container');
        container.innerHTML = '<label class="d-block mb-2">Item đầu vào (CodeName, số lượng, yêu cầu +)</label>';
        for (var i = 0; i < n; i++) {
            var row = document.createElement('div');
            row.className = 'refine-input-row';
            var optHtml = '';
            for (var o = 0; o <= 10; o++) optHtml += '<option value="' + o + '">+' + o + '</option>';
            row.innerHTML = '<span style="color:#87ceeb;">Item ' + (i+1) + '</span>' +
                '<input type="text" placeholder="CODE_NAME" data-idx="' + i + '" data-field="codename">' +
                '<input type="number" min="1" max="99" value="1" data-idx="' + i + '" data-field="quantity" title="Số lượng">' +
                '<select data-idx="' + i + '" data-field="require_opt_level" title="Yêu cầu +"><option value="0">+0</option>' + optHtml + '</select>';
            container.appendChild(row);
        }
    }
    document.getElementById('refine-type').addEventListener('change', function() { renderInputRows(this.value); });
    renderInputRows(document.getElementById('refine-type').value);

    function loadList() {
        document.getElementById('refine-list').innerHTML = 'Đang tải...';
        fetch(api).then(function(r) { return r.json(); }).then(function(res) {
            if (!res.success) {
                document.getElementById('refine-list').innerHTML = '<p style="color:#ff9999;">' + (res.error || 'Lỗi') + '</p>';
                return;
            }
            var items = res.data || [];
            if (items.length === 0) {
                document.getElementById('refine-list').innerHTML = '<p style="color:#87ceeb;">Chưa có công thức.</p>';
                return;
            }
            var html = '<table><thead><tr><th>#</th><th>Tên</th><th>Loại</th><th>% Thành công</th><th>Yêu cầu</th><th>Kết quả</th><th></th></tr></thead><tbody>';
            items.forEach(function(it) {
                var name = (it.Name || '').replace(/</g,'&lt;') || '—';
                var nc = it.input_count || 0;
                var rate = (it.SuccessRate != null) ? (it.SuccessRate|0) : 100;
                var req = (it.inputs || []).map(function(inp) {
                    var s = (inp.quantity || 1) + 'x ' + (inp.codename || '').replace(/</g,'&lt;');
                    if ((inp.require_opt_level|0) > 0) s += ' +' + inp.require_opt_level;
                    return s;
                }).join(', ');
                html += '<tr><td>' + (it.Id||'') + '</td><td>' + name + '</td><td>' + nc + ' item</td><td>' + rate + '%</td><td><small>' + req + '</small></td><td><code>' + (it.OutputCodeName||'').replace(/</g,'&lt;') + '</code></td><td><button type="button" class="btn-del-refine" data-id="' + (it.Id||'') + '">Xóa</button></td></tr>';
            });
            html += '</tbody></table>';
            document.getElementById('refine-list').innerHTML = html;
            document.querySelectorAll('.btn-del-refine').forEach(function(btn) {
                btn.onclick = function() {
                    if (!confirm('Xóa công thức này?')) return;
                    fetch(api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', id: this.getAttribute('data-id') }) }).then(function(r) { return r.json(); }).then(function(data) {
                        if (data.success) { loadList(); showToast('success', 'Đã xóa.'); } else showToast('error', data.error || 'Lỗi');
                    });
                };
            });
        }).catch(function() { document.getElementById('refine-list').innerHTML = '<p style="color:#ff9999;">Lỗi kết nối.</p>'; });
    }
    document.getElementById('form-refine').onsubmit = function(e) {
        e.preventDefault();
        var name = document.getElementById('refine-name').value.trim();
        var output = document.getElementById('refine-output').value.trim();
        var n = parseInt(document.getElementById('refine-type').value, 10);
        var inputs = [];
        for (var i = 0; i < n; i++) {
            var codenameEl = document.querySelector('input[data-idx="' + i + '"][data-field="codename"]');
            var qtyEl = document.querySelector('input[data-idx="' + i + '"][data-field="quantity"]');
            var optEl = document.querySelector('select[data-idx="' + i + '"][data-field="require_opt_level"]');
            var codename = codenameEl ? codenameEl.value.trim() : '';
            var qty = parseInt(qtyEl ? qtyEl.value : 1, 10) || 1;
            var opt = parseInt(optEl ? optEl.value : 0, 10) || 0;
            if (codename) inputs.push({ codename: codename, quantity: qty, require_opt_level: opt });
        }
        if (inputs.length < 2) { showToast('error', 'Vui lòng nhập ít nhất 2 item đầu vào.'); return; }
        if (!output) { showToast('error', 'Vui lòng nhập Item đầu ra.'); return; }
        var successRate = Math.min(100, Math.max(0, parseInt(document.getElementById('refine-success-rate').value, 10) || 100));
        fetch(api, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'add', name: name, output_codename: output, inputs: inputs, success_rate: successRate })
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (res.success) {
                document.getElementById('refine-name').value = '';
                document.getElementById('refine-output').value = '';
                renderInputRows(n);
                loadList();
                showToast('success', 'Đã thêm công thức.');
            } else showToast('error', res.error || 'Lỗi');
        }).catch(function() { showToast('error', 'Lỗi kết nối.'); });
    };
    loadList();
})();
    </script>
</body>
</html>
