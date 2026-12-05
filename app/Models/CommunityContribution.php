<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityContribution extends Model
{
    protected $fillable = [
        'user_id',
        'author_name',
        'slug',
        'title',
        'area',
        'area_label',
        'format_label',
        'description',
        'file_path',
        'original_filename',
        'file_size_bytes',
        'downloads_count',
        'status',
        'moderation_note',
        'reviewed_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'file_size_bytes' => 'integer',
            'downloads_count' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
