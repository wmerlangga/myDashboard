{{-- @php
    $hasChildren = $item->children->isNotEmpty();
    $isSelfCurrent = $item->isSelfCurrent();
    $isCurrent = $item->isCurrent();
    $badgeClasses = [
        'default' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
        'danger'  => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
        'success' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
        'warning' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
    ][$item->badge_color] ?? 'bg-gray-100 text-gray-800';

    // Icon disimpan sebagai class FontAwesome, mis. "fa-solid fa-gauge".
    // Kalau kosong (khususnya untuk submenu), pakai fallback bullet kecil.
    $iconClass = $item->icon ?: 'fa-solid fa-circle text-[6px]';

    // Halaman yang lagi dibuka -> highlight kuat (bg indigo + garis kiri)
    // Cuma parent dari halaman aktif -> highlight tipis (nandain "lagi di section ini")
    if ($isSelfCurrent) {
        $activeClasses = 'bg-primary-50 text-gray-900 border-l-4 border-primary-600 dark:bg-gray-700 dark:text-white dark:border-primary-400';
    } elseif ($isCurrent) {
        $activeClasses = 'bg-gray-100 dark:bg-gray-700';
    } else {
        $activeClasses = 'border-l-4 border-transparent';
    }
@endphp

<li>
    @if($hasChildren)
        <button type="button"
                class="flex items-center w-full p-2 text-base text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700 {{ $activeClasses }}"
                data-collapse-toggle="dropdown-menu-{{ $item->id }}">
            <i class="{{ $iconClass }} w-5 text-center text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white"></i>
            <span class="flex-1 ms-3 text-left min-w-0 text-left whitespace-normal leading-snug">{{ $item->name }}</span>
            <i class="fa-solid fa-chevron-down w-3 h-3 text-xs"></i>
        </button>
        <ul id="dropdown-menu-{{ $item->id }}" class="{{ $isCurrent ? '' : 'hidden' }} py-2 space-y-2 pl-4">
            @foreach($item->children as $child)
                @include('partials.menu-item', ['item' => $child])
            @endforeach
        </ul>
    @else
        <a href="{{ $item->resolvedUrl() }}"
           class="flex items-center p-2 text-base text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700 {{ $activeClasses }}">
            <i class="{{ $iconClass }} w-5 text-center text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white"></i>
            <span class="flex-1 ms-3 min-w-0 text-left whitespace-normal leading-snug">{{ $item->name }}</span>
            @if($item->badge_text)
                <span class="inline-flex items-center justify-center px-2 ms-3 text-xs font-medium rounded-full {{ $badgeClasses }}">
                    {{ $item->badge_text }}
                </span>
            @endif
        </a>
    @endif
</li> --}}
@php
    $hasChildren = $item->children->isNotEmpty();
    $isSelfCurrent = $item->isSelfCurrent();
    $isCurrent = $item->isCurrent();
    $badgeClasses = [
        'default' => 'bg-side-hover text-side-text dark:bg-side-dark-hover dark:text-side-dark-text',
        'danger'  => 'bg-red-500/20 text-red-500',
        'success' => 'bg-green-500/20 text-green-500',
        'warning' => 'bg-yellow-500/20 text-yellow-500',
    ][$item->badge_color] ?? 'bg-side-hover text-side-text dark:bg-side-dark-hover dark:text-side-dark-text';

    // Icon disimpan sebagai class FontAwesome, mis. "fa-solid fa-gauge".
    // Kalau kosong (khususnya untuk submenu), pakai fallback bullet kecil.
    $iconClass = $item->icon ?: 'fa-solid fa-circle text-[6px]';

    // Sidebar sengaja SELALU dark (gak ikut toggle light/dark situs),
    // jadi semua class di bawah ini gak pakai varian dark: sama sekali.
    if ($isSelfCurrent) {
        $activeClasses = 'bg-side-active text-side-text border-l-4 border-side-accent dark:bg-side-dark-active dark:text-side-dark-text dark:border-side-dark-accent';
    } elseif ($isCurrent) {
        $activeClasses = 'bg-side-active dark:bg-side-dark-active';
    } else {
        $activeClasses = 'border-l-4 border-transparent';
    }
@endphp

<li>
    @if($hasChildren)
        <button type="button"
                class="flex items-center w-full p-2 text-base text-side-text dark:text-side-dark-text transition duration-75 rounded-lg group hover:bg-side-hover dark:hover:bg-side-dark-hover {{ $activeClasses }}"
                data-collapse-toggle="dropdown-menu-{{ $item->id }}">
            <i class="{{ $iconClass }} w-5 text-center text-side-icon dark:text-side-dark-icon transition duration-75 group-hover:text-side-accent dark:group-hover:text-side-dark-accent"></i>
            <span class="flex-1 ms-3 text-left min-w-0 text-left whitespace-normal leading-snug">{{ $item->name }}</span>
            <i class="fa-solid fa-chevron-down w-3 h-3 text-xs"></i>
        </button>
        <ul id="dropdown-menu-{{ $item->id }}" class="{{ $isCurrent ? '' : 'hidden' }} py-2 space-y-2 pl-4">
            @foreach($item->children as $child)
                @include('partials.menu-item', ['item' => $child])
            @endforeach
        </ul>
    @else
        <a href="{{ $item->resolvedUrl() }}"
           class="flex items-center p-2 text-base text-side-text dark:text-side-dark-text transition duration-75 rounded-lg group hover:bg-side-hover dark:hover:bg-side-dark-hover {{ $activeClasses }}">
            <i class="{{ $iconClass }} w-5 text-center text-side-icon dark:text-side-dark-icon transition duration-75 group-hover:text-side-accent dark:group-hover:text-side-dark-accent"></i>
            <span class="flex-1 ms-3 min-w-0 text-left whitespace-normal leading-snug">{{ $item->name }}</span>
            @if($item->badge_text)
                <span class="inline-flex items-center justify-center px-2 ms-3 text-xs font-medium rounded-full {{ $badgeClasses }}">
                    {{ $item->badge_text }}
                </span>
            @endif
        </a>
    @endif
</li>
