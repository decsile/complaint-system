<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\ComplaintStatus;

class Complaint extends Model
{
    protected $table = 'complaints';

    protected $fillable = [
        'user_external_id',
        'user_profile_id',
        'operator_id',
        'last_message_at',
        'status',
    ];

    protected $casts = [
        'status' => ComplaintStatus::class,
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserProfile::class, 'user_external_id', 'telegram_id');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            ComplaintStatus::NEW->value,
            ComplaintStatus::IN_PROGRESS->value,
        ]);
    }
}
