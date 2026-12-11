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
        'payment_option', 'payable_amount', 'paid_amount',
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
            'payable_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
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
        return in_array($this->payment_status, ['paid', 'deposit_paid'], true);
    }

    public function isFullyPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function payableAmount(): float
    {
        return (float) ($this->payable_amount ?? $this->total);
    }

    public function paidAmount(): float
    {
        if ($this->isFullyPaid()) {
            return (float) ((float) $this->paid_amount > 0 ? $this->paid_amount : $this->total);
        }

        return (float) $this->paid_amount;
    }

    public function balanceDue(): float
    {
        return max(0.0, round((float) $this->total - $this->paidAmount(), 2));
    }
}
