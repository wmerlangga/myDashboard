<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\FtpAttachmentService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    /**
     * Halaman utama chat: daftar user (kiri) + thread percakapan (kanan, diisi lewat JS/AJAX).
     */
    public function index()
    {
        $currentUserId = auth()->id();

        $otherUsers = User::where('id', '!=', $currentUserId)->whereNull('supplier_id')->orderBy('name')->get();

        // Ambil semua percakapan milik user ini, key-kan berdasarkan ID lawan bicara
        // biar gampang di-match ke $otherUsers lewat kode (bukan raw SQL join).
        $conversations = Conversation::where('user_one_id', $currentUserId)
            ->orWhere('user_two_id', $currentUserId)
            ->with(['messages' => function ($q) {
                $q->latest()->limit(1);
            }])
            ->get()
            // Buang percakapan "yatim" -- lawan bicaranya udah kehapus dari tabel users
            // (kejadian kalau user dihapus tapi conversations/messages lamanya gak ikut kehapus).
            ->filter(function ($conversation) use ($currentUserId) {
                return $conversation->otherUser($currentUserId) !== null;
            })
            ->keyBy(function ($conversation) use ($currentUserId) {
                return $conversation->otherUser($currentUserId)->id;
            });

        $contacts = $otherUsers->map(function ($user) use ($conversations, $currentUserId) {
            $conversation = $conversations->get($user->id);

            $lastMessage = $conversation ? $conversation->messages->first() : null;

            $unreadCount = $conversation
                ? Message::where('conversation_id', $conversation->id)
                    ->where('sender_id', '!=', $currentUserId)
                    ->whereNull('read_at')
                    ->count()
                : 0;

            return [
                'user' => $user,
                'conversation_id' => $conversation ? $conversation->id : null,
                'last_message' => $lastMessage ? $lastMessage->body : null,
                'last_message_at' => $conversation ? $conversation->last_message_at : null,
                'unread_count' => $unreadCount,
            ];
        })->sortByDesc('last_message_at')->values();

        return view('chat.index', compact('contacts'));
    }

    /**
     * Ambil riwayat pesan dengan $otherUser (AJAX), sekaligus tandai pesan masuk sebagai terbaca.
     */
    public function messages(User $otherUser)
    {
        $currentUserId = auth()->id();

        $conversation = Conversation::between($currentUserId, $otherUser->id);

        $unreadIncoming = $conversation->messages()
            ->where('sender_id', '!=', $currentUserId)
            ->whereNull('read_at')
            ->get();

        if ($unreadIncoming->isNotEmpty()) {
            $conversation->messages()
                ->where('sender_id', '!=', $currentUserId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            // Kabarin real-time ke $otherUser (si pengirim pesan-pesan itu) biar
            // centangnya langsung berubah "sudah dibaca" tanpa dia perlu refresh.
            event(new MessagesRead($otherUser->id, $currentUserId, $conversation->id));
        }

        $messages = $conversation->messages()->with(['sender', 'replyTo.sender'])->get()->map(function ($message) use ($currentUserId) {
            return $this->formatMessage($message, $currentUserId);
        });

        return response()->json([
            'conversation_id' => $conversation->id,
            'messages' => $messages,
            'unread_count' => Message::whereIn('conversation_id', function ($query) use ($currentUserId) {
                $query->select('id')->from('conversations')
                    ->where('user_one_id', $currentUserId)
                    ->orWhere('user_two_id', $currentUserId);
            })->where('sender_id', '!=', $currentUserId)->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Bentuk array response yang seragam buat 1 pesan -- dipakai di messages()
     * dan store(), biar field-nya konsisten (gampang lupa nambahin field baru
     * di satu tempat doang kalau kodenya duplikat).
     */
    private function formatMessage(Message $message, $currentUserId): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'is_mine' => $message->sender_id == $currentUserId,
            'is_read' => $message->read_at !== null,
            'sender_name' => $message->sender->name,
            'created_at' => $message->created_at->format('H:i'),
            'attachment_url' => $message->attachmentUrl(),
            'attachment_name' => $message->attachment_name,
            'attachment_mime' => $message->attachment_mime,
            'attachment_size_formatted' => $message->attachmentSizeFormatted(),
            'is_image' => $message->isImageAttachment(),
            'reply_to' => $message->replyTo ? [
                'id' => $message->replyTo->id,
                'sender_name' => $message->replyTo->sender->name,
                'body' => $message->replyTo->body,
                'is_attachment_only' => empty($message->replyTo->body) && $message->replyTo->hasAttachment(),
                'attachment_name' => $message->replyTo->attachment_name,
            ] : null,
        ];
    }

    /**
     * Kirim pesan baru ke $otherUser (AJAX), lalu broadcast real-time ke channel personal penerima.
     * Body teks opsional kalau ada file/gambar yang dilampirkan (harus ada salah satu).
     * Juga dipakai buat "Reply" (reply_to_id) dan "Forward" (forward_message_id).
     */
    public function store(Request $request, User $otherUser)
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'attachment' => [
                'nullable', 'file', 'max:10240', // maksimal 10MB
                // Rule mimes: udah cukup -- dia ngecek isi ASLI file (bukan cuma
                // ekstensi/nama), jadi gak perlu pengecekan manual tambahan yang
                // malah suka false-positive nolak file office (.xlsx/.docx) karena
                // deteksi mime-nya suka gak konsisten antar OS/PHP fileinfo version.
                'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,zip,txt',
            ],
            'reply_to_id' => ['nullable', 'integer', 'exists:messages,id'],
            'forward_message_id' => ['nullable', 'integer', 'exists:messages,id'],
        ]);

        $currentUserId = auth()->id();

        $conversation = Conversation::between($currentUserId, $otherUser->id);

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentMime = null;
        $attachmentSize = null;
        $body = $data['body'] ?? '';
        $replyToId = null;
        $uploadedPath = null;

        if (! empty($data['forward_message_id'])) {
            // Forward: salin isi pesan sumbernya (harus pesan yang MEMANG bisa
            // diakses user ini -- dia pengirim ATAU penerimanya di conversation asal).
            $source = Message::with('conversation')->find($data['forward_message_id']);
            $canAccessSource = $source && in_array($currentUserId, [
                $source->conversation->user_one_id,
                $source->conversation->user_two_id,
            ], true);

            if (! $canAccessSource) {
                return response()->json(['message' => 'Pesan yang mau di-forward tidak ditemukan.'], 422);
            }

            $body = $body !== '' ? $body : $source->body;
            $attachmentPath = $source->attachment_path;
            $attachmentName = $source->attachment_name;
            $attachmentMime = $source->attachment_mime;
            $attachmentSize = $source->attachment_size;
        } elseif ($request->hasFile('attachment')) {
            $file = $request->file('attachment');

            try {
                $attachmentPath = app(FtpAttachmentService::class)->upload($file, 'chat');
                $uploadedPath = $attachmentPath;
            } catch (RuntimeException $e) {
                return response()->json(['message' => $e->getMessage().' Pesan tidak terkirim.'], 422);
            }
            $attachmentName = $file->getClientOriginalName();
            $attachmentMime = $file->getMimeType();
            $attachmentSize = $file->getSize();
        }

        if (! empty($data['reply_to_id'])) {
            // Reply cuma valid kalau pesan yang di-reply itu ada di PERCAKAPAN YANG SAMA.
            $replyTarget = Message::find($data['reply_to_id']);
            if ($replyTarget && $replyTarget->conversation_id === $conversation->id) {
                $replyToId = $replyTarget->id;
            }
        }

        if ($body === '' && ! $attachmentPath) {
            return response()->json(['message' => 'Pesan atau lampiran wajib diisi salah satu.'], 422);
        }

        try {
            $message = DB::transaction(function () use ($conversation, $currentUserId, $replyToId, $body, $attachmentPath, $attachmentName, $attachmentMime, $attachmentSize) {
                $message = Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $currentUserId,
                    'reply_to_id' => $replyToId,
                    'body' => $body,
                    'attachment_path' => $attachmentPath,
                    'attachment_name' => $attachmentName,
                    'attachment_mime' => $attachmentMime,
                    'attachment_size' => $attachmentSize,
                ]);

                $conversation->update(['last_message_at' => now()]);

                return $message;
            });
        } catch (Throwable $e) {
            app(FtpAttachmentService::class)->delete([$uploadedPath]);
            throw $e;
        }

        $message->load('replyTo.sender');

        event(new MessageSent($message, $otherUser->id));

        return response()->json($this->formatMessage($message, $currentUserId));
    }

    /**
     * Total pesan belum dibaca (buat badge di navbar), dicek berkala lewat JS.
     */
    public function unreadCount()
    {
        $currentUserId = auth()->id();

        $count = Message::whereIn('conversation_id', function ($query) use ($currentUserId) {
            $query->select('id')->from('conversations')
                ->where('user_one_id', $currentUserId)
                ->orWhere('user_two_id', $currentUserId);
        })
            ->where('sender_id', '!=', $currentUserId)
            ->whereNull('read_at')
            ->count();

        return response()->json(['count' => $count]);
    }

    public function showAttachment(Message $message, FtpAttachmentService $attachments)
    {
        $conversation = $message->conversation;
        $participants = $conversation ? [$conversation->user_one_id, $conversation->user_two_id] : [];

        abort_unless($message->hasAttachment() && in_array(auth()->id(), $participants), 404);

        try {
            $temp = $attachments->downloadToTemp($message->attachment_path);
        } catch (RuntimeException $e) {
            abort(404, $e->getMessage());
        }

        $isInline = $message->isImageAttachment() || $message->attachment_mime === 'application/pdf';
        $response = $isInline
            ? response()->file($temp, ['Content-Type' => $message->attachment_mime])
            : response()->download($temp, $message->attachment_name);

        return $response->deleteFileAfterSend(true)->setPrivate();
    }
}
