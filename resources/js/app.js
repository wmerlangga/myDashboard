import 'flowbite';
import { Datepicker } from 'flowbite-datepicker';
import Echo from 'laravel-echo';

window.Pusher = require('pusher-js');

document.addEventListener('DOMContentLoaded', function () {
    /* ================= Dark mode (1 icon gonta-ganti) ================= */
    var themeToggleDarkIcon = document.getElementById('theme-toggle-dark-icon');
    var themeToggleLightIcon = document.getElementById('theme-toggle-light-icon');

    if (themeToggleDarkIcon && themeToggleLightIcon) {
        if (
            localStorage.getItem('color-theme') === 'dark' ||
            (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)
        ) {
            themeToggleLightIcon.classList.remove('hidden');
        } else {
            themeToggleDarkIcon.classList.remove('hidden');
        }

        var themeToggleBtn = document.getElementById('theme-toggle');
        themeToggleBtn.addEventListener('click', function () {
            themeToggleDarkIcon.classList.toggle('hidden');
            themeToggleLightIcon.classList.toggle('hidden');

            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        });
    }

    /* ================= Datepicker (Flowbite) ================= */
    document.querySelectorAll('[datepicker]').forEach(function (el) {
        new Datepicker(el, {
            autohide: true,
            format: el.getAttribute('datepicker-format') || 'yyyy-mm-dd',
        });
    });

    /* ================= Sidebar toggle (mobile + desktop) ================= */
    (function () {
        var sidebar = document.getElementById('app-sidebar');
        var mainContent = document.getElementById('main-content');
        var toggleBtn = document.getElementById('sidebar-toggle-btn');

        if (!sidebar || !mainContent || !toggleBtn) {
            return;
        }

        var isDesktop = function () {
            return window.innerWidth >= 640; // breakpoint 'sm' Tailwind
        };

        function applyState(open) {
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                if (isDesktop()) {
                    mainContent.classList.add('sm:ml-64');
                }
            } else {
                sidebar.classList.add('-translate-x-full');
                mainContent.classList.remove('sm:ml-64');
            }
        }

        var saved = localStorage.getItem('sidebar-open');
        var initialOpen = saved !== null ? saved === 'true' : isDesktop();
        applyState(initialOpen);

        toggleBtn.addEventListener('click', function () {
            var currentlyOpen = !sidebar.classList.contains('-translate-x-full');
            var next = !currentlyOpen;
            applyState(next);
            localStorage.setItem('sidebar-open', next ? 'true' : 'false');
        });

        // Di mobile, klik di luar sidebar otomatis nutup
        document.addEventListener('click', function (e) {
            if (isDesktop()) return;
            var open = !sidebar.classList.contains('-translate-x-full');
            if (open && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                applyState(false);
                localStorage.setItem('sidebar-open', 'false');
            }
        });
    })();

    /* ================= Tabel: search + sort (mirip DataTable, ringan) ================= */

    // Search: <input data-table-search="ID-tabel">, filter baris <tbody><tr> berdasarkan teks
    document.querySelectorAll('[data-table-search]').forEach(function (input) {
        var table = document.getElementById(input.getAttribute('data-table-search'));
        if (!table) return;

        input.addEventListener('input', function () {
            var keyword = input.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.indexOf(keyword) === -1 ? 'none' : '';
            });
        });
    });

    // Sort: <th data-sort> di dalam <table>, klik buat sort naik/turun berdasar kolom itu
    document.querySelectorAll('table').forEach(function (table) {
        var headers = table.querySelectorAll('thead th[data-sort]');
        if (!headers.length) return;

        headers.forEach(function (th, columnIndex) {
            th.style.cursor = 'pointer';
            th.dataset.sortDir = '';

            th.addEventListener('click', function () {
                var tbody = table.querySelector('tbody');
                var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));

                // reset arah sort header lain
                headers.forEach(function (other) {
                    if (other !== th) other.dataset.sortDir = '';
                });

                var dir = th.dataset.sortDir === 'asc' ? 'desc' : 'asc';
                th.dataset.sortDir = dir;

                rows.sort(function (a, b) {
                    var aText = (a.children[columnIndex] ? a.children[columnIndex].textContent : '').trim().toLowerCase();
                    var bText = (b.children[columnIndex] ? b.children[columnIndex].textContent : '').trim().toLowerCase();

                    var aNum = parseFloat(aText);
                    var bNum = parseFloat(bText);
                    var cmp;

                    if (!isNaN(aNum) && !isNaN(bNum) && aText === String(aNum) && bText === String(bNum)) {
                        cmp = aNum - bNum;
                    } else {
                        cmp = aText.localeCompare(bText);
                    }

                    return dir === 'asc' ? cmp : -cmp;
                });

                rows.forEach(function (row) {
                    tbody.appendChild(row);
                });
            });
        });
    });

    /* ================= Page loading indicator (top progress bar) ================= */
    (function () {
        var bar = document.getElementById('page-loading-bar');
        if (!bar) return;

        function start() {
            bar.style.transition = 'none';
            bar.style.width = '0%';
            bar.style.opacity = '1';
            // force reflow biar transition berikutnya kepakai
            void bar.offsetWidth;
            bar.style.transition = 'width 4s cubic-bezier(0.1, 0.5, 0.1, 1)';
            bar.style.width = '90%';
        }

        // Munculin progress bar pas mau pindah halaman (klik link biasa / submit form biasa)
        document.addEventListener('click', function (e) {
            var link = e.target.closest('a[href]');
            if (!link) return;
            if (link.target === '_blank' || link.hasAttribute('download')) return;
            if (link.getAttribute('href').startsWith('#')) return;
            if (e.defaultPrevented) return; // link ini di-handle manual (JS), bukan navigasi beneran
            start();
        });

        document.addEventListener('submit', function (e) {
            // Form yang submit-nya di-handle manual (mis. fetch/AJAX) akan panggil
            // e.preventDefault() di listener form itu sendiri, dan itu jalan DULUAN
            // (target phase) sebelum event ini nyampe ke document (bubbling phase).
            // Jadi kalau defaultPrevented udah true di sini, form itu gak akan pernah
            // pindah halaman -> jangan disable tombolnya / munculin progress bar,
            // soalnya gak akan pernah ada yang "menyelesaikan" loading itu (makanya
            // kemarin tombol kirim chat nyangkut nge-spin terus).
            if (e.defaultPrevented) return;

            start();

            var form = e.target;
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.dataset.originalHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' + submitBtn.innerHTML;
            }
        });
    })();

    /* ================= Live Chat (Laravel Echo + Soketi) ================= */
    (function () {
        var userMeta = document.querySelector('meta[name="user-id"]');
        if (!userMeta || !userMeta.content) {
            return; // gak login, gak perlu konek Echo
        }

        // wsHost ikut host yang beneran dipakai browser (localhost ATAU IP LAN),
        // bukan hardcode dari .env -- biar tetep konek walau diakses dari device lain di jaringan.
        var wsHost = (document.querySelector('meta[name="ws-host"]') || {}).content || window.location.hostname;
        var wsPort = (document.querySelector('meta[name="ws-port"]') || {}).content || process.env.MIX_PUSHER_PORT;
        var isHttps = window.location.protocol === 'https:';

        window.Echo = new Echo({
            broadcaster: 'pusher',
            key: process.env.MIX_PUSHER_APP_KEY,
            cluster: process.env.MIX_PUSHER_APP_CLUSTER || 'mt1',
            wsHost: wsHost,
            wsPort: wsPort,
            wssPort: wsPort,
            forceTLS: isHttps,
            disableStats: true,
            enabledTransports: ['ws', 'wss'],
            auth: {
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            },
        });

        window.Echo.private('App.Models.User.' + userMeta.content)
            .listen('.message.sent', function (e) {
                window.dispatchEvent(new CustomEvent('chat:message-received', { detail: e }));
            })
            .listen('.messages.read', function (e) {
                window.dispatchEvent(new CustomEvent('chat:messages-read', { detail: e }));
            });

        // Badge unread di navbar. Nilai AWAL udah di-render server-side langsung di
        // Blade (lihat AppServiceProvider@unreadChatCount) biar gak nunggu fetch ini
        // selesai dulu -- fetch di bawah cuma buat nge-refresh pas ada event baru.
        var badge = document.getElementById('chat-unread-badge');

        function setBadge(count) {
            if (!badge) return;
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }

        window.addEventListener('chat:message-received', function () {
            // Kalau lagi di halaman chat, biar halaman itu sendiri yang urus (re-fetch & mark read).
            // Kalau di halaman lain, badge di navbar aja yang di-update.
            if (!document.getElementById('chat-page')) {
                fetch('/chat/unread-count')
                    .then(function (res) { return res.json(); })
                    .then(function (data) { setBadge(data.count); })
                    .catch(function (err) { console.error('[Chat] Gagal update badge unread:', err); });
            }
        });

        // Kalau kita lagi BUKA halaman chat dan baca pesan (mark as read), badge
        // navbar juga harus ikut turun tanpa perlu refresh -- chat/index.blade.php
        // yang nge-dispatch event ini abis mark-as-read ke server berhasil.
        window.addEventListener('chat:unread-count-changed', function (e) {
            setBadge(e.detail.count);
        });
    })();
});
