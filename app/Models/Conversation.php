<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    use SoftDeletes;

    use HasFactory;

    protected $fillable = ['user_one_id', 'user_two_id', 'last_message_at'];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function userOne()
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo()
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    /**
     * User lawan bicara, relatif terhadap $currentUserId.
     */
    public function otherUser($currentUserId)
    {
        return $this->user_one_id == $currentUserId ? $this->userTwo : $this->userOne;
    }

    /**
     * Cari (atau buat baru) percakapan 1-on-1 antara 2 user.
     * user_one_id/user_two_id dinormalisasi (yang lebih kecil selalu di user_one_id)
     * biar percakapan A<->B gak pernah kebuat dobel arah.
     */
    public static function between($userAId, $userBId)
    {
        $min = min($userAId, $userBId);
        $max = max($userAId, $userBId);

        // withTrashed: the pair is unique in the DB, so reuse a soft-deleted row.
        $conversation = static::withTrashed()->firstOrCreate([
            'user_one_id' => $min,
            'user_two_id' => $max,
        ]);

        if ($conversation->trashed()) {
            $conversation->restore();
        }

        return $conversation;
    }
}
