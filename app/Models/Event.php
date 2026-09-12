<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Payment;

class Event extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'total' => 'decimal:2',
        'advance' => 'decimal:2',
    ];

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function refreshPaymentStatus()
    {
        $paid = (float) $this->payments()->sum('amount');
        $advance = (float) $this->payments()->where('payment_type', 'advance')->sum('amount');
        $total = (float) ($this->total ?? 0);
        $status = $paid <= 0 ? 'Pending' : ($total > 0 && $paid + 0.009 >= $total ? 'Fully Paid' : 'Partially Paid');

        $this->update([
            'advance' => $advance,
            'payment_status' => $status,
        ]);

        return $this;
    }
}
