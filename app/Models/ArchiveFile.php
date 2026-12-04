<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArchiveFile extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'archive_box_id',
        'user_id',
        'file_number',
        'processing_unit',
        'classification_code',
        'description',
        'created_year',
        'quantity',
        'condition',
        'storage_media',
        'active_retention',
        'inactive_retention',
        'final_disposition',
        'disposal_date',
        'disposal_reference',
        'disposal_witnesses',
        'disposal_notes',
        'security_classification',
        'access_rights',
        'file_path',
        'document_date',
        'title',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_number' => 'integer',
            'created_year' => 'integer',
            'document_date' => 'date',
            'disposal_date' => 'date',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function booted(): void
    {
        static::creating(function (self $file): void {
            if (empty($file->user_id) && auth()->check()) {
                $file->user_id = auth()->id();
            }

            if (empty($file->description) && ! empty($file->title)) {
                $file->description = $file->title;
            } elseif (empty($file->title) && ! empty($file->description)) {
                $file->title = $file->description;
            }

            if (empty($file->final_disposition) && $file->isPermanentAccount()) {
                $file->final_disposition = 'Permanen';
            }
        });

        static::saving(function (self $file): void {
            if (empty($file->final_disposition) && $file->isPermanentAccount()) {
                $file->final_disposition = 'Permanen';
            }
        });
    }

    /**
     * Fallback title to description if not explicitly set.
     */
    public function getTitleAttribute(?string $value): ?string
    {
        return $value ?: $this->description;
    }

    /**
     * Get the archive box that owns this file.
     */
    public function box(): BelongsTo
    {
        return $this->belongsTo(ArchiveBox::class, 'archive_box_id');
    }

    /**
     * Get the user who registered this archive file.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the loan history of this file.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(ArchiveLoan::class, 'archive_file_id');
    }

    /**
     * Get the effective creation year of the document.
     */
    public function getEffectiveYearAttribute(): int
    {
        return $this->created_year ?: ($this->box?->year ?: (int) date('Y'));
    }

    /**
     * Get the last year this archive is classified as Active.
     */
    public function getActiveUntilYearAttribute(): int
    {
        $retention = is_numeric($this->active_retention) ? (int) $this->active_retention : 3;

        return $this->effective_year + $retention;
    }

    /**
     * Get the last year this archive is classified as Inactive before disposal/review.
     */
    public function getInactiveUntilYearAttribute(): int
    {
        $activeRetention = is_numeric($this->active_retention) ? (int) $this->active_retention : 3;
        $inactiveRetention = is_numeric($this->inactive_retention) ? (int) $this->inactive_retention : 7;

        return $this->effective_year + $activeRetention + $inactiveRetention;
    }

    /**
     * Determine if the file description indicates a permanent / non-disposable archive (e.g. Output dan Akun 35***).
     */
    public function isPermanentAccount(): bool
    {
        $text = ($this->description ?? '').' '.($this->title ?? '');

        return (bool) preg_match('/(?:Output\s*(?:dan|&|,)?\s*Akun|Akun|Output)\s*[:.\s-]*35\d*/i', $text);
    }

    /**
     * Get the calculated JRA retention status string.
     */
    public function getRetentionStatusAttribute(): string
    {
        if ($this->final_disposition === 'Dimusnahkan') {
            return 'Telah Dimusnahkan';
        }

        if (! empty($this->final_disposition)) {
            $upper = strtoupper(trim($this->final_disposition));
            if (str_contains($upper, 'PERMANEN') || str_contains($upper, 'SERAH')) {
                return 'Permanen';
            }
            if (str_contains($upper, 'MUSNAH')) {
                return 'Usul Musnah';
            }
            if (str_contains($upper, 'NILAI') || str_contains($upper, 'TINJAU')) {
                return 'Dinilai Kembali';
            }
        }

        if ($this->isPermanentAccount()) {
            return 'Permanen';
        }

        $currentYear = (int) date('Y');
        if ($currentYear <= $this->active_until_year) {
            return 'Aktif';
        } elseif ($currentYear <= $this->inactive_until_year) {
            return 'Inaktif';
        } else {
            return 'Usul Musnah';
        }
    }

    /**
     * Get Filament color token for retention status badge.
     */
    public function getRetentionColorAttribute(): string
    {
        return match ($this->retention_status) {
            'Aktif' => 'success',
            'Inaktif' => 'warning',
            'Usul Musnah' => 'danger',
            'Permanen' => 'info',
            'Telah Dimusnahkan' => 'gray',
            default => 'gray',
        };
    }

    /**
     * Scope for Active archives.
     */
    public function scopeActive($query)
    {
        $currentYear = (int) date('Y');

        return $query->where(function ($sub) use ($currentYear) {
            $sub->where('final_disposition', 'Aktif')
                ->orWhere(function ($q) use ($currentYear) {
                    $q->whereNull('final_disposition')
                        ->where('description', 'not like', '%Output dan Akun 35%')
                        ->where('description', 'not like', '%Output dan Akun: 35%')
                        ->where('description', 'not like', '%Akun 35%')
                        ->where('description', 'not like', '%Output 35%')
                        ->whereRaw('(COALESCE(created_year, ?) + CAST(COALESCE(active_retention, 3) AS UNSIGNED)) >= ?', [$currentYear, $currentYear]);
                });
        });
    }

    /**
     * Scope for Inactive archives.
     */
    public function scopeInactive($query)
    {
        $currentYear = (int) date('Y');

        return $query->where(function ($sub) use ($currentYear) {
            $sub->where('final_disposition', 'Inaktif')
                ->orWhere(function ($q) use ($currentYear) {
                    $q->whereNull('final_disposition')
                        ->where('description', 'not like', '%Output dan Akun 35%')
                        ->where('description', 'not like', '%Output dan Akun: 35%')
                        ->where('description', 'not like', '%Akun 35%')
                        ->where('description', 'not like', '%Output 35%')
                        ->whereRaw('(COALESCE(created_year, ?) + CAST(COALESCE(active_retention, 3) AS UNSIGNED)) < ?', [$currentYear, $currentYear])
                        ->whereRaw('(COALESCE(created_year, ?) + CAST(COALESCE(active_retention, 3) AS UNSIGNED) + CAST(COALESCE(inactive_retention, 7) AS UNSIGNED)) >= ?', [$currentYear, $currentYear]);
                });
        });
    }

    /**
     * Scope for archives due for disposal (excludes permanent and already destroyed files).
     */
    public function scopeDueForDisposal($query)
    {
        $currentYear = (int) date('Y');

        return $query->where(function ($sub) use ($currentYear) {
            $sub->where('final_disposition', 'Musnah')
                ->orWhere(function ($q) use ($currentYear) {
                    $q->whereNull('final_disposition')
                        ->where('description', 'not like', '%Output dan Akun 35%')
                        ->where('description', 'not like', '%Output dan Akun: 35%')
                        ->where('description', 'not like', '%Akun 35%')
                        ->where('description', 'not like', '%Output 35%')
                        ->whereRaw('(COALESCE(created_year, ?) + CAST(COALESCE(active_retention, 3) AS UNSIGNED) + CAST(COALESCE(inactive_retention, 7) AS UNSIGNED)) < ?', [$currentYear, $currentYear]);
                });
        })->where(function ($q) {
            $q->whereNull('final_disposition')
                ->orWhereNotIn('final_disposition', ['Permanen', 'Dimusnahkan']);
        });
    }

    /**
     * Scope for archives that have been officially destroyed.
     */
    public function scopeDestroyed($query)
    {
        return $query->where('final_disposition', 'Dimusnahkan');
    }

    /**
     * Scope for Permanent archives (e.g. Output dan Akun 35*** or final_disposition = 'Permanen').
     */
    public function scopePermanent($query)
    {
        return $query->where(function ($q) {
            $q->where('final_disposition', 'Permanen')
                ->orWhere('description', 'like', '%Output dan Akun 35%')
                ->orWhere('description', 'like', '%Output dan Akun: 35%')
                ->orWhere('description', 'like', '%Akun 35%')
                ->orWhere('description', 'like', '%Output 35%');
        });
    }
}
