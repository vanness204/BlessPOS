<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'tenant_id', 'user_id', 'name', 'position', 'phone', 'hire_date', 'last_working_date',
        'employment_status', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'last_working_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function getEmploymentStatusLabelAttribute(): string
    {
        return match ($this->employment_status) {
            'contract' => 'Kontrak',
            'permanent' => 'Tetap',
            default => 'Newbie',
        };
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
