<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = ['book_id', 'borrower_name', 'borrower_reference', 'due_on', 'loaned_at', 'issued_by'];

    protected function casts(): array
    {
        return [
            'due_on' => 'date:Y-m-d',
            'loaned_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }
}
