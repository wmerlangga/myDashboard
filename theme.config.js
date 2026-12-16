/**
 * =====================================================================
 *  THEME.CONFIG.JS  —  SATU-SATUNYA FILE UNTUK MENGATUR WARNA
 * =====================================================================
 *  Ubah warna di sini, lalu jalankan:   npm run dev   (atau npm run prod)
 *  Semua halaman (light + dark) ikut berubah. Tidak ada gradient.
 *
 *  Cara pakai di Blade (nama kelas Tailwind):
 *    primary    -> bg-primary-500  text-primary-700  border-primary-400 ...
 *    secondary  -> bg-secondary-900 text-secondary-700 ...
 *    gray       -> skala netral (background, teks, border)
 *    on-primary -> teks di atas tombol/background primary
 *
 *  Peran tiap langkah skala (50 = paling terang, 950 = paling gelap):
 *
 *  PRIMARY (gold)
 *    500  tombol utama, avatar, bubble chat milik sendiri, progress bar
 *    400  hover tombol, aksen & link di DARK mode, garis aktif sidebar
 *    700  link & teks aksen di LIGHT mode (kontras aman di atas putih)
 *    300  ring fokus (light)      800  ring fokus (dark)
 *    50-200  latar lembut (item aktif, badge)
 *
 *  SECONDARY (espresso)
 *    skala pendukung (tombol sekunder, aksen gelap). Navbar & sidebar
 *    TIDAK lagi bergantung ke sini — lihat bagian navbar/sidebar di bawah.
 *
 *  GRAY (netral hangat)
 *    LIGHT: 100 background halaman · white kartu · 50 input · 300 border · 500 teks muted · 900 teks utama
 *    DARK : 900 background halaman · 800 kartu/navbar/sidebar · 700 input/hover · 600 border · 400 teks muted
 * =====================================================================
 */

/**
 * (Opsional) Bikin skala 50–950 otomatis dari SATU warna dasar.
 * Contoh:  primary: makeScale('#2563eb')
 * Warna dasar dijadikan langkah 500. Untuk hasil paling presisi,
 * isi skala manual seperti di bawah.
 */
function makeScale(hex) {
    const [h, s] = hexToHsl(hex);
    const L = { 50: 96, 100: 91, 200: 82, 300: 72, 400: 62, 500: null, 600: 40, 700: 32, 800: 25, 900: 19, 950: 11 };
    const base = hexToHsl(hex)[2];
    const out = {};
    Object.keys(L).forEach((k) => {
        out[k] = hslToHex(h, s, L[k] === null ? base : L[k]);
    });
    return out;
}
function hexToHsl(hex) {
    const n = parseInt(hex.replace('#', ''), 16);
    const r = ((n >> 16) & 255) / 255, g = ((n >> 8) & 255) / 255, b = (n & 255) / 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min;
    let h = 0;
    const l = (max + min) / 2;
    const s = d === 0 ? 0 : d / (1 - Math.abs(2 * l - 1));
    if (d !== 0) {
        if (max === r) h = ((g - b) / d) % 6;
        else if (max === g) h = (b - r) / d + 2;
        else h = (r - g) / d + 4;
        h *= 60; if (h < 0) h += 360;
    }
    return [h, s * 100, l * 100];
}
function hslToHex(h, s, l) {
    s /= 100; l /= 100;
    const c = (1 - Math.abs(2 * l - 1)) * s, x = c * (1 - Math.abs(((h / 60) % 2) - 1)), m = l - c / 2;
    let r = 0, g = 0, b = 0;
    if (h < 60) [r, g, b] = [c, x, 0]; else if (h < 120) [r, g, b] = [x, c, 0];
    else if (h < 180) [r, g, b] = [0, c, x]; else if (h < 240) [r, g, b] = [0, x, c];
    else if (h < 300) [r, g, b] = [x, 0, c]; else [r, g, b] = [c, 0, x];
    const to = (v) => Math.round((v + m) * 255).toString(16).padStart(2, '0');
    return '#' + to(r) + to(g) + to(b);
}

module.exports = {
    // ---------------------------------------------------------------
    // PRIMARY — Champagne Gold (luxury, tanpa gradient)
    // ---------------------------------------------------------------
    primary: {
        50:  '#FBF7EC',
        100: '#F6EDD2',
        200: '#EDDBA8',
        300: '#E2C57C',
        400: '#D6B055',
        500: '#C9A23F',   // <- warna utama brand
        600: '#A8821F',
        700: '#876618',
        800: '#6B5016',
        900: '#503C14',
        950: '#2C2109',
    },

    // ---------------------------------------------------------------
    // SECONDARY — Espresso (coklat-hitam hangat) untuk navbar/sidebar
    // ---------------------------------------------------------------
    secondary: {
        50:  '#F6F3EE',
        100: '#E9E4DA',
        200: '#D2C9B8',
        300: '#B1A590',
        400: '#8A7D68',
        500: '#6A5E4C',
        600: '#51473A',
        700: '#3B342A',
        800: '#2A251E',
        900: '#1D1A15',   // <- navbar & sidebar (light mode)
        950: '#12100C',
    },

    // ---------------------------------------------------------------
    // GRAY — netral hangat (menggantikan gray bawaan Tailwind yang kebiruan)
    // Semua class bg-gray-* / text-gray-* / border-gray-* otomatis ikut.
    // ---------------------------------------------------------------
    gray: {
        50:  '#F9FAFB',
        100: '#F3F4F6',   // background halaman (light)
        200: '#E5E7EB',
        300: '#D1D5DB',   // border (light)
        400: '#9CA3AF',
        500: '#6B7280',   // teks muted (light)
        600: '#4B5563',   // border (dark)
        700: '#374151',   // input / hover (dark)
        800: '#1F2937',   // kartu / navbar / sidebar (dark)
        900: '#111827',   // background halaman (dark) & teks utama (light)
    },

    // ---------------------------------------------------------------
    // NAVBAR & SIDEBAR — diatur TERPISAH untuk light dan dark mode.
    // Bebas pakai warna terang atau gelap; ingat sesuaikan juga warna
    // teks (text/icon) supaya tetap terbaca di atas bg yang dipilih.
    //   bg      latar          border  garis pemisah
    //   text    teks/ikon      hover   latar saat di-hover
    //   accent  brand/aksen    active  (sidebar) latar menu aktif
    //   icon    (sidebar) ikon menu
    // ---------------------------------------------------------------
    navbar: {
        // light: { 
        //     bg: '#1D1A15', 
        //     border: '#5A4A22', 
        //     text: '#E9E3D7', 
        //     hover: '#3B342A', 
        //     accent: '#D6B055' 
        // },
        light: { 
            bg: '#1e2a44', 
            border: '#CBD5E3', 
            text: '#FFFFFF', 
            hover: '#5B6B82', 
            accent: '#D6B055' 
        },
        // dark:  { 
        //     bg: '#262320', 
        //     border: '#3B3732', 
        //     text: '#A9A292', 
        //     hover: '#3B3732', 
        //     accent: '#D6B055' 
        // },
        dark:  { 
            bg: '#1F2937', 
            border: '#4B5563', 
            text: '#FFFFFF', 
            hover: '#374151', 
            accent: '#D6B055' 
        },
    },
    sidebar: {
        // light: { 
        //     bg: '#1D1A15', 
        //     border: '#3B342A', 
        //     text: '#FFFFFF', 
        //     icon: '#A9A292', 
        //     hover: '#3B3732', 
        //     active: '#3B3732', 
        //     accent: '#D6B055' 
        // },
        light: { 
            bg: '#1e2a44', 
            border: '#CBD5E3', 
            text: '#FFFFFF', 
            icon: '#A9A292', 
            hover: '#5B6B82', 
            active: '#5B6B82', 
            accent: '#D6B055' 
        },
        // dark:  { 
        //     bg: '#262320', 
        //     border: '#3B3732', 
        //     text: '#FFFFFF', 
        //     icon: '#A9A292', 
        //     hover: '#3B3732', 
        //     active: '#3B3732', 
        //     accent: '#D6B055' 
        // },
        dark:  { 
            bg: '#1F2937', 
            border: '#4B5563', 
            text: '#FFFFFF', 
            icon: '#A9A292', 
            hover: '#374151', 
            active: '#374151', 
            accent: '#D6B055' 
        },
    },

    // Warna teks di atas background primary (tombol emas -> teks gelap, kontras 7:1)
    onPrimary: '#1D1A15',

    makeScale, // diexport supaya bisa dipakai: primary: makeScale('#xxxxxx')
};
