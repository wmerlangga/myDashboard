<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Dashboard') }} - @yield('title')</title>
    <link rel="stylesheet" href="{{ mix('css/vendor.css') }}">
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
    @include('partials.theme-init-script')
</head>
<body class="bg-gray-100 dark:bg-gray-900">
<div class="absolute top-4 right-4">
    @include('partials.theme-toggle-button')
</div>
<div class="flex flex-col items-center justify-center min-h-screen px-6 py-8 mx-auto">
    <a href="/" class="flex items-center mb-6 text-2xl font-semibold text-gray-900 dark:text-white">
        {{ config('app.name', 'Dashboard') }}
    </a>
    <div class="w-full bg-white rounded-lg shadow dark:border md:mt-0 sm:max-w-md xl:p-0 dark:bg-gray-800 dark:border-gray-700">
        <div class="p-6 space-y-4 md:space-y-6 sm:p-8">
            <h1 class="text-xl font-bold leading-tight tracking-tight text-gray-900 md:text-2xl dark:text-white">
                @yield('title')
            </h1>

            @if ($errors->any())
                <div class="p-3 text-sm rounded-lg bg-red-50 text-red-700 dark:bg-gray-700 dark:text-red-400">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(session('status'))
                <div class="p-3 text-sm rounded-lg bg-green-50 text-green-700 dark:bg-gray-700 dark:text-green-400">
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
