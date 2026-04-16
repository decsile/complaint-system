<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    protected $table = 'user_profiles';

    protected $fillable = [
        'telegram_id',
        'full_name',
        'phone',
    ];

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }
}
