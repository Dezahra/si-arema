<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'leader_title',
        'description',
    ];

    /**
     * Get the archive boxes belonging to this division.
     */
    public function boxes(): HasMany
    {
        return $this->hasMany(ArchiveBox::class, 'division_id');
    }
}
