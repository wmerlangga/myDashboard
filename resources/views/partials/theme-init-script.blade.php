<script>
    // Cegah "flash" warna salah sesaat sebelum CSS/JS lain dimuat.
    // Prioritas: preferensi tersimpan di localStorage > preferensi sistem operasi.
    (function () {
        if (
            localStorage.getItem('color-theme') === 'dark' ||
            (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)
        ) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();
</script>
