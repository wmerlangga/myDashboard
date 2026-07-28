const mix = require('laravel-mix');

mix.js('resources/js/app.js', 'public/js')
   .postCss('resources/css/app.css', 'public/css', [
        require('tailwindcss'),
   ])
   // Font Awesome + Flowbite Datepicker CSS (dibundle via npm, bukan CDN)
   .styles(
        [
            'node_modules/@fortawesome/fontawesome-free/css/all.min.css',
            'node_modules/flowbite-datepicker/dist/css/datepicker.min.css',
        ],
        'public/css/vendor.css'
   )
   .copyDirectory(
        'node_modules/@fortawesome/fontawesome-free/webfonts',
        'public/webfonts'
   )
   .version();
