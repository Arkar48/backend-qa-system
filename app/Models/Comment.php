<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'idea_id',
        'user_id',
        'content',
        'is_annoymous',
        'is_deleted',
    ];

    protected $casts = [
        'is_annoymous' => 'boolean',
        'is_deleted' => 'boolean',
    ];

    public function idea()
    {
        return $this->belongsTo(Idea::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
