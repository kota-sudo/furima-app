<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayoutRequest extends Model
{
    protected $fillable = [
        'user_id','amount','status',
        'bank_name','bank_branch','bank_account_type',
        'bank_account_number','bank_account_name',
        'admin_note','processed_at',
    ];

    protected $casts = ['processed_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    public function statusLabel(): string
    {
        return match($this->status) {
            'pending'  => '審査中',
            'approved' => '承認済み',
            'rejected' => '却下',
            'paid'     => '振込済み',
            default    => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match($this->status) {
            'pending'  => 'yellow',
            'approved' => 'blue',
            'rejected' => 'red',
            'paid'     => 'green',
            default    => 'gray',
        };
    }
}
