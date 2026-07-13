<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Session extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'training_sessions';

    protected $fillable = [
        'member_id',
        'trainer_id',
        'backup_trainer_id',
        'session_package_sale_id',
        'program',
        'level',
        'session_date',
        'session_time',
        'status',
        'remarks',
        'conducted_at',
        'conducted_by',
        'cancelled_by',
        'cancelled_at',
        'credit_restored',
    ];

    protected $casts = [
        'session_date'   => 'date',
        'conducted_at'   => 'datetime',
        'cancelled_at'   => 'datetime',
        'credit_restored'=> 'boolean',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function trainer()
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function backupTrainer()
    {
        return $this->belongsTo(User::class, 'backup_trainer_id');
    }

    public function packageSale()
    {
        return $this->belongsTo(SessionPackageSale::class, 'session_package_sale_id');
    }

    public function conductedBy()
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('session_date', today());
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByTrainer($query, int $trainerId)
    {
        return $query->where('trainer_id', $trainerId);
    }

    public function getFormattedTimeAttribute(): string
    {
        return date('h:i A', strtotime($this->session_time));
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'confirmed'   => 'badge-confirmed',
            'conducted'   => 'badge-conducted',
            'pending'     => 'badge-pending',
            'cancelled'   => 'badge-cancelled',
            'no_show'     => 'badge-noshow',
            'rescheduled' => 'badge-rescheduled',
            default       => 'badge-secondary',
        };
    }
}
