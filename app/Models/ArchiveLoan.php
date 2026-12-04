<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchiveLoan extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'archive_file_id',
        'archive_box_id',
        'user_id',
        'borrower_name',
        'borrower_division',
        'borrower_phone',
        'loan_date',
        'due_date',
        'return_date',
        'status',
        'purpose',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function booted(): void
    {
        static::creating(function (self $loan): void {
            if (empty($loan->user_id) && auth()->check()) {
                $loan->user_id = auth()->id();
            }

            if (empty($loan->loan_date)) {
                $loan->loan_date = now();
            }

            if (empty($loan->due_date)) {
                $loan->due_date = now()->addDays(7);
            }
        });
    }

    /**
     * Relasi ke Berkas yang dipinjam.
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(ArchiveFile::class, 'archive_file_id');
    }

    /**
     * Relasi ke Boks yang dipinjam.
     */
    public function box(): BelongsTo
    {
        return $this->belongsTo(ArchiveBox::class, 'archive_box_id');
    }

    /**
     * Petugas yang mencatat peminjaman.
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Cek apakah peminjaman telah melewati batas waktu pengembalian.
     */
    public function getIsOverdueAttribute(): bool
    {
        if ($this->status === 'Kembali' || ! empty($this->return_date)) {
            return false;
        }

        return $this->due_date ? Carbon::parse($this->due_date)->isPast() : false;
    }

    /**
     * Label status peminjaman terkini.
     */
    public function getStatusLabelAttribute(): string
    {
        if ($this->status === 'Kembali') {
            return 'Sudah Kembali';
        }

        if ($this->is_overdue) {
            return 'Terlambat';
        }

        return 'Sedang Dipinjam';
    }

    /**
     * Warna badge status.
     */
    public function getStatusColorAttribute(): string
    {
        if ($this->status === 'Kembali') {
            return 'success';
        }

        if ($this->is_overdue) {
            return 'danger';
        }

        return 'warning';
    }

    /**
     * Target nama berkas / boks yang dipinjam.
     */
    public function getTargetItemAttribute(): string
    {
        if ($this->file) {
            return "Berkas No. {$this->file->file_number} (".($this->file->box ? "Boks {$this->file->box->box_number}" : '').") - {$this->file->description}";
        }

        if ($this->box) {
            return "Boks {$this->box->box_number} ({$this->box->division} - {$this->box->year})";
        }

        return 'Arsip Tidak Teridentifikasi';
    }

    /**
     * Scope peminjaman aktif (belum kembali).
     */
    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'Kembali')->whereNull('return_date');
    }

    /**
     * Scope peminjaman yang sudah kembali.
     */
    public function scopeReturned($query)
    {
        return $query->where('status', 'Kembali')->orWhereNotNull('return_date');
    }

    /**
     * Scope peminjaman terlambat.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', '!=', 'Kembali')
            ->whereNull('return_date')
            ->where('due_date', '<', now()->toDateString());
    }
}
