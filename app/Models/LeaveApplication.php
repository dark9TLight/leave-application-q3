<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LeaveApplication extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Not Approved',
    ];

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'application_date',
        'other_leave_description',
        'status',
        'employee_signed_at',
        'total_days',
        'remarks_comments',
    ];

    protected function casts(): array
    {
        return [
            'application_date' => 'date',
            'employee_signed_at' => 'datetime',
            'total_days' => 'decimal:2',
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

    public function details(): HasMany
    {
        return $this->hasMany(LeaveApplicationDetail::class);
    }

    public function approval(): HasOne
    {
        return $this->hasOne(Approval::class);
    }

    public function supportingDocuments(): HasMany
    {
        return $this->hasMany(SupportingDocument::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'text-bg-success',
            'rejected' => 'text-bg-danger',
            default => 'text-bg-warning',
        };
    }
}
