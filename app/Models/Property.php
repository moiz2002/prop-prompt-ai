<?php

namespace App\Models;

use App\Enums\PropertyType;
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    protected $fillable = [
        'job_id',
        'raw_input',
        'status',
        'name',
        'address',
        'price',
        'asking_price',
        'city',
        'state',
        'country',
        'bedrooms',
        'bathrooms',
        'property_type',
    ];

    protected $casts = [
        'property_type' => PropertyType::class,
    ];
}
