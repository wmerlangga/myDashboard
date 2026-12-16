@extends('layouts.app')

@section('title', 'Live Chat')

@section('content')
<div id="chat-page" class="bg-white dark:bg-gray-800 rounded-lg shadow border border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row h-[calc(100dvh-260px)] min-h-[420px] overflow-hidden">
    {{-- Daftar kontak --}}
    <div id="chat-contact-panel" class="w-full sm:w-80 flex-1 min-h-0 sm:flex-none sm:shrink-0 border-b sm:border-b-0 sm:border-r border-gray-200 dark:border-gray-700 flex sm:flex flex-col">
        <div class="p-3 border-b border-gray-200 dark:border-gray-700">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-gray-400 text-sm"></i>
                </div>
                <input type="text" id="chat-contact-search" placeholder="Cari kontak..."
                       class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full ps-9 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            </div>
        </div>
        <ul id="chat-contact-list" class="overflow-y-auto overscroll-contain flex-1" style="-webkit-overflow-scrolling: touch;">
            @forelse($contacts as $contact)
                <li>
                    <button type="button" data-user-id="{{ $contact['user']->id }}" data-user-name="{{ $contact['user']->name }}"
                            class="chat-contact-row w-full flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-700 text-left border-b border-gray-100 dark:border-gray-700">
                        <span class="w-9 h-9 rounded-full bg-primary-500 text-on-primary flex items-center justify-center font-semibold shrink-0">
                            {{ strtoupper(substr($contact['user']->name, 0, 1)) }}
                        </span>
                        <span class="flex-1 min-w-0">
                            <span class="flex justify-between items-center gap-2">
                                <span class="font-medium text-gray-900 dark:text-white truncate">{{ $contact['user']->name }}</span>
                                <span class="chat-contact-badge {{ $contact['unread_count'] > 0 ? '' : 'hidden' }} inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 text-xs font-medium text-white bg-red-500 rounded-full">{{ $contact['unread_count'] }}</span>
                            </span>
                            <span class="chat-contact-preview block text-xs text-gray-500 dark:text-gray-400 truncate">{{ $contact['last_message'] ?? 'Belum ada percakapan' }}</span>
                        </span>
                    </button>
                </li>
            @empty
                <li class="p-4 text-sm text-gray-400 text-center">Belum ada user lain.</li>
            @endforelse
        </ul>
    </div>

    {{-- Thread percakapan --}}
    <div id="chat-thread-panel" class="hidden sm:flex flex-1 flex-col min-w-0 min-h-0">
        <div id="chat-thread-header" class="p-3 border-b border-gray-200 dark:border-gray-700 font-medium text-gray-900 dark:text-white hidden flex items-center justify-between">
            <span id="chat-thread-header-name"></span>
            <button type="button" id="chat-close-btn" title="Tutup percakapan"
                    class="text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg w-8 h-8 inline-flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
                <span class="sr-only">Tutup</span>
            </button>
        </div>
        <div id="chat-thread" class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-4 space-y-3" style="-webkit-overflow-scrolling: touch;">
            <p class="text-center text-sm text-gray-400 mt-10">Pilih kontak di sebelah kiri buat mulai chat.</p>
        </div>
        <form id="chat-form" class="border-t border-gray-200 dark:border-gray-700 hidden">
            {{-- Banner "membalas pesan X", muncul kalau lagi mode Reply --}}
            <div id="chat-reply-banner" class="hidden items-start gap-2 px-3 pt-3">
                <div class="flex-1 min-w-0 border-l-4 border-primary-500 bg-gray-50 dark:bg-gray-700/60 rounded-r-lg px-2.5 py-1.5">
                    <p class="text-xs font-semibold text-primary-700 dark:text-primary-400">Membalas <span id="chat-reply-name"></span></p>
                    <p id="chat-reply-snippet" class="text-xs text-gray-500 dark:text-gray-400 truncate"></p>
                </div>
                <button type="button" id="chat-reply-cancel" class="text-gray-400 hover:text-red-500 w-6 h-6 inline-flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- Preview file/gambar yang lagi dipilih, sebelum dikirim --}}
            <div id="chat-attachment-preview" class="hidden items-center gap-2 px-3 pt-3">
                <img id="chat-attachment-preview-img" class="w-12 h-12 rounded object-cover hidden" alt="Preview">
                <i id="chat-attachment-preview-icon" class="fa-solid fa-file text-2xl text-gray-400 hidden"></i>
                <span id="chat-attachment-preview-name" class="text-sm text-gray-700 dark:text-gray-300 truncate flex-1"></span>
                <button type="button" id="chat-attachment-remove" class="text-gray-400 hover:text-red-500 w-6 h-6 inline-flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-3 flex gap-2 items-end">
                <input type="file" id="chat-attachment-input" class="hidden"
                       accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.zip,.txt">
                <button type="button" id="chat-attachment-btn" title="Lampirkan file/gambar"
                        class="text-gray-500 hover:text-primary-700 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg w-10 h-10 inline-flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-paperclip"></i>
                </button>
                <textarea id="chat-body-input" rows="1" placeholder="Tulis pesan..." autocomplete="off"
                          class="flex-1 bg-gray-50 border border-gray-300 text-gray-900 rounded-lg p-2.5 resize-none leading-5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 rounded-lg px-4 py-2.5 shrink-0">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: pilih kontak buat Forward pesan --}}
<div id="chat-forward-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg w-full max-w-sm max-h-[70vh] flex flex-col">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="font-semibold text-gray-900 dark:text-white">Forward ke...</h3>
            <button type="button" id="chat-forward-close" class="text-gray-400 hover:text-gray-700 dark:hover:text-white w-7 h-7 inline-flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <ul id="chat-forward-contact-list" class="overflow-y-auto p-2">
            @foreach($contacts as $contact)
                <li>
                    <button type="button" data-user-id="{{ $contact['user']->id }}"
                            class="chat-forward-contact-row w-full flex items-center gap-3 p-2.5 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-lg text-left">
                        <span class="w-8 h-8 rounded-full bg-primary-500 text-on-primary flex items-center justify-center text-sm font-semibold shrink-0">
                            {{ strtoupper(substr($contact['user']->name, 0, 1)) }}
                        </span>
                        <span class="font-medium text-gray-900 dark:text-white truncate">{{ $contact['user']->name }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var activeUserId = null;
    var historyPushed = false;
    var thread = document.getElementById('chat-thread');
    var contactPanel = document.getElementById('chat-contact-panel');
    var threadPanel = document.getElementById('chat-thread-panel');
    var threadHeader = document.getElementById('chat-thread-header');
    var threadHeaderName = document.getElementById('chat-thread-header-name');
    var closeBtn = document.getElementById('chat-close-btn');
    var form = document.getElementById('chat-form');
    var input = document.getElementById('chat-body-input');
    var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    // ---- Lampiran file/gambar ----
    var attachmentInput = document.getElementById('chat-attachment-input');
    var attachmentBtn = document.getElementById('chat-attachment-btn');
    var attachmentPreview = document.getElementById('chat-attachment-preview');
    var attachmentPreviewImg = document.getElementById('chat-attachment-preview-img');
    var attachmentPreviewIcon = document.getElementById('chat-attachment-preview-icon');
    var attachmentPreviewName = document.getElementById('chat-attachment-preview-name');
    var attachmentRemoveBtn = document.getElementById('chat-attachment-remove');
    var selectedFile = null;

    attachmentBtn.addEventListener('click', function () {
        attachmentInput.click();
    });

    function clearAttachment() {
        selectedFile = null;
        attachmentInput.value = '';
        attachmentPreview.classList.add('hidden');
        attachmentPreview.classList.remove('flex');
        attachmentPreviewImg.classList.add('hidden');
        attachmentPreviewIcon.classList.add('hidden');
    }

    attachmentRemoveBtn.addEventListener('click', clearAttachment);

    attachmentInput.addEventListener('change', function () {
        var file = attachmentInput.files[0];
        if (!file) return;

        // Batas 10MB, samain kayak validasi server (ChatController@store)
        if (file.size > 10 * 1024 * 1024) {
            alert('Ukuran file maksimal 10MB.');
            clearAttachment();
            return;
        }

        selectedFile = file;
        attachmentPreviewName.textContent = file.name;
        attachmentPreview.classList.remove('hidden');
        attachmentPreview.classList.add('flex');

        if (file.type.indexOf('image/') === 0) {
            var reader = new FileReader();
            reader.onload = function (e) {
                attachmentPreviewImg.src = e.target.result;
                attachmentPreviewImg.classList.remove('hidden');
                attachmentPreviewIcon.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            attachmentPreviewImg.classList.add('hidden');
            attachmentPreviewIcon.classList.remove('hidden');
        }
    });

    var FILE_ICONS = {
        pdf: ['fa-file-pdf', 'text-red-500'],
        doc: ['fa-file-word', 'text-blue-500'], docx: ['fa-file-word', 'text-blue-500'],
        xls: ['fa-file-excel', 'text-green-600'], xlsx: ['fa-file-excel', 'text-green-600'],
        zip: ['fa-file-zipper', 'text-yellow-500'],
        txt: ['fa-file-lines', 'text-gray-400'],
    };

    function fileExtension(name) {
        var parts = (name || '').split('.');
        return parts.length > 1 ? parts.pop().toLowerCase() : '';
    }

    function attachmentHtml(msg) {
        if (!msg.attachment_url) return '';

        if (msg.is_image) {
            return '<a href="' + msg.attachment_url + '" target="_blank" rel="noopener" class="block mb-1.5">' +
                '<img src="' + msg.attachment_url + '" class="max-w-full max-h-56 rounded-lg" loading="lazy">' +
                '</a>';
        }

        var ext = fileExtension(msg.attachment_name);
        var iconInfo = FILE_ICONS[ext] || ['fa-file', 'text-gray-400'];
        var meta = [ext ? ext.toUpperCase() : null, msg.attachment_size_formatted]
            .filter(Boolean).join(' &middot; ');

        return '<div class="flex items-center gap-2 mb-1.5 p-2 rounded-lg bg-black/10">' +
            '<i class="fa-solid ' + iconInfo[0] + ' text-2xl ' + iconInfo[1] + ' shrink-0"></i>' +
            '<div class="min-w-0 flex-1">' +
            '<p class="text-sm font-medium truncate">' + escapeHtml(msg.attachment_name || 'File') + '</p>' +
            '<p class="text-xs opacity-70">' + meta + '</p>' +
            '</div>' +
            '<a href="' + msg.attachment_url + '" download target="_blank" rel="noopener" title="Unduh" ' +
            'class="w-8 h-8 shrink-0 inline-flex items-center justify-center rounded-lg hover:bg-black/10">' +
            '<i class="fa-solid fa-download"></i>' +
            '</a>' +
            '</div>';
    }

    function replySnippetHtml(msg) {
    if (!msg.reply_to) return '';
    var label = msg.reply_to.is_attachment_only
        ? ('📎 ' + escapeHtml(msg.reply_to.attachment_name || 'File'))
        : escapeHtml((msg.reply_to.body || '').slice(0, 80));

    // Kotak kutipan sengaja dikasih BACKGROUND SENDIRI (overlay gelap/terang tipis
    // di atas warna bubble, bukan cuma opacity) + border kiri warna aksen yang beda
    // dari teks, biar keliatan jelas ini "kotak referensi", bukan bagian dari pesan baru.
    var boxClasses = msg.is_mine
        ? 'bg-black/10 border-secondary-900/60'
        : 'bg-black/5 dark:bg-black/20 border-primary-500';
    var nameClasses = msg.is_mine ? 'text-on-primary/80' : 'text-primary-700 dark:text-primary-400';
    var snippetClasses = msg.is_mine ? 'text-on-primary/70' : 'text-gray-500 dark:text-gray-400';

    return '<div class="mb-1.5 pl-2.5 py-1 border-l-4 rounded-r ' + boxClasses + '">' +
        '<p class="text-xs font-semibold ' + nameClasses + '">' + escapeHtml(msg.reply_to.sender_name || '') + '</p>' +
        '<p class="text-xs truncate ' + snippetClasses + '">' + label + '</p>' +
        '</div>';
}

    function autoGrowInput() {
        input.style.height = 'auto';
        input.style.height = input.scrollHeight + 'px';
    }
    input.addEventListener('input', autoGrowInput);

    input.addEventListener('focus', function () {
        setTimeout(function () {
            input.scrollIntoView({ block: 'end', behavior: 'smooth' });
        }, 300);
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        }
    });

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    var messageElements = {};

    function tickIconHtml(isRead) {
        if (isRead) {
            return '<i class="fa-solid fa-check-double text-secondary-900" title="Sudah dibaca"></i>';
        }
        return '<i class="fa-solid fa-check text-on-primary/50" title="Terkirim"></i>';
    }

    function initialLetter(name) {
        return (name || '?').trim().charAt(0).toUpperCase();
    }

    function renderMessage(msg) {
        var wrapper = document.createElement('div');
        wrapper.className = 'group flex items-start gap-1.5 ' + (msg.is_mine ? 'justify-end' : 'justify-start');
        if (msg.id) wrapper.dataset.messageId = msg.id;
        wrapper.dataset.mine = msg.is_mine ? '1' : '0';

        var avatarHtml = '<span class="w-8 h-8 shrink-0 rounded-full bg-primary-500 text-on-primary flex items-center justify-center text-xs font-semibold">' +
            initialLetter(msg.sender_name) + '</span>';

        var bubbleShape = msg.is_mine ? 'rounded-s-xl rounded-ee-xl' : 'rounded-e-xl rounded-es-xl';

        // Tombol menu titik-3 (Reply/Forward/Copy). Baru kelihatan jelas pas
        // di-hover (desktop) atau selalu ada di mobile -- data-message-id dipakai
        // event delegation di bawah, bukan listener per-elemen.
        var menuHtml = '<div class="relative shrink-0 self-center">' +
            '<button type="button" class="chat-msg-menu-btn opacity-40 sm:opacity-0 group-hover:opacity-100 text-gray-400 hover:text-gray-700 dark:hover:text-white w-7 h-7 inline-flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700" data-message-id="' + msg.id + '">' +
            '<i class="fa-solid fa-ellipsis-vertical"></i>' +
            '</button>' +
            '<div class="chat-msg-dropdown hidden absolute z-20 ' + (msg.is_mine ? 'right-0' : 'left-0') + ' mt-1 w-36 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg py-1">' +
            '<button type="button" class="chat-msg-action w-full text-left px-3 py-1.5 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600" data-action="reply" data-message-id="' + msg.id + '">Reply</button>' +
            '<button type="button" class="chat-msg-action w-full text-left px-3 py-1.5 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600" data-action="forward" data-message-id="' + msg.id + '">Forward</button>' +
            '<button type="button" class="chat-msg-action w-full text-left px-3 py-1.5 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600" data-action="copy" data-message-id="' + msg.id + '">Copy</button>' +
            '</div>' +
            '</div>';

        wrapper.innerHTML =
            (msg.is_mine ? menuHtml : '') +
            (msg.is_mine ? '' : avatarHtml) +
            '<div class="flex flex-col max-w-[75%] sm:max-w-xs lg:max-w-md leading-1.5 p-3 text-sm ' + bubbleShape + ' ' +
            (msg.is_mine ? 'bg-primary-500 text-on-primary' : 'bg-gray-100 dark:bg-gray-700 dark:text-on-primary text-gray-900') +
            '">' +
            '<div class="flex items-center justify-between gap-2 mb-1">' +
                '<span class="chat-msg-name flex-1 min-w-0 truncate text-xs font-semibold opacity-90"></span>' +
                '<span class="chat-msg-time shrink-0 text-xs opacity-70"></span>' +
            '</div>' +
            replySnippetHtml(msg) +
            attachmentHtml(msg) +
            '<p class="chat-msg-body break-words whitespace-pre-line' + (msg.body ? '' : ' hidden') + '"></p>' +
            (msg.is_mine ? '<span class="chat-msg-tick text-xs opacity-80 self-end mt-1"></span>' : '') +
            '</div>' +
            (msg.is_mine ? avatarHtml : '') +
            (msg.is_mine ? '' : menuHtml);

        wrapper.querySelector('.chat-msg-name').textContent = msg.sender_name || '';
        wrapper.querySelector('.chat-msg-time').textContent = msg.created_at;
        wrapper.querySelector('.chat-msg-body').textContent = msg.body;
        if (msg.is_mine) wrapper.querySelector('.chat-msg-tick').innerHTML = tickIconHtml(!!msg.is_read);

        thread.appendChild(wrapper);

        if (msg.id) messageElements[msg.id] = { el: wrapper, data: msg };
    }

    function markThreadAsRead() {
        Object.keys(messageElements).forEach(function (id) {
            var entry = messageElements[id];
            if (entry.el.dataset.mine !== '1') return;
            var tick = entry.el.querySelector('.chat-msg-tick');
            if (tick) tick.innerHTML = tickIconHtml(true);
        });
    }

    // ---- Reply ----
    var replyBanner = document.getElementById('chat-reply-banner');
    var replyName = document.getElementById('chat-reply-name');
    var replySnippetEl = document.getElementById('chat-reply-snippet');
    var replyCancelBtn = document.getElementById('chat-reply-cancel');
    var replyingTo = null; // simpan seluruh data pesan yang lagi di-reply

    function startReply(msgData) {
        replyingTo = msgData;
        replyName.textContent = msgData.sender_name || '';
        replySnippetEl.textContent = msgData.body ? msgData.body.slice(0, 80) : ('📎 ' + (msgData.attachment_name || 'File'));
        replyBanner.classList.remove('hidden');
        replyBanner.classList.add('flex');
        input.focus();
    }

    function cancelReply() {
        replyingTo = null;
        replyBanner.classList.add('hidden');
        replyBanner.classList.remove('flex');
    }

    replyCancelBtn.addEventListener('click', cancelReply);

    // ---- Forward ----
    var forwardModal = document.getElementById('chat-forward-modal');
    var forwardCloseBtn = document.getElementById('chat-forward-close');
    var forwardingMessageId = null;

    function openForwardModal(messageId) {
        forwardingMessageId = messageId;
        forwardModal.classList.remove('hidden');
        forwardModal.classList.add('flex');
    }

    function closeForwardModal() {
        forwardingMessageId = null;
        forwardModal.classList.add('hidden');
        forwardModal.classList.remove('flex');
    }

    forwardCloseBtn.addEventListener('click', closeForwardModal);
    forwardModal.addEventListener('click', function (e) {
        if (e.target === forwardModal) closeForwardModal(); // klik area gelap di luar kotak modal
    });

    document.querySelectorAll('.chat-forward-contact-row').forEach(function (row) {
        row.addEventListener('click', function () {
            var targetUserId = row.dataset.userId;
            if (!forwardingMessageId) return;

            var formData = new FormData();
            formData.append('forward_message_id', forwardingMessageId);

            fetch('/chat/' + targetUserId + '/messages', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: formData,
            })
                .then(function (res) {
                    return res.json().then(function (data) {
                        if (!res.ok) throw new Error(data.message || 'Gagal forward pesan.');
                        return data;
                    });
                })
                .then(function (msg) {
                    closeForwardModal();
                    if (activeUserId === targetUserId) {
                        renderMessage(msg);
                        thread.scrollTop = thread.scrollHeight;
                    }
                    updateContactPreview(targetUserId, msg.attachment_url && !msg.body ? ('📎 ' + (msg.attachment_name || 'File')) : msg.body);
                })
                .catch(function (err) {
                    alert(err.message);
                });
        });
    });

    // ---- Dropdown titik-3 + aksi Reply/Forward/Copy (event delegation, karena
    // pesan-pesan itu di-render dinamis, bukan hasil render Blade langsung) ----
    document.addEventListener('click', function (e) {
        var menuBtn = e.target.closest('.chat-msg-menu-btn');
        if (menuBtn) {
            var dropdown = menuBtn.nextElementSibling;
            var alreadyOpen = !dropdown.classList.contains('hidden');
            document.querySelectorAll('.chat-msg-dropdown').forEach(function (d) { d.classList.add('hidden'); });
            if (!alreadyOpen) dropdown.classList.remove('hidden');
            return;
        }

        var actionBtn = e.target.closest('.chat-msg-action');
        if (actionBtn) {
            var action = actionBtn.dataset.action;
            var msgId = actionBtn.dataset.messageId;
            var entry = messageElements[msgId];
            document.querySelectorAll('.chat-msg-dropdown').forEach(function (d) { d.classList.add('hidden'); });

            if (!entry) return;

            if (action === 'reply') {
                startReply(entry.data);
            } else if (action === 'forward') {
                openForwardModal(msgId);
            } else if (action === 'copy' && navigator.clipboard) {
                navigator.clipboard.writeText(entry.data.body || '');
            }
            return;
        }

        if (!e.target.closest('.chat-msg-dropdown')) {
            document.querySelectorAll('.chat-msg-dropdown').forEach(function (d) { d.classList.add('hidden'); });
        }
    });

    function updateContactPreview(userId, text) {
        var row = document.querySelector('.chat-contact-row[data-user-id="' + userId + '"]');
        if (!row) return;
        var preview = row.querySelector('.chat-contact-preview');
        if (preview) preview.textContent = text;
    }

    function clearContactBadge(userId) {
        var row = document.querySelector('.chat-contact-row[data-user-id="' + userId + '"]');
        if (!row) return;
        var badge = row.querySelector('.chat-contact-badge');
        if (badge) { badge.classList.add('hidden'); badge.textContent = ''; }
    }

    function closeConversation(options) {
        options = options || {};
        var wasOpen = activeUserId !== null;

        activeUserId = null;
        messageElements = {};
        cancelReply();
        threadHeader.classList.add('hidden');
        form.classList.add('hidden');
        thread.innerHTML = '<p class="text-center text-sm text-gray-400 mt-10">Pilih kontak di sebelah kiri buat mulai chat.</p>';
        document.querySelectorAll('.chat-contact-row').forEach(function (row) {
            row.classList.remove('bg-gray-50', 'dark:bg-gray-700');
        });

        threadPanel.classList.add('hidden');
        threadPanel.classList.remove('flex');
        contactPanel.classList.remove('hidden');
        contactPanel.classList.add('flex');

        if (options.fromPopState) {
            historyPushed = false;
        } else if (wasOpen && historyPushed) {
            historyPushed = false;
            history.back();
        }
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            closeConversation();
        });
    }

    window.addEventListener('popstate', function () {
        if (activeUserId !== null) {
            closeConversation({ fromPopState: true });
        }
    });

    function loadConversation(userId, userName) {
        activeUserId = String(userId);
        messageElements = {};
        cancelReply();
        threadHeaderName.textContent = userName;
        threadHeader.classList.remove('hidden');
        form.classList.remove('hidden');
        thread.innerHTML = '<p class="text-center text-sm text-gray-400 mt-10">Memuat percakapan...</p>';

        threadPanel.classList.remove('hidden');
        threadPanel.classList.add('flex');
        contactPanel.classList.add('hidden');
        contactPanel.classList.remove('flex');

        if (!historyPushed) {
            history.pushState({ chatThreadOpen: true }, '', location.href);
            historyPushed = true;
        }

        fetch('/chat/' + userId + '/messages')
            .then(function (res) { return res.json(); })
            .then(function (data) {
                thread.innerHTML = '';
                if (data.messages.length === 0) {
                    thread.innerHTML = '<p class="text-center text-sm text-gray-400 mt-10">Belum ada pesan. Mulai chat sekarang!</p>';
                } else {
                    data.messages.forEach(renderMessage);
                }
                thread.scrollTop = thread.scrollHeight;
                clearContactBadge(userId);
                window.dispatchEvent(new CustomEvent('chat:unread-count-changed', { detail: { count: data.unread_count } }));
            });
    }

    document.querySelectorAll('.chat-contact-row').forEach(function (row) {
        row.addEventListener('click', function () {
            loadConversation(row.dataset.userId, row.dataset.userName);
        });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!activeUserId || (!input.value.trim() && !selectedFile)) return;

        var body = input.value.trim();
        var fileToSend = selectedFile;
        var replyToIdToSend = replyingTo ? replyingTo.id : null;

        input.value = '';
        autoGrowInput();
        clearAttachment();
        cancelReply();

        var formData = new FormData();
        formData.append('body', body);
        if (fileToSend) formData.append('attachment', fileToSend);
        if (replyToIdToSend) formData.append('reply_to_id', replyToIdToSend);

        fetch('/chat/' + activeUserId + '/messages', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                // Sengaja GAK set Content-Type manual -- browser yang nentuin
                // "multipart/form-data; boundary=..." otomatis buat FormData.
            },
            body: formData,
        })
            .then(function (res) {
                return res.json().then(function (data) {
                    // PENTING: kalau request-nya gagal (validasi, file kegedean, dst),
                    // JANGAN dianggap pesan beneran & di-render -- sebelumnya ini yang
                    // bikin muncul bubble kosong/rusak pas upload ditolak server.
                    if (!res.ok) {
                        throw new Error(data.message || 'Gagal mengirim pesan.');
                    }
                    return data;
                });
            })
            .then(function (msg) {
                renderMessage(msg);
                thread.scrollTop = thread.scrollHeight;
                updateContactPreview(activeUserId, msg.attachment_url && !body ? ('📎 ' + (msg.attachment_name || 'File')) : body);
            })
            .catch(function (err) {
                alert(err.message);
                // Kembaliin draft-nya biar gak ilang, user tinggal coba lagi.
                input.value = body;
                autoGrowInput();
            });
    });

    window.addEventListener('chat:message-received', function (e) {
        var msg = e.detail;

        if (activeUserId && String(msg.sender_id) === activeUserId) {
            renderMessage({
                id: msg.id, body: msg.body, is_mine: false, sender_name: msg.sender_name, created_at: msg.created_at,
                attachment_url: msg.attachment_url, attachment_name: msg.attachment_name, is_image: msg.is_image,
                attachment_size_formatted: msg.attachment_size_formatted, reply_to: msg.reply_to,
            });
            thread.scrollTop = thread.scrollHeight;
            fetch('/chat/' + activeUserId + '/messages')
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    window.dispatchEvent(new CustomEvent('chat:unread-count-changed', { detail: { count: data.unread_count } }));
                });
        } else {
            var badge = document.querySelector('.chat-contact-row[data-user-id="' + msg.sender_id + '"] .chat-contact-badge');
            if (badge) {
                var current = parseInt(badge.textContent || '0', 10) || 0;
                badge.textContent = current + 1;
                badge.classList.remove('hidden');
            }
        }

        updateContactPreview(msg.sender_id, msg.attachment_url && !msg.body ? ('📎 ' + (msg.attachment_name || 'File')) : msg.body);
    });

    window.addEventListener('chat:messages-read', function (e) {
        if (activeUserId && String(e.detail.reader_id) === activeUserId) {
            markThreadAsRead();
        }
    });

    var searchInput = document.getElementById('chat-contact-search');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var keyword = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('.chat-contact-row').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().indexOf(keyword) === -1 ? 'none' : '';
            });
        });
    }
});
</script>
@endsection