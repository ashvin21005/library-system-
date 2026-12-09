<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Database\Factories\BorrowTransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BorrowTransaction extends Model
{
    /** @use HasFactory<BorrowTransactionFactory> */
    use HasFactory;

    protected $fillable = [
        'book_copy_id',
        'borrower_id',
        'issued_by',
        'received_by',
        'borrow_date',
        'due_date',
        'return_date',
        'renewal_count',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'borrow_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
            'status' => LoanStatus::class,
            'fine_amount' => 'decimal:2',
        ];
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', LoanStatus::Open);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', LoanStatus::Open)
            ->whereDate('due_date', '<', now()->toDateString());
    }

    public function scopeDueToday(Builder $query): Builder
    {
        return $query->where('status', LoanStatus::Open)
            ->whereDate('due_date', now()->toDateString());
    }
}
