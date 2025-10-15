<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',          
        'staff_id',        
        'appointment_date',
        'appointment_time',
        'type',
        'status',
        'notes',
        'archive',
    ];

    // Patient (user)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Staff (doctor/nurse, also from users)
    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function scopeActive($query)
    {
        return $query->where('archive', 0);
    }

    public function scopeArchived($query)
    {
        return $query->where('archive', 1);
    }
}
