<button id="theme-toggle" type="button"
        class="text-nav-text dark:text-nav-dark-text hover:bg-nav-hover hover:text-nav-accent dark:hover:bg-nav-dark-hover dark:hover:text-nav-dark-accent focus:outline-none focus:ring-4 focus:ring-nav-accent/40 dark:focus:ring-nav-dark-accent/40 rounded-lg text-sm p-2.5">
    {{-- Kelihatan pas mode terang lagi aktif -> klik buat pindah ke gelap --}}
    <i id="theme-toggle-dark-icon" class="hidden fa-solid fa-moon w-5 text-center"></i>
    {{-- Kelihatan pas mode gelap lagi aktif -> klik buat pindah ke terang --}}
    <i id="theme-toggle-light-icon" class="hidden fa-solid fa-sun w-5 text-center"></i>
    <span class="sr-only">Toggle dark mode</span>
</button>
