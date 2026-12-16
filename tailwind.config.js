const flowbite = require('flowbite/plugin');
// Semua warna diatur di theme.config.js — jangan hardcode warna di sini.
const theme = require('./theme.config.js');

/** @type {import('tailwindcss').Config} */
// Token navbar (nav-*) & sidebar (side-*) per mode: nav-bg / nav-dark-bg, dst.
function chromeColors(prefix, cfg) {
    const out = {};
    Object.keys(cfg.light).forEach((k) => {
        out[`${prefix}-${k}`] = cfg.light[k];
        out[`${prefix}-dark-${k}`] = cfg.dark[k];
    });
    return out;
}

module.exports = {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './node_modules/flowbite/**/*.js',
    ],
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: theme.primary,
                secondary: theme.secondary,
                gray: theme.gray,
                'on-primary': theme.onPrimary,
                ...chromeColors('nav', theme.navbar),
                ...chromeColors('side', theme.sidebar),
            },
        },
    },
    plugins: [
        require('@tailwindcss/forms'),
        flowbite,
    ],
};
