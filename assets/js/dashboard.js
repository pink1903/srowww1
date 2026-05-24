(function() {
    "use strict";
    var API_BASE = (window.DASHBOARD_CONFIG && window.DASHBOARD_CONFIG.api_base) ? window.DASHBOARD_CONFIG.api_base : "";

    function showModalIfNeeded() {
        var modal = document.getElementById("changePasswordModal");
        if (modal && window.DASHBOARD_CONFIG && window.DASHBOARD_CONFIG.show_password_modal) {
            modal.style.display = "flex";
        }
    }

    function closePasswordModal() {
        var modal = document.getElementById("changePasswordModal");
        if (modal) modal.style.display = "none";
        var form = document.querySelector(".password-form");
        if (form) form.reset();
        setTimeout(function() {
            var alerts = document.querySelectorAll(".alert");
            for (var i = 0; i < alerts.length; i++) alerts[i].remove();
        }, 100);
    }

    function toggleSidebar() {
        var sidebar = document.getElementById("dashboardSidebar");
        if (sidebar) sidebar.classList.toggle("open");
    }

    function showToast(a, b) {
        var message, isSuccess;
        if (b === true || b === false) {
            message = a;
            isSuccess = b;
        } else {
            message = b;
            isSuccess = (a === "success");
        }
        var toast = document.getElementById("resetPlayTimeToast");
        if (toast) toast.remove();
        toast = document.createElement("div");
        toast.id = "resetPlayTimeToast";
        toast.className = "toast-notification" + (isSuccess ? "" : " toast-error");
        var msgEsc = String(message || "").replace(/</g, "&lt;");
        toast.innerHTML = "<i class=\"fas " + (isSuccess ? "fa-check-circle" : "fa-exclamation-circle") + "\"></i><span>" + msgEsc + "</span>";
        toast.style.background = isSuccess ? "rgba(40, 167, 69, 0.95)" : "rgba(220, 53, 69, 0.95)";
        document.body.appendChild(toast);
        setTimeout(function() {
            toast.style.animation = "slideInRight 0.3s ease-out reverse";
            setTimeout(function() { toast.remove(); }, 300);
        }, 3500);
    }

    function run() {
        showModalIfNeeded();

        if (document.getElementById("successToast")) {
            setTimeout(function() { closePasswordModal(); }, 2000);
            setTimeout(function() {
                var toast = document.getElementById("successToast");
                if (toast) {
                    toast.style.animation = "slideInRight 0.3s ease-out reverse";
                    setTimeout(function() { toast.remove(); }, 300);
                }
            }, 3000);
        }

        var modal = document.getElementById("changePasswordModal");
        if (modal) {
            modal.addEventListener("click", function(e) {
                if (e.target === this) closePasswordModal();
            });
        }

        document.addEventListener("keydown", function(e) {
            if (e.key === "Escape") closePasswordModal();
        });

        var menuToggle = document.querySelector(".menu-toggle");
        if (menuToggle) menuToggle.addEventListener("click", toggleSidebar);

        document.addEventListener("click", function(e) {
            var sidebar = document.getElementById("dashboardSidebar");
            var menuToggleEl = document.querySelector(".menu-toggle");
            if (window.innerWidth <= 768 && sidebar && menuToggleEl && !sidebar.contains(e.target) && !menuToggleEl.contains(e.target)) {
                sidebar.classList.remove("open");
            }
        });

        var resetPlayTimeBtn = document.getElementById("resetPlayTimeBtn");
        if (resetPlayTimeBtn) {
            resetPlayTimeBtn.addEventListener("click", function(e) {
                e.preventDefault();
                var silk = this.getAttribute("data-silk") || "500";
                var limit = this.getAttribute("data-limit") || "1";
                var msg = "Đặt lại thời gian chơi?\n\n- Phí: " + silk + " Silk\n- Tối đa " + limit + " lần mỗi ngày\n- Tất cả nhân vật phải offline (thoát game trước).";
                if (!confirm(msg)) return;
                var btn = this;
                btn.style.pointerEvents = "none";
                var h3 = btn.querySelector(".action-text h3");
                if (h3) h3.textContent = "Đang xử lý...";
                fetch(API_BASE + "api/reset_playtime.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json", "X-Requested-With": "XMLHttpRequest" },
                    body: JSON.stringify({})
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        showToast(data.message || "Đặt lại thời gian chơi thành công!", true);
                        if (typeof data.silk_remaining !== "undefined") {
                            var silkEl = document.querySelector(".stats-grid .stat-card:nth-child(3) .value");
                            if (silkEl) silkEl.textContent = parseInt(data.silk_remaining, 10).toLocaleString();
                        }
                        setTimeout(function() { location.reload(); }, 1500);
                    } else {
                        showToast(data.message || "Thất bại.", false);
                    }
                })
                .catch(function() {
                    showToast("Lỗi kết nối. Vui lòng thử lại.", false);
                })
                .finally(function() {
                    btn.style.pointerEvents = "";
                    if (h3) h3.textContent = "Đặt Lại Thời Gian Chơi";
                });
            });
        }

        var refineLoadBtn = document.getElementById("refineLoadBags");
        if (refineLoadBtn) {
            var refineCharId = 0;
            var refineSelected = [];
            var refineRecipes = [];
            var refineRequiredCount = 0;
            var refineRecipesByType = {};

            var defaultIconRefine = "images/equipment/icon_default.PNG";
            function renderRefineBags(bag1, bag2, bag3) {
                function slotHtml(item) {
                    var name = (item.name || item.codeName || "");
                    var opt = item.optLevel || 0;
                    var title = name + (opt ? " +" + opt : "");
                    var code = (item.codeName || "").replace(/"/g, "&quot;");
                    var t = title.replace(/"/g, "&quot;");
                    var icon = (item.icon || defaultIconRefine).replace(/"/g, "&quot;");
                    var defEsc = defaultIconRefine.replace(/'/g, "\\'");
                    return "<div class=\"refine-slot\" data-slot=\"" + item.slot + "\" data-codename=\"" + code + "\" data-opt=\"" + opt + "\" title=\"" + t + "\"><img src=\"" + icon + "\" alt=\"\" onerror=\"this.src='" + defEsc + "'\"></div>";
                }
                var bag1El = document.getElementById("refineBag1");
                var bag2El = document.getElementById("refineBag2");
                var bag3El = document.getElementById("refineBag3");
                if (bag1El) bag1El.innerHTML = (bag1 || []).map(slotHtml).join("");
                if (bag2El) bag2El.innerHTML = (bag2 || []).map(slotHtml).join("");
                if (bag3El) bag3El.innerHTML = (bag3 || []).map(slotHtml).join("");
                refineSelected = [];
                var required = refineRequiredCount || 2;
                document.querySelectorAll(".refine-slot").forEach(function(el) {
                    el.addEventListener("click", function() {
                        var slot = parseInt(this.getAttribute("data-slot"), 10);
                        var idx = refineSelected.indexOf(slot);
                        if (idx >= 0) {
                            refineSelected.splice(idx, 1);
                            this.classList.remove("selected");
                        } else if (refineSelected.length < required) {
                            refineSelected.push(slot);
                            this.classList.add("selected");
                        }
                        var doBtn = document.getElementById("refineDoBtn");
                        if (doBtn) doBtn.disabled = refineSelected.length !== required;
                        var chosen = document.getElementById("refineChosen");
                        if (chosen) {
                            chosen.textContent = refineSelected.length === required ? "Đã chọn " + required + " slot. Bấm Luyện hóa." : (refineSelected.length ? "Đã chọn " + refineSelected.length + "/" + required : "Chọn " + required + " item từ túi đồ.");
                        }
                        var resEl = document.getElementById("refineResult");
                        if (resEl) resEl.innerHTML = "";
                    });
                });
                var doBtn = document.getElementById("refineDoBtn");
                if (doBtn) doBtn.disabled = true;
                var chosen = document.getElementById("refineChosen");
                if (chosen) chosen.textContent = "Chọn " + required + " item từ túi đồ theo yêu cầu.";
            }

            fetch(API_BASE + "api/refine_recipes.php", { credentials: "same-origin" })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    refineRecipes = (d.data || []) || [];
                    var reqDiv = document.getElementById("refineRequirements");
                    var listEl = document.getElementById("refineRequirementsList");
                    if (d.success === false && d.error) {
                        if (reqDiv) reqDiv.style.display = "block";
                        if (listEl) listEl.innerHTML = "<p class=\"refine-msg error\">Không tải được công thức: " + String(d.error).replace(/</g, "&lt;") + "</p>";
                    } else {
                        if (listEl) listEl.innerHTML = "";
                        if (refineRecipes.length === 0 && listEl) {
                            listEl.innerHTML = "<p class=\"refine-msg\">Chưa có công thức. Vào Admin → Công thức luyện hóa để thêm.</p>";
                        }
                    }
                    var typeSelect = document.getElementById("refineTypeSelect");
                    if (typeSelect) {
                        for (var n = 2; n <= 10; n++) {
                            var opt = document.createElement("option");
                            opt.value = n;
                            opt.textContent = n + " item";
                            typeSelect.appendChild(opt);
                        }
                        if (reqDiv) reqDiv.style.display = "block";
                    }
                    refineRecipesByType = {};
                    refineRecipes.forEach(function(r) {
                        var n = parseInt(r.input_count, 10) || 0;
                        if (!refineRecipesByType[n]) refineRecipesByType[n] = [];
                        refineRecipesByType[n].push(r);
                    });
                })
                .catch(function() {
                    var reqDiv = document.getElementById("refineRequirements");
                    var listEl = document.getElementById("refineRequirementsList");
                    if (reqDiv) reqDiv.style.display = "block";
                    if (listEl) listEl.innerHTML = "<p class=\"refine-msg error\">Không tải được danh sách công thức. Kiểm tra đường dẫn API hoặc kết nối Filter DB.</p>";
                });

            var typeSelect = document.getElementById("refineTypeSelect");
            if (typeSelect) {
                typeSelect.addEventListener("change", function() {
                    var val = this.value;
                    var reqDiv = document.getElementById("refineRequirements");
                    var listEl = document.getElementById("refineRequirementsList");
                    refineRequiredCount = parseInt(val, 10) || 0;
                    if (!val || refineRequiredCount < 2) {
                        if (reqDiv) reqDiv.style.display = "none";
                        var lb = document.getElementById("refineLoadBags");
                        if (lb) lb.disabled = true;
                        var bc = document.getElementById("refineBagsContainer");
                        if (bc) bc.style.display = "none";
                        return;
                    }
                    var lb = document.getElementById("refineLoadBags");
                    if (lb) lb.disabled = false;
                    var recipes = refineRecipesByType[refineRequiredCount] || [];
                    var defaultIcon = "images/equipment/icon_default.PNG";
                    function esc(s) {
                        return (s + "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/"/g, "&quot;");
                    }
                    var codenames = [];
                    recipes.forEach(function(rec) {
                        (rec.inputs || []).forEach(function(inp) {
                            if (inp.codename) codenames.push(inp.codename);
                        });
                        if (rec.OutputCodeName) codenames.push(rec.OutputCodeName);
                    });
                    codenames = codenames.filter(function(c, i, a) { return a.indexOf(c) === i; });
                    function renderCards(iconMap) {
                        iconMap = iconMap || {};
                        if (listEl) listEl.innerHTML = "";
                        recipes.forEach(function(rec) {
                            var card = document.createElement("div");
                            card.className = "refine-recipe-card";
                            var title = (rec.Name || rec.name || "Công thức #" + rec.Id) + " (" + (rec.input_count || refineRequiredCount) + " item)";
                            card.innerHTML = "<div class=\"refine-recipe-title\">" + esc(title) + "</div>";
                            var row = document.createElement("div");
                            row.className = "refine-req-items";
                            (rec.inputs || []).forEach(function(inp) {
                                var code = inp.codename || "";
                                var info = iconMap[code] || {};
                                var icon = (info.icon || inp.icon || defaultIcon).replace(/"/g, "&quot;");
                                var label = (info.name || inp.name || code) + " x" + (inp.quantity || 1) + (inp.require_opt_level ? " +" + inp.require_opt_level : "");
                                var item = document.createElement("div");
                                item.className = "refine-req-item";
                                var defEsc = defaultIcon.replace(/'/g, "\\'");
                                item.innerHTML = "<img src=\"" + icon + "\" alt=\"\" onerror=\"this.src='" + defEsc + "'\"><span class=\"ql-req-text\">" + esc(label) + "</span>";
                                row.appendChild(item);
                            });
                            var arr = document.createElement("span");
                            arr.className = "refine-req-arrow";
                            arr.style.cssText = "color:#8b949e;margin:0 4px;";
                            arr.textContent = "→";
                            row.appendChild(arr);
                            var outCode = rec.OutputCodeName || "";
                            var outInfo = iconMap[outCode] || {};
                            var outIcon = (outInfo.icon || rec.output_icon || defaultIcon).replace(/"/g, "&quot;");
                            var outName = outInfo.name || rec.output_name || outCode;
                            var outDiv = document.createElement("div");
                            outDiv.className = "refine-req-output";
                            outDiv.innerHTML = "<img src=\"" + outIcon + "\" alt=\"\" onerror=\"this.src='" + defaultIcon.replace(/'/g, "\\'") + "'\"><span class=\"ql-req-text\">" + esc(outName) + "</span>";
                            row.appendChild(outDiv);
                            card.appendChild(row);
                            listEl.appendChild(card);
                        });
                        if (reqDiv) reqDiv.style.display = recipes.length ? "block" : "none";
                    }
                    if (listEl) listEl.innerHTML = "<span class=\"refine-msg\">Đang tải icon...</span>";
                    if (reqDiv) reqDiv.style.display = "block";
                    if (codenames.length === 0) {
                        renderCards({});
                        var bc = document.getElementById("refineBagsContainer");
                        if (bc) bc.style.display = "none";
                        return;
                    }
                    fetch(API_BASE + "api/refine_item_icons.php?codenames=" + encodeURIComponent(codenames.join(",")), { credentials: "same-origin" })
                        .then(function(r) { return r.json(); })
                        .then(function(d) { renderCards(d.icons || {}); })
                        .catch(function() { renderCards({}); })
                        .finally(function() {
                            var bc = document.getElementById("refineBagsContainer");
                            if (bc) bc.style.display = "none";
                        });
                });
            }

            var loadBagsBtn = document.getElementById("refineLoadBags");
            if (loadBagsBtn) {
                loadBagsBtn.addEventListener("click", function() {
                    var charId = document.getElementById("refineCharSelect").value;
                    if (!charId) { showToast("error", "Chọn nhân vật trước."); return; }
                    if (!refineRequiredCount) { showToast("error", "Chọn loại công thức trước."); return; }
                    refineCharId = parseInt(charId, 10);
                    var btn = this;
                    btn.disabled = true;
                    var resEl = document.getElementById("refineResult");
                    if (resEl) resEl.innerHTML = "";
                    fetch(API_BASE + "api/refine_bags.php?char_id=" + encodeURIComponent(refineCharId), { credentials: "same-origin" })
                        .then(function(r) { return r.json(); })
                        .then(function(d) {
                            if (d.success) {
                                var bc = document.getElementById("refineBagsContainer");
                                if (bc) bc.style.display = "block";
                                renderRefineBags(d.bag1, d.bag2, d.bag3);
                            } else {
                                showToast("error", d.error || "Lỗi tải túi đồ.");
                            }
                        })
                        .catch(function() { showToast("error", "Lỗi kết nối."); })
                        .finally(function() { btn.disabled = false; });
                });
            }

            var doBtn = document.getElementById("refineDoBtn");
            if (doBtn) {
                doBtn.addEventListener("click", function() {
                    if (refineSelected.length !== refineRequiredCount || !refineCharId || refineRequiredCount < 2) return;
                    var btn = this;
                    btn.disabled = true;
                    var resEl = document.getElementById("refineResult");
                    if (resEl) resEl.innerHTML = "<span class=\"refine-msg\">Đang xử lý...</span>";
                    fetch(API_BASE + "api/refine_do.php", {
                        method: "POST",
                        credentials: "same-origin",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({ char_id: refineCharId, slots: refineSelected, input_count: refineRequiredCount })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        var resEl = document.getElementById("refineResult");
                        if (resEl) {
                            var msg = (d.message || d.error || "").replace(/</g, "&lt;");
                            resEl.innerHTML = "<span class=\"refine-msg " + (d.success ? "success" : "error") + "\">" + msg + "</span>";
                        }
                        if (d.success) {
                            showToast("success", d.message);
                            refineSelected = [];
                            document.querySelectorAll(".refine-slot.selected").forEach(function(el) { el.classList.remove("selected"); });
                            var chosen = document.getElementById("refineChosen");
                            if (chosen) chosen.textContent = "Chọn " + refineRequiredCount + " item từ túi đồ theo yêu cầu.";
                            if (refineCharId) {
                                fetch(API_BASE + "api/refine_bags.php?char_id=" + encodeURIComponent(refineCharId), { credentials: "same-origin" })
                                    .then(function(r) { return r.json(); })
                                    .then(function(bagData) {
                                        if (bagData.success) {
                                            renderRefineBags(bagData.bag1, bagData.bag2, bagData.bag3);
                                        }
                                    })
                                    .catch(function() {});
                            }
                        }
                    })
                    .catch(function() {
                        var resEl = document.getElementById("refineResult");
                        if (resEl) resEl.innerHTML = "<span class=\"refine-msg error\">Lỗi kết nối.</span>";
                        showToast("error", "Lỗi kết nối.");
                    })
                    .finally(function() { btn.disabled = false; });
                });
            }
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", run);
    } else {
        run();
    }
})();
