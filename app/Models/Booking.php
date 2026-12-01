<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'campsite_id', 'camp_lot_id', 'user_id', 'guest_name',
        'guest_email', 'guest_phone', 'check_in', 'check_out', 'nights', 'guests',
        'subtotal', 'deposit', 'fees', 'total', 'status', 'payment_status',
        'toyyibpay_bill_code', 'toyyibpay_refno', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'nights' => 'integer',
            'guests' => 'integer',
            'subtotal' => 'decimal:2',
            'deposit' => 'decimal:2',
            'fees' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function campsite()
    {
        return $this->belongsTo(Campsite::class);
    }

    public function lot()
    {
        return $this->belongsTo(CampLot::class, 'camp_lot_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLabel(): string
    {
        return __('booking.status.'.$this->status);
    }

    public function paymentStatusLabel(): string
    {
        return __('booking.payment_status.'.$this->payment_status);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }
}
