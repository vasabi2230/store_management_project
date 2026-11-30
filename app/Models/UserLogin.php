<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserLogin extends Model
{
    protected $table = 'tbl_user_logins';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'login_at',
        'last_seen_at',
        'logout_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'login_at'     => 'datetime',
        'last_seen_at' => 'datetime',
        'logout_at'    => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}