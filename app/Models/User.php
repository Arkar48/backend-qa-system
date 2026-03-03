<?php

namespace App\Models;

use App\Models\Comment;
use App\Models\Department;
use App\Models\Idea;
use App\Models\Vote;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, HasFactory;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * User belongs to a role
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    } 

    /**
     * User belongs to a department
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * User submits many ideas
     */
    public function ideas()
    {
        return $this->hasMany(Idea::class);
    }

    /**
     * User makes many comments on ideas
     */
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * User votes on many ideas (one per idea)
     */
    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Get the user's latest notifications (Laravel built-in)
     */
    public function notifications()
    {
        return $this->morphMany(Notification::class, 'notifiable')
            ->latest();
    }
}
