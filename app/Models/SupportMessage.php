<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'account_type',
        'subject',
        'message',
        'is_read',
        'reply_message',
        'replied_at',
        'replied_by_admin_id',
    ];

    public function repliedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by_admin_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'replied_at' => 'datetime',
        ];
    }
}
