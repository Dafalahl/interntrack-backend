<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id', 'nim', 'prodi', 'gpa', 'cv_path', 'free_schedule',
        'full_name', 'headline', 'bio', 'university', 'major', 'skills',
        'availability', 'portfolio_url', 'phone', 'city', 'photo_url',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}