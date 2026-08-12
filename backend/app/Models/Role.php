<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
    ];

    public function users(): HasMany // Bir rol birden fazla kullanıcıya verilebileceği için hasMany kullandık.
    {
        return $this->hasMany(User::class);
    }

}
