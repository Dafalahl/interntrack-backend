<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderProfile extends Model
{
    protected $fillable = [
        'user_id', 'company_name', 'tagline', 'industry', 'company_size',
        'founded_year', 'description', 'address', 'city', 'maps_url',
        'website', 'contact_phone', 'photo_url',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}