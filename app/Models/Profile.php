<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_name',
        'gender',
        'address',
        'birthday',
        'avatar',
        'phone',
    ];

    /**
     * Quan hệ nghịch đảo: Profile thuộc về một User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Lấy đường dẫn URL của avatar
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar) {
            if (file_exists(public_path('uploads/' . $this->avatar))) {
                return asset('uploads/' . $this->avatar);
            }
            if (file_exists(public_path('uploads/avatars/' . basename($this->avatar)))) {
                return asset('uploads/avatars/' . basename($this->avatar));
            }
            if (Storage::disk('public')->exists($this->avatar)) {
                return asset('storage/' . $this->avatar);
            }
        }

        return null;
    }
}
