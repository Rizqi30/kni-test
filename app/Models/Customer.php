<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'email',
        'credit_limit',
        'credit_used',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function creditLedgers(): HasMany
    {
        return $this->hasMany(CreditLedger::class);
    }

    public function availableCredit(): int
    {
        return max(0, $this->credit_limit - $this->credit_used);
    }
}
