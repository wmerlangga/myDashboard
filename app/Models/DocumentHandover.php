<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentHandover extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'handover_date' => 'date',
        'handed_over_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(DocumentHandoverItem::class)->orderBy('id');
    }

    public function handedOverBy()
    {
        return $this->belongsTo(User::class, 'handed_over_by')->withTrashed();
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by')->withTrashed();
    }

    public function getSettings(): array
    {
        return config("document_handover.directions.{$this->direction}");
    }

    // Closed means received and every document was OK
    public function isClosed(): bool
    {
        return $this->received_at !== null && $this->items->every(function ($item) {
            return $item->is_ok === true;
        });
    }

    public function canActAs(User $user, string $side): bool
    {
        return $user->isAdministrator()
            || optional($user->department)->name === $this->getSettings()[$side];
    }
}
