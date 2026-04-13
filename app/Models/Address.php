<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'name', 'postal_code', 'prefecture',
        'city', 'address1', 'address2', 'phone', 'is_default',
    ];

    protected $casts = ['is_default' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }

    public function fullAddress(): string
    {
        return "〒{$this->postal_code} {$this->prefecture}{$this->city}{$this->address1}"
            . ($this->address2 ? " {$this->address2}" : '');
    }
}
