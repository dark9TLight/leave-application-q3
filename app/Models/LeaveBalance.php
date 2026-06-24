<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'leave_year',
        'entitlement_days',
        'days_taken_to_date',
        'balance_days',
    ];

    protected function casts(): array
    {
        return [
            'leave_year' => 'integer',
            'entitlement_days' => 'decimal:2',
            'days_taken_to_date' => 'decimal:2',
            'balance_days' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
