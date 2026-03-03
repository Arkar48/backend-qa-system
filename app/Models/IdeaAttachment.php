<?php

namespace App\Models;

use App\Models\Idea;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class IdeaAttachment extends Model
{
    protected $table = 'attachments';

    protected $fillable = [
        'idea_id',
        'file_path',
        'file_name',
        'is_deleted',
    ];

    protected $casts = [
        'is_deleted' => 'boolean',
    ];

    protected $appends = [
        'url',
    ];

    public function getUrlAttribute(): string
    {
        return Storage::url($this->file_path);
    }

    public function idea()
    {
        return $this->belongsTo(Idea::class);
    }
}
