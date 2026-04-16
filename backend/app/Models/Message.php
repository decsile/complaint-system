<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'messages';

    protected $fillable = [
        'complaint_id',
        'sender_type',
        'text',
        'operator_id'
    ];

    public function complaint()
    {
        return $this->belongsTo(Complaint::class);
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }
}
