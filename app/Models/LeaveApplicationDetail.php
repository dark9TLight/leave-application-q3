<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveApplicationDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'leave_application_id',
        'leave_start_date',
        'leave_end_date',
        'number_of_days_taken',
        'reason_for_application',
    ];

    protected function casts(): array
    {
        return [
            'leave_start_date' => 'date',
            'leave_end_date' => 'date',
            'number_of_days_taken' => 'decimal:2',
        ];
    }

    public function leaveApplication(): BelongsTo
    {
        return $this->belongsTo(LeaveApplication::class);
    }
}
