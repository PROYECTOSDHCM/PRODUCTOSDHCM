<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trade extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'currency_pair',
        'type',
        'entry_price',
        'exit_price',
        'lots',
        'profit_loss',
        'traded_at',
    ];

    protected function casts(): array
    {
        return [
            'traded_at'   => 'date',
            'entry_price' => 'decimal:5',
            'exit_price'  => 'decimal:5',
            'lots'        => 'decimal:2',
            'profit_loss' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }

    public function getStatusAttribute(): string
    {
        return $this->exit_price === null ? 'open' : 'closed';
    }
}
