<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Receipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'filename',
        'path',
        'file_hash',
        'file_size',
        'generated_at',
        'location_id',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'file_size' => 'integer',
    ];

    /**
     * Get the transaction that owns the receipt.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Get the full URL to the receipt file.
     */
    public function getUrlAttribute(): string
    {
        return Storage::url($this->path);
    }

    /**
     * Get the download URL for the receipt.
     */
    public function getDownloadUrlAttribute(): string
    {
        return route('receipts.download', $this->id);
    }

    /**
     * Generate unique filename for receipt.
     */
    public static function generateFilename(Transaction $transaction): string
    {
        $timestamp = now()->format('YmdHis');
        $code = Str::slug($transaction->code);
        return "struk-{$code}-{$timestamp}.pdf";
    }

    /**
     * Generate file path for storage.
     */
    public static function generatePath(string $filename): string
    {
        $date = now()->format('Y/m/d');
        return "receipts/{$date}/{$filename}";
    }

    /**
     * Calculate file hash for deduplication.
     */
    public static function calculateHash(string $content): string
    {
        return hash('sha256', $content);
    }

    /**
     * Delete the actual file when model is deleted.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::deleting(function (Receipt $receipt) {
            Storage::delete($receipt->path);
        });
    }
}