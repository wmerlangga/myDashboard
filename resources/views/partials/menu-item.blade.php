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
        $activeClasses = 'bg-indigo-50 text-gray-900 border-l-4 border-amber-600 dark:bg-gray-700 dark:text-white dark:border-amber-400';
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
            <span class="flex-1 ms-3 text-left whitespace-nowrap">{{ $item->name }}</span>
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
            <span class="flex-1 ms-3 whitespace-nowrap">{{ $item->name }}</span>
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
        'default' => 'bg-gray-700 text-gray-300',
        'danger'  => 'bg-red-900 text-red-300',
        'success' => 'bg-green-900 text-green-300',
        'warning' => 'bg-yellow-900 text-yellow-300',
    ][$item->badge_color] ?? 'bg-gray-700 text-gray-300';

    // Icon disimpan sebagai class FontAwesome, mis. "fa-solid fa-gauge".
    // Kalau kosong (khususnya untuk submenu), pakai fallback bullet kecil.
    $iconClass = $item->icon ?: 'fa-solid fa-circle text-[6px]';

    // Sidebar sengaja SELALU dark (gak ikut toggle light/dark situs),
    // jadi semua class di bawah ini gak pakai varian dark: sama sekali.
    if ($isSelfCurrent) {
        $activeClasses = 'bg-gray-700 text-white border-l-4 border-amber-400';
    } elseif ($isCurrent) {
        $activeClasses = 'bg-gray-700';
    } else {
        $activeClasses = 'border-l-4 border-transparent';
    }
@endphp

<li>
    @if($hasChildren)
        <button type="button"
                class="flex items-center w-full p-2 text-base text-white transition duration-75 rounded-lg group hover:bg-gray-700 {{ $activeClasses }}"
                data-collapse-toggle="dropdown-menu-{{ $item->id }}">
            <i class="{{ $iconClass }} w-5 text-center text-gray-400 transition duration-75 group-hover:text-white"></i>
            <span class="flex-1 ms-3 text-left whitespace-nowrap">{{ $item->name }}</span>
            <i class="fa-solid fa-chevron-down w-3 h-3 text-xs"></i>
        </button>
        <ul id="dropdown-menu-{{ $item->id }}" class="{{ $isCurrent ? '' : 'hidden' }} py-2 space-y-2 pl-4">
            @foreach($item->children as $child)
                @include('partials.menu-item', ['item' => $child])
            @endforeach
        </ul>
    @else
        <a href="{{ $item->resolvedUrl() }}"
           class="flex items-center p-2 text-base text-white transition duration-75 rounded-lg group hover:bg-gray-700 {{ $activeClasses }}">
            <i class="{{ $iconClass }} w-5 text-center text-gray-400 transition duration-75 group-hover:text-white"></i>
            <span class="flex-1 ms-3 whitespace-nowrap">{{ $item->name }}</span>
            @if($item->badge_text)
                <span class="inline-flex items-center justify-center px-2 ms-3 text-xs font-medium rounded-full {{ $badgeClasses }}">
                    {{ $item->badge_text }}
                </span>
            @endif
        </a>
    @endif
</li>
