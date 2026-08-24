<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'name',
    ];

    public function users(): HasMany
    {
        // Bir departmanda birden fazla kullanıcı bulunabileceği için burada da hasMany kullandık.
        return $this->hasMany(User::class);
    }

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }

}
