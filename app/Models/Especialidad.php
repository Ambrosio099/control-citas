<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property-read Pivot $pivot
 */
class Especialidad extends Model
{
    protected $table = 'especialidades';

    protected $fillable = [
        'nombre',
    ];

    /**
     * @return BelongsToMany<User, $this>
     */
    public function medicos(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'especialidad_user',
            'especialidad_id',
            'user_id'
        )
            ->where('users.role', 'doctor')
            ->withPivot('principal')
            ->withTimestamps();
    }
}
