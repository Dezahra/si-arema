<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ArchiveBox extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'division_id',
        'box_number',
        'division',
        'year',
        'rack_number',
        'room_building',
        'rack_location',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function booted(): void
    {
        static::creating(function (self $box): void {
            if (empty($box->uuid)) {
                $box->uuid = (string) Str::uuid();
            }

            if (empty($box->user_id) && auth()->check()) {
                $box->user_id = auth()->id();
            }

            // Sync division string & division_id
            if (! empty($box->division_id) && empty($box->division)) {
                $box->division = Division::find($box->division_id)?->name;
            } elseif (! empty($box->division) && empty($box->division_id)) {
                $matchedId = Division::where('name', $box->division)->value('id');
                if (! $matchedId) {
                    $upper = strtoupper(trim($box->division));
                    if (str_contains($upper, 'UMUM') || str_contains($upper, 'KEUANGAN') || str_contains($upper, 'TATA USAHA')) {
                        $matchedId = Division::where('name', 'Umum')->value('id');
                    } elseif (str_contains($upper, 'SOSIAL')) {
                        $matchedId = Division::where('name', 'Statistik Sosial')->value('id');
                    } elseif (str_contains($upper, 'DISTRIBUSI')) {
                        $matchedId = Division::where('name', 'Statistik Distribusi dan Jasa')->value('id');
                    } elseif (str_contains($upper, 'PRODUKSI')) {
                        $matchedId = Division::where('name', 'Statistik Produksi')->value('id');
                    } elseif (str_contains($upper, 'NER')) {
                        $matchedId = Division::where('name', 'Nerwilis')->value('id');
                    } elseif (str_contains($upper, 'IPDS')) {
                        $matchedId = Division::where('name', 'IPDS')->value('id');
                    }
                }
                $box->division_id = $matchedId;
            }
        });

        static::updating(function (self $box): void {
            if ($box->isDirty('division_id') && ! empty($box->division_id)) {
                $box->division = Division::find($box->division_id)?->name ?? $box->division;
            } elseif ($box->isDirty('division') && ! empty($box->division)) {
                $matchedId = Division::where('name', $box->division)->value('id');
                if (! $matchedId) {
                    $upper = strtoupper(trim($box->division));
                    if (str_contains($upper, 'UMUM') || str_contains($upper, 'KEUANGAN') || str_contains($upper, 'TATA USAHA')) {
                        $matchedId = Division::where('name', 'Umum')->value('id');
                    } elseif (str_contains($upper, 'SOSIAL')) {
                        $matchedId = Division::where('name', 'Statistik Sosial')->value('id');
                    } elseif (str_contains($upper, 'DISTRIBUSI')) {
                        $matchedId = Division::where('name', 'Statistik Distribusi dan Jasa')->value('id');
                    } elseif (str_contains($upper, 'PRODUKSI')) {
                        $matchedId = Division::where('name', 'Statistik Produksi')->value('id');
                    } elseif (str_contains($upper, 'NER')) {
                        $matchedId = Division::where('name', 'Nerwilis')->value('id');
                    } elseif (str_contains($upper, 'IPDS')) {
                        $matchedId = Division::where('name', 'IPDS')->value('id');
                    }
                }
                $box->division_id = $matchedId ?? $box->division_id;
            }
        });
    }

    /**
     * Get the user who created/registered this archive box.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the master division for this archive box.
     */
    public function divisionRelation(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    /**
     * Get the files belonging to the archive box.
     */
    public function files(): HasMany
    {
        return $this->hasMany(ArchiveFile::class, 'archive_box_id');
    }

    /**
     * Get the loan history of this box.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(ArchiveLoan::class, 'archive_box_id');
    }

    /**
     * Get the file number range string (e.g. "1 - 15" or "-").
     */
    public function getFileNumberRangeAttribute(): string
    {
        $min = $this->relationLoaded('files')
            ? $this->files->min('file_number')
            : $this->files()->min('file_number');

        $max = $this->relationLoaded('files')
            ? $this->files->max('file_number')
            : $this->files()->max('file_number');

        if ($min === null || $max === null) {
            return '-';
        }

        if ($min === $max) {
            return (string) $min;
        }

        return "{$min} - {$max}";
    }
}
