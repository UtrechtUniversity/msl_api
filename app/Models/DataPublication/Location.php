<?php

namespace App\Models\DataPublication;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name'
    ];

    public function dataPublication()
    {
        return $this->belongsTo(DataPublication::class);
    }
}
