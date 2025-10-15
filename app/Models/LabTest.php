<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTest extends Model
{
    use HasFactory;

    protected $primaryKey = 'test_code';      
    public $incrementing = false;               
    protected $keyType = 'string'; 

    protected $fillable = [
        'test_code',
        'student_name',
        'blood_type',
        'sex',
        'age',
        'color',
        'transparency',
        'rbc',
        'wbc',
        'platelet',
        'neutrophils',
        'lymphocytes',
        'eosinophils',
        'basophils',
        'protein',
        'specific_gravity',
        'glucose',
        'hemoglobin',
        'hematocrit',
        'monocytes',
        'xray_image_path',
        'archive',
        'status',
    ];

    public function getRouteKeyName()
    {
        return 'test_code';
    }

    public function getXrayImageUrlAttribute()
    {
        return $this->xray_image_path ? asset('storage/' . $this->xray_image_path) : null;
    }
}
