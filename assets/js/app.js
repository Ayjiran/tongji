/**
 * 幻隐网站统计 - 前端主脚本 v4.0
 */
(function() {
    'use strict';

    var ctx = {};
    var charts = {};

    // ============================================================
    // Theme
    // ============================================================
    function getTheme() {
        var saved = localStorage.getItem('hys_theme');
        if (saved === 'light' || saved === 'dark') return saved;
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) return 'light';
        return 'dark';
    }
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('hys_theme', theme);
        // Update Chart.js if charts exist
        if (typeof Chart !== 'undefined') {
            var isDark = theme === 'dark';
            var textColor = isDark ? '#94a3b8' : '#64748b';
            var gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
            Chart.defaults.color = textColor;
            Chart.defaults.borderColor = gridColor;
            Chart.defaults.plugins.legend.labels.color = textColor;
            Object.keys(charts).forEach(function(k) {
                var c = charts[k];
                if (c && c.options) {
                    if (c.options.scales) {
                        ['x', 'y'].forEach(function(a) {
                            if (c.options.scales[a]) {
                                c.options.scales[a].ticks = c.options.scales[a].ticks || {};
                                c.options.scales[a].ticks.color = textColor;
                                c.options.scales[a].grid = c.options.scales[a].grid || {};
                                c.options.scales[a].grid.color = gridColor;
                            }
                        });
                    }
                    if (c.options.plugins && c.options.plugins.legend && c.options.plugins.legend.labels) {
                        c.options.plugins.legend.labels.color = textColor;
                    }
                    c.update();
                }
            });
        }
    }
    function toggleTheme() {
        var current = document.documentElement.getAttribute('data-theme') || getTheme();
        applyTheme(current === 'light' ? 'dark' : 'light');
    }

    // ============================================================
    // State
    // ============================================================
    var state = {
        siteId: '',
        startDate: '',
        endDate: ''
    };

    // ============================================================
    // API
    // ============================================================
    function apiGet(action, params) {
        var qs = new URLSearchParams({ action: action });
        for (var k in params) { if (params[k]) qs.append(k, params[k]); }
        return fetch('api/ajax.php?' + qs.toString(), { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .catch(function(e) { toast('网络请求失败', 'error'); throw e; });
    }

    function apiPost(action, data) {
        var fd = new FormData();
        fd.append('action', action);
        for (var k in data) { if (data[k] !== undefined && data[k] !== null) fd.append(k, data[k]); }
        return fetch('api/ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .catch(function(e) { toast('网络请求失败', 'error'); throw e; });
    }

    // ============================================================
    // Toast
    // ============================================================
    function toast(msg, type) {
        type = type || 'success';
        var el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.textContent = msg;
        document.body.appendChild(el);
        setTimeout(function() { el.style.opacity = '0'; el.style.transform = 'translateX(20px)'; }, 2500);
        setTimeout(function() { if (el.parentNode) el.parentNode.removeChild(el); }, 3000);
    }

    // ============================================================
    // Charts
    // ============================================================
    function getChartColors() {
        return ['#6366f1','#f59e0b','#10b981','#3b82f6','#ef4444','#8b5cf6','#ec4899','#06b6d4','#f97316','#84cc16','#14b8a6','#a855f7','#e11d48','#0ea5e9','#f43f5e'];
    }

    function destroyChart(id) {
        if (charts[id]) { charts[id].destroy(); delete charts[id]; }
    }

    function renderLineChart(id, labels, datasets) {
        destroyChart(id);
        var canvas = document.getElementById(id);
        if (!canvas) return;
        var isDark = (document.documentElement.getAttribute('data-theme') || getTheme()) === 'dark';
        var txt = isDark ? '#94a3b8' : '#64748b';
        var grid = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
        charts[id] = new Chart(canvas, {
            type: 'line',
            data: { labels: labels, datasets: datasets },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'top', labels: { usePointStyle: true, padding: 20, color: txt, font: { size: 12 } } } },
                scales: {
                    x: { ticks: { color: txt, maxTicksLimit: 15, font: { size: 11 } }, grid: { color: grid } },
                    y: { ticks: { color: txt, font: { size: 11 } }, grid: { color: grid }, beginAtZero: true }
                }
            }
        });
    }

    function renderDoughnut(id, labels, data, colors) {
        destroyChart(id);
        var canvas = document.getElementById(id);
        if (!canvas) return;
        charts[id] = new Chart(canvas, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: data, backgroundColor: colors || getChartColors(), borderWidth: 0 }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'right', labels: { padding: 16, usePointStyle: true, pointStyleWidth: 8, font: { size: 12 } } } }
            }
        });
    }

    function renderBar(id, labels, data, label) {
        destroyChart(id);
        var canvas = document.getElementById(id);
        if (!canvas) return;
        var isDark = (document.documentElement.getAttribute('data-theme') || getTheme()) === 'dark';
        var txt = isDark ? '#94a3b8' : '#64748b';
        var grid = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
        charts[id] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{ label: label || '', data: data, backgroundColor: '#6366f1', borderRadius: 6, borderSkipped: false }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: txt, font: { size: 11 } }, grid: { display: false } },
                    y: { ticks: { color: txt, font: { size: 11 } }, grid: { color: grid }, beginAtZero: true }
                }
            }
        });
    }

    // ============================================================
    // Utilities
    // ============================================================
    function formatNumber(n) { return n ? n.toLocaleString() : '0'; }
    function formatDate(d) { return d.toISOString().split('T')[0]; }
    function getDefaultDateRange() {
        var end = new Date();
        var start = new Date(); start.setDate(end.getDate() - 30);
        return { start: formatDate(start), end: formatDate(end) };
    }
    function copyText(text) {
        navigator.clipboard.writeText(text).then(function() { toast('代码已复制', 'success'); });
    }
    function exportCSV(params) {
        var qs = new URLSearchParams(params);
        window.location.href = 'api/ajax.php?' + qs.toString();
    }

    // ============================================================
    // Site selector
    // ============================================================
    function initSiteSelector() {
        var sel = document.getElementById('site-select');
        if (!sel) return;
        sel.addEventListener('change', function() {
            state.siteId = this.value;
            if (typeof window.loadDashboard === 'function') window.loadDashboard();
            if (typeof window.loadSiteStats === 'function') window.loadSiteStats();
        });
    }

    // ============================================================
    // Modal
    // ============================================================
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('active');
    }
    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.remove('active');
    }

    // ============================================================
    // Mobile menu
    // ============================================================
    function initMobileMenu() {
        var btn = document.getElementById('mobile-menu-btn');
        var sidebar = document.querySelector('.sidebar');

        // 创建遮罩层
        var overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);

        function openMenu() {
            sidebar.classList.add('open');
            overlay.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        function closeMenu() {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
            document.body.style.overflow = '';
        }

        if (btn) {
            btn.style.display = window.innerWidth <= 768 ? 'flex' : 'none';
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                if (sidebar.classList.contains('open')) {
                    closeMenu();
                } else {
                    openMenu();
                }
            });
        }

        // 点击遮罩关闭
        overlay.addEventListener('click', closeMenu);

        // ESC 关闭
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                closeMenu();
            }
        });

        // 点击菜单内链接自动关闭
        if (sidebar) {
            sidebar.addEventListener('click', function(e) {
                if (e.target.tagName === 'A' || e.target.closest('a')) {
                    setTimeout(closeMenu, 150);
                }
            });
        }

        window.addEventListener('resize', function() {
            if (btn) btn.style.display = window.innerWidth <= 768 ? 'flex' : 'none';
            if (window.innerWidth > 768) closeMenu();
        });
    }

    // ============================================================
    // Init
    // ============================================================
    function init() {
        applyTheme(getTheme());
        initSiteSelector();
        initMobileMenu();

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal-close') || e.target.closest('.modal-close')) {
                var overlay = e.target.closest('.modal-overlay');
                if (overlay) overlay.classList.remove('active');
            }
        });
        document.querySelectorAll('.modal-overlay').forEach(function(m) {
            m.addEventListener('click', function(e) {
                if (e.target === m) m.classList.remove('active');
            });
        });
    }

    document.addEventListener('DOMContentLoaded', init);

    // ============================================================
    // Expose HYS global
    // ============================================================
    window.HYS = {
        state: state,
        apiGet: apiGet,
        apiPost: apiPost,
        toast: toast,
        formatNumber: formatNumber,
        formatDate: formatDate,
        renderLineChart: renderLineChart,
        renderDoughnut: renderDoughnut,
        renderBar: renderBar,
        destroyChart: destroyChart,
        getChartColors: getChartColors,
        getDefaultDateRange: getDefaultDateRange,
        copyText: copyText,
        exportCSV: exportCSV,
        openModal: openModal,
        closeModal: closeModal,
        getTheme: getTheme,
        toggleTheme: toggleTheme,
        applyTheme: applyTheme
    };
})();
