<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expence extends Model
{
    use HasFactory;

    protected $table = 'expences';

    protected $guarded = [];

    public function images()
    {
        return $this->hasMany(ExpenceImage::class);
    }
}
