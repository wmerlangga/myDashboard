<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="user-id" content="{{ auth()->id() }}">
        <meta name="ws-host" content="{{ request()->getHost() }}">
        <meta name="ws-port" content="6001">
    @endauth

    <title>{{ config('app.name', 'Dashboard') }} @hasSection('title') - @yield('title') @endif</title>

    <link rel="stylesheet" href="{{ mix('css/vendor.css') }}">
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
    @include('partials.theme-init-script')
</head>
<body class="bg-gray-100 dark:bg-gray-900">

{{-- Progress bar tipis di atas, muncul pas pindah halaman / submit form --}}
<div id="page-loading-bar" class="fixed top-0 left-0 h-1 bg-primary-400 z-[9999] opacity-0" style="width:0%"></div>

<nav class="fixed top-0 z-50 w-full bg-nav-bg border-b border-nav-border dark:bg-nav-dark-bg dark:border-nav-dark-border">
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center justify-start rtl:justify-end">
                <button id="sidebar-toggle-btn" type="button"
                        class="inline-flex items-center p-2 text-sm text-nav-text rounded-lg hover:bg-nav-hover hover:text-nav-accent focus:outline-none focus:ring-2 focus:ring-nav-accent/50 dark:text-nav-dark-text dark:hover:bg-nav-dark-hover dark:hover:text-nav-dark-accent dark:focus:ring-nav-dark-accent/50">
                    <span class="sr-only">Buka/tutup sidebar</span>
                    <i class="fa-solid fa-bars w-5 text-center"></i>
                </button>
                <a href="{{ route('dashboard') }}" class="flex ms-2 md:me-24">
                    <span class="self-center text-lg font-semibold text-nav-accent dark:text-nav-dark-accent whitespace-nowrap">{{ config('app.name', 'Dashboard') }}</span>
                </a>
            </div>
            <div class="flex items-center">
                @include('partials.theme-toggle-button')
                @unless(auth()->user()->isSupplier())
                <a href="{{ route('chat.index') }}" class="relative inline-flex items-center p-2.5 text-nav-text hover:bg-nav-hover hover:text-nav-accent rounded-lg dark:text-nav-dark-text dark:hover:bg-nav-dark-hover dark:hover:text-nav-dark-accent">
                    <span class="sr-only">Live Chat</span>
                    <i class="fa-solid fa-comment-dots w-5 text-center"></i>
                    <span id="chat-unread-badge"
                        class="{{ ($unreadChatCount ?? 0) > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 inline-flex items-center justify-center min-w-[1.5rem] h-6 px-1 text-sm font-bold text-white bg-red-500 border-2 border-nav-bg dark:border-nav-dark-bg rounded-full">{{ ($unreadChatCount ?? 0) > 99 ? '99+' : ($unreadChatCount ?? 0) }}
                    </span>
                </a>
                @endunless

                <div class="flex items-center ms-3">
                    <div>
                        <button type="button" class="flex text-sm bg-gray-800 rounded-full focus:ring-4 focus:ring-gray-300 dark:focus:ring-gray-600" aria-expanded="false" data-dropdown-toggle="dropdown-user">
                            <span class="sr-only">Buka menu user</span>
                            <span class="w-8 h-8 rounded-full bg-primary-500 text-on-primary flex items-center justify-center font-semibold">
                                @if(auth()->user()->photo)
                                    <img src="{{ route('profile.photo') }}?v={{ auth()->user()->updated_at->timestamp }}" alt="Foto profil" style="width:100%;height:100%;object-fit:cover;border-radius:9999px" onerror="this.style.display='none'">
                                @else
                                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                                @endif
                            </span>
                        </button>
                    </div>
                    <div class="z-50 hidden my-4 text-base list-none bg-white divide-y divide-gray-100 rounded-lg shadow dark:bg-gray-700 dark:divide-gray-600" id="dropdown-user">
                        <div class="px-4 py-3" role="none">
                            <p class="text-sm text-gray-900 dark:text-white" role="none">{{ auth()->user()->name ?? '' }}</p>
                            <p class="text-sm font-medium text-gray-500 truncate dark:text-gray-300" role="none">NIK: {{ auth()->user()->nik ?? '' }}</p>
                            @if(auth()->user()->role)
                                <p class="text-xs font-medium text-primary-700 dark:text-primary-400 mt-1" role="none">{{ auth()->user()->role->name }}</p>
                            @endif
                        </div>
                        <ul class="py-1" role="none">
                            <li>
                                <a href="{{ route('password.edit') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 dark:text-gray-200" role="menuitem">
                                    <i class="fa-solid fa-key w-4 text-center"></i> Ganti Password
                                </a>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 dark:text-gray-200" role="menuitem">
                                        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i> Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<aside id="app-sidebar" class="fixed top-0 left-0 z-40 w-64 h-screen pt-14 transition-transform -translate-x-full bg-side-bg border-r border-side-border dark:bg-side-dark-bg dark:border-side-dark-border" aria-label="Sidebar">
    <div class="h-full px-3 pb-4 overflow-y-auto bg-side-bg dark:bg-side-dark-bg">
        <ul class="space-y-2 font-medium mt-5">
            @foreach($menus ?? [] as $menu)
                @include('partials.menu-item', ['item' => $menu])
            @endforeach
        </ul>
    </div>
</aside>

<div id="main-content" class="mt-14 transition-all duration-300 flex flex-col min-h-screen">
    <div class="p-4 flex-1">
        

        @if(session('status'))
            <div class="mb-4 p-3 rounded-lg bg-green-50 text-green-700 text-sm dark:bg-gray-700 dark:text-green-400">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-3 text-sm rounded-lg bg-red-50 text-red-700 dark:bg-gray-700 dark:text-red-400">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="shadow-md mt-2 p-3 bg-white rounded dark:bg-gray-800">
            @include('partials.breadcrumb')
            @hasSection('title')
                <h1 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">@yield('title')</h1>
            @endif
            @yield('content')
        </div>
    </div>

    @include('partials.footer')
</div>

</body>
</html>
