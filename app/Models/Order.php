<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory;
    protected $fillable = [
        'user_id',
        'total_price',
        'status',
        'payment_method',
        'payment_status',
        'payment_transaction_id',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function statusColor(): string
    {
        return match($this->status){
            'pending' => 'bg-yellow-500 text-yellow-900 dark:text-yellow-100',
            'completed' => 'bg-green-500 text-green-900 dark:text-green-100',
            'cancelled' => 'bg-red-500 text-red-900 dark:text-red-100',
            default => 'bg-gray-500 text-gray-900 dark:text-gray-100',
        };
    }
    public function products():BelongsToMany
    {
        return $this->belongsToMany(Product::class)
        ->withPivot('quantity', 'price')
        ->withTimestamps();
    }
}
