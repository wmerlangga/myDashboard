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

        // Mobile: the sidebar overlays the content, so it always starts closed.
        // Only desktop restores the saved open/closed state.
        var saved = localStorage.getItem('sidebar-open');
        var initialOpen = isDesktop() ? (saved === null || saved === 'true') : false;
        applyState(initialOpen);

        // Back/forward can restore a frozen page (bfcache) with the sidebar still open
        window.addEventListener('pageshow', function (e) {
            if (e.persisted && !isDesktop()) {
                applyState(false);
            }
        });

        toggleBtn.addEventListener('click', function () {
            var currentlyOpen = !sidebar.classList.contains('-translate-x-full');
            var next = !currentlyOpen;
            applyState(next);
            // Remember the choice on desktop only
            if (isDesktop()) {
                localStorage.setItem('sidebar-open', next ? 'true' : 'false');
            }
        });

        // Di mobile, klik di luar sidebar otomatis nutup
        document.addEventListener('click', function (e) {
            if (isDesktop()) return;
            var open = !sidebar.classList.contains('-translate-x-full');
            if (open && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                applyState(false);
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

    // Sort: <th data-sort> di dalam <table>, klik buat sort naik/turun berdasar kolom itu.
    // Dibikin function terpisah (bukan langsung jalan) soalnya perlu dipanggil ULANG
    // tiap kali isi tabel diganti lewat AJAX (lihat "Ajax Table" di bawah) -- elemen
    // <table> yang lama kehapus & keganti baru, jadi listener lama ikut ilang.
    function bindTableSort(table) {
        var headers = table.querySelectorAll('thead th[data-sort]');
        if (!headers.length) return;

        headers.forEach(function (th, columnIndex) {
            if (th.dataset.sortBound === '1') return; // cegah double-bind
            th.dataset.sortBound = '1';
            th.style.cursor = 'pointer';
            th.dataset.sortDir = '';

            th.addEventListener('click', function () {
                var tbody = table.querySelector('tbody');
                var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));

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
    }

    document.querySelectorAll('table').forEach(bindTableSort);

    /* ================= Ajax Table (search + pagination smooth, reusable) =================
     * Cara pakai di Blade:
     *   1. Input pencarian: <input data-ajax-table-search="ID-WRAPPER">
     *   2. Wrapper tabel : <div id="ID-WRAPPER" data-ajax-table>@include('....._table', [...])</div>
     *   3. Di dalam partial _table.blade.php: pagination pakai {{ $items->links() }} seperti biasa,
     *      dan kalau ada link "reset", kasih atribut [data-ajax-reset].
     *   4. Di Controller@index, tambahin:
     *        if ($request->ajax()) {
     *            return response()->json(['html' => view('....._table', compact(...))->render()]);
     *        }
     */
    document.querySelectorAll('[data-ajax-table]').forEach(function (wrapper) {
        var searchInput = document.querySelector('[data-ajax-table-search="' + wrapper.id + '"]');
        var debounceTimer;

        function fetchTable(url, pushHistory) {
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    wrapper.innerHTML = data.html;
                    if (pushHistory) {
                        history.pushState({ ajaxTable: wrapper.id }, '', url);
                    }
                    bindWrapperEvents();
                    wrapper.querySelectorAll('table').forEach(bindTableSort); // sort ilang tiap ganti innerHTML, bind ulang
                })
                .catch(function () {
                    window.location.href = url; // fallback: reload biasa kalau AJAX gagal
                });
        }

        function bindWrapperEvents() {
            var paginationNav = wrapper.querySelector('nav[role="navigation"]');
            if (paginationNav) {
                paginationNav.querySelectorAll('a[href]').forEach(function (link) {
                    link.addEventListener('click', function (e) {
                        e.preventDefault();
                        fetchTable(link.getAttribute('href'), true);
                    });
                });

                var jumpForm = paginationNav.querySelector('form');
                if (jumpForm) {
                    jumpForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        var params = new URLSearchParams(new FormData(jumpForm));
                        fetchTable(window.location.pathname + '?' + params.toString(), true);
                    });
                }
            }

            var resetLink = wrapper.querySelector('[data-ajax-reset]');
            if (resetLink) {
                resetLink.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (searchInput) searchInput.value = '';
                    fetchTable(resetLink.getAttribute('href'), true);
                });
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    var url = new URL(window.location.href);
                    url.searchParams.set('search', searchInput.value);
                    url.searchParams.delete('page');
                    fetchTable(url.toString(), true);
                }, 400);
            });
        }

        bindWrapperEvents();

        window.addEventListener('popstate', function () {
            fetchTable(window.location.href, false);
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

        // Tombol Back/Forward: browser (bfcache) bisa nampilin ulang halaman persis seperti pas
        // ditinggal, termasuk progress bar yang lagi jalan di 90% dan tombol submit yang
        // masih disable + spinner. Event 'pageshow' dengan persisted = true nandain kondisi ini,
        // jadi di sini kita reset semuanya.
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;

            bar.style.transition = 'none';
            bar.style.width = '0%';
            bar.style.opacity = '0';

            document.querySelectorAll('button[data-original-html]').forEach(function (btn) {
                btn.innerHTML = btn.dataset.originalHtml;
                btn.disabled = false;
                btn.classList.remove('opacity-75', 'cursor-not-allowed');
                delete btn.dataset.originalHtml;
            });
        });
    })();

    /* ================= Live Chat (Laravel Echo + Soketi) ================= */
    (function () {
        var userMeta = document.querySelector('meta[name="user-id"]');
        if (!userMeta || !userMeta.content) {
            return; // gak login, gak perlu konek Echo
        }

        // Supplier gak punya tombol chat (dan gak boleh akses chat), jadi websocket-nya gak usah dibuka
        if (!document.getElementById('chat-unread-badge')) {
            return;
        }

        window.Echo = new Echo({
            broadcaster: 'pusher',
            key: process.env.MIX_PUSHER_APP_KEY,
            cluster: process.env.MIX_PUSHER_APP_CLUSTER,
            wsHost: process.env.MIX_PUSHER_HOST,
            wsPort: process.env.MIX_PUSHER_PORT,
            wssPort: process.env.MIX_PUSHER_PORT,
            forceTLS: false,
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

        // Badge unread di navbar - update pas ada pesan masuk / pas load pertama kali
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

        fetch('/chat/unread-count')
            .then(function (res) { return res.json(); })
            .then(function (data) { setBadge(data.count); })
            .catch(function () {});

        window.addEventListener('chat:message-received', function () {
            // Kalau lagi di halaman chat, biar halaman itu sendiri yang urus (re-fetch & mark read).
            // Kalau di halaman lain, badge di navbar aja yang di-update.
            if (!document.getElementById('chat-page')) {
                fetch('/chat/unread-count')
                    .then(function (res) { return res.json(); })
                    .then(function (data) { setBadge(data.count); })
                    .catch(function () {});
            }
        });

        // Halaman chat sendiri yang paling tau angka unread terbaru (dari response
        // /chat/{id}/messages), jadi langsung dipakai tanpa fetch ulang.
        window.addEventListener('chat:unread-count-changed', function (e) {
            setBadge(e.detail.count);
        });
    })();
    /* ================= Show/hide password (eye icon) ================= */
    (function () {
        function enhance(input) {
            if (input.dataset.eyeReady) return;
            input.dataset.eyeReady = '1';

            var wrap = document.createElement('div');
            wrap.className = 'relative';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);
            input.classList.add('pr-10');

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200';
            button.setAttribute('aria-label', 'Tampilkan password');
            button.innerHTML = '<i class="fa-solid fa-eye"></i>';
            wrap.appendChild(button);

            button.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                button.firstChild.className = show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
            });
        }

        function init() {
            document.querySelectorAll('input[type="password"]').forEach(enhance);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
});