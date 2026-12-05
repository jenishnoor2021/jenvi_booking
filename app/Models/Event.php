<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_delete', 0);
    }

    public function scopeApplyOrderTab(Builder $query, string $tab, string $today): Builder
    {
        $paidSql = 'COALESCE((SELECT SUM(amount) FROM payments WHERE payments.event_id = events.id), 0)';
        $totalSql = "CAST(COALESCE(NULLIF(total, ''), '0') AS DECIMAL(12,2))";
        $isPaidSql = "({$totalSql} > 0 AND ({$paidSql} + 0.009 >= {$totalSql} OR payment_status IN ('Done', 'Fully Paid')))";
        $isDueSql = "({$totalSql} <= 0 OR ({$paidSql} + 0.009 < {$totalSql} AND (payment_status IS NULL OR payment_status NOT IN ('Done', 'Fully Paid'))))";

        if ($tab === 'due') {
            return $query->whereDate('date', '<=', $today)->whereRaw($isDueSql);
        }

        if ($tab === 'paid') {
            return $query->whereDate('date', '<=', $today)->whereRaw($isPaidSql);
        }

        if ($tab === 'upcoming') {
            return $query->whereDate('date', '>', $today);
        }

        return $query;
    }

    /**
     * Compute consistent payment totals, balance, and display badge state for an event.
     */
    public function paymentBreakdown(): array
    {
        $total = (float) ($this->total ?? 0);
        $paid = isset($this->payments_sum_amount)
            ? (float) $this->payments_sum_amount
            : ($this->relationLoaded('payments')
                ? (float) $this->payments->sum('amount')
                : (float) $this->payments()->sum('amount'));

        $hasTotal = $total > 0;
        $isMarkedDone = in_array($this->payment_status, ['Done', 'Fully Paid'], true);
        $isPaid = $hasTotal && ($paid + 0.009 >= $total || $isMarkedDone);
        $balance = $hasTotal ? ($isPaid ? 0.0 : max(0, $total - $paid)) : 0.0;

        if (!$hasTotal) {
            $label = 'Total Not Set';
            $labelClass = 'label-danger';
        } elseif ($isPaid) {
            $label = ($this->payment_status === 'Done' && $paid + 0.009 < $total) ? 'Done' : 'Fully Paid';
            $labelClass = 'label-success';
        } elseif ($paid > 0) {
            $label = 'Partially Paid';
            $labelClass = 'label-warning';
        } else {
            $label = 'Pending';
            $labelClass = 'label-default';
        }

        return [
            'total' => $total,
            'paid' => $paid,
            'balance' => $balance,
            'has_total' => $hasTotal,
            'is_paid' => $isPaid,
            'label' => $label,
            'label_class' => $labelClass,
        ];
    }

    /**
     * Compute counts and amounts for dashboard summary cards and payment tabs.
     */
    public static function orderSummaryStats(string $today): array
    {
        $events = static::active()
            ->withSum('payments', 'amount')
            ->get(['id', 'date', 'total', 'payment_status']);

        $summary = [
            'due_count' => 0,
            'due_amount' => 0.0,
            'total_not_set_count' => 0,
            'paid_count' => 0,
            'paid_amount' => 0.0,
            'upcoming_count' => 0,
            'upcoming_balance' => 0.0,
            'next_event_date' => null,
            'all_count' => $events->count(),
        ];

        $earliestUpcomingDate = null;

        foreach ($events as $event) {
            $eventDate = $event->date ? substr((string) $event->date, 0, 10) : '';
            $breakdown = $event->paymentBreakdown();

            if ($eventDate !== '' && $eventDate > $today) {
                $summary['upcoming_count']++;
                $summary['upcoming_balance'] += $breakdown['balance'];
                if ($earliestUpcomingDate === null || $eventDate < $earliestUpcomingDate) {
                    $earliestUpcomingDate = $eventDate;
                }
                continue;
            }

            if ($eventDate !== '' && $eventDate <= $today) {
                if ($breakdown['is_paid']) {
                    $summary['paid_count']++;
                    $summary['paid_amount'] += $breakdown['paid'] > 0 ? $breakdown['paid'] : $breakdown['total'];
                } else {
                    $summary['due_count']++;
                    $summary['due_amount'] += $breakdown['balance'];
                    if (!$breakdown['has_total']) {
                        $summary['total_not_set_count']++;
                    }
                }
            }
        }

        if ($earliestUpcomingDate !== null) {
            $summary['next_event_date'] = date('d-m-Y', strtotime($earliestUpcomingDate));
        }

        return $summary;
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
