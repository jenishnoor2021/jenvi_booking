<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminPaymentController extends Controller
{
  public function index(Request $request)
  {
    $today = Carbon::today()->toDateString();
    $allowedTabs = ['due', 'paid', 'upcoming', 'all'];
    $activeTab = in_array($request->input('tab'), $allowedTabs, true) ? $request->input('tab') : 'due';

    $query = Event::active()
      ->withSum('payments', 'amount')
      ->applyOrderTab($activeTab, $today);

    if ($request->filled('search')) {
      $search = $request->search;
      $query->where(function ($builder) use ($search) {
        $builder->where('c_name', 'like', "%{$search}%")
          ->orWhere('c_mobile', 'like', "%{$search}%");
      });
    }

    if ($request->filled('from_date')) {
      $query->whereDate('date', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
      $query->whereDate('date', '<=', $request->to_date);
    }

    if ($request->filled('status')) {
      $query->where('status', $request->status);
    }

    if ($request->filled('order_type')) {
      $query->where('order_type', $request->order_type);
    }

    $filteredEvents = (clone $query)->get(['id', 'total', 'payment_status']);
    $filteredSummary = [
      'count' => $filteredEvents->count(),
      'total' => 0.0,
      'paid' => 0.0,
      'balance' => 0.0,
    ];
    foreach ($filteredEvents as $filteredEvent) {
      $breakdown = $filteredEvent->paymentBreakdown();
      $filteredSummary['total'] += $breakdown['total'];
      $filteredSummary['paid'] += $breakdown['paid'];
      $filteredSummary['balance'] += $breakdown['balance'];
    }

    if ($activeTab === 'upcoming') {
      $query->orderBy('date')->orderBy('id');
    } else {
      $query->orderByDesc('date')->orderByDesc('id');
    }

    $events = $query->paginate(10)->withQueryString();
    $tabSummary = Event::orderSummaryStats($today);

    $clientNames = Event::active()
      ->whereNotNull('c_name')
      ->where('c_name', '!=', '')
      ->distinct()
      ->orderBy('c_name')
      ->pluck('c_name');
    $clientMobiles = Event::active()
      ->whereNotNull('c_mobile')
      ->where('c_mobile', '!=', '')
      ->distinct()
      ->orderBy('c_mobile')
      ->pluck('c_mobile');

    return view('admin.payments.index', compact(
      'events',
      'clientNames',
      'clientMobiles',
      'activeTab',
      'tabSummary',
      'filteredSummary',
      'today'
    ));
  }

  public function show(Request $request, Event $event)
  {
    abort_if($event->is_delete, 404);

    if ($request->expectsJson()) {
      return response()->json($this->paymentSummaryPayload($event));
    }

    $event->load(['payments' => function ($query) {
      $query->orderByDesc('payment_date')->orderByDesc('id');
    }]);

    return view('admin.payments.show', compact('event'));
  }

  public function updateTotal(Request $request, Event $event)
  {
    abort_if($event->is_delete, 404);

    $validated = $request->validate([
      'total' => 'required|numeric|min:0.01',
    ]);

    $paid = (float) $event->payments()->sum('amount');
    $total = (float) $validated['total'];

    if ($total + 0.009 < $paid) {
      throw ValidationException::withMessages([
        'total' => 'Order total cannot be less than the total amount already paid (' . number_format($paid, 2) . ').',
      ]);
    }

    DB::transaction(function () use ($event, $total) {
      $event->update(['total' => $total]);
      $event->fresh()->refreshPaymentStatus();
    });

    if ($request->expectsJson()) {
      return response()->json([
        'message' => 'Order total updated successfully.',
        'data' => $this->paymentSummaryPayload($event->fresh()),
      ]);
    }

    return redirect()->route('admin.payments.show', $event)->with('success', 'Order total updated successfully.');
  }

  public function updateStatus(Request $request, Event $event)
  {
    abort_if($event->is_delete, 404);

    $validated = $request->validate([
      'payment_status' => 'required|in:Pending,Partially Paid,Fully Paid,Done',
    ]);

    $targetStatus = $validated['payment_status'];

    if (in_array($targetStatus, ['Done', 'Fully Paid'], true)) {
      $total = (float) ($event->total ?? 0);
      $paid = (float) $event->payments()->sum('amount');
      $remaining = max(0, $total - $paid);

      if ($total <= 0) {
        throw ValidationException::withMessages([
          'payment_status' => "Cannot mark payment as {$targetStatus}. Set a valid Order Total and record full payment first.",
        ]);
      }

      if ($remaining > 0.009) {
        throw ValidationException::withMessages([
          'payment_status' => "Cannot mark payment as {$targetStatus}. Remaining payment of " . number_format($remaining, 2) . ' is still pending.',
        ]);
      }
    }

    $event->update([
      'payment_status' => $targetStatus,
    ]);

    if ($request->expectsJson()) {
      return response()->json([
        'message' => 'Payment status updated successfully.',
        'data' => $this->paymentSummaryPayload($event->fresh()),
      ]);
    }

    return redirect()->route('admin.payments.show', $event)->with('success', 'Payment status updated successfully.');
  }

  public function store(Request $request, Event $event)
  {
    abort_if($event->is_delete, 404);

    $validated = $request->validate([
      'amount' => 'required|numeric|min:0.01',
      'payment_type' => 'required|in:advance,remaining',
      'payment_method' => 'required|in:cash,upi,bank_transfer,card,cheque,other',
      'payment_date' => 'required|date',
      'reference' => 'nullable|string|max:255',
      'notes' => 'nullable|string|max:1000',
    ]);

    $total = (float) ($event->total ?? 0);
    $paid = (float) $event->payments()->sum('amount');
    $amount = (float) $validated['amount'];

    if ($total <= 0) {
      throw ValidationException::withMessages([
        'amount' => 'Set a valid order total before recording a payment.',
      ]);
    }

    if (($paid + $amount) > ($total + 0.009)) {
      throw ValidationException::withMessages([
        'amount' => 'Payment cannot be greater than the outstanding balance.',
      ]);
    }

    DB::transaction(function () use ($event, $validated) {
      $event->payments()->create($validated);
      $event->fresh()->refreshPaymentStatus();
    });

    if ($request->expectsJson()) {
      return response()->json([
        'message' => 'Payment recorded successfully.',
        'data' => $this->paymentSummaryPayload($event->fresh()),
      ]);
    }

    return redirect()->route('admin.payments.show', $event)->with('success', 'Payment recorded successfully.');
  }

  public function update(Request $request, Event $event, Payment $payment)
  {
    abort_if($event->is_delete || (int) $payment->event_id !== (int) $event->id, 404);

    $validated = $request->validate([
      'amount' => 'required|numeric|min:0.01',
      'payment_type' => 'required|in:advance,remaining',
      'payment_method' => 'required|in:cash,upi,bank_transfer,card,cheque,other',
      'payment_date' => 'required|date',
      'reference' => 'nullable|string|max:255',
      'notes' => 'nullable|string|max:1000',
    ]);

    $total = (float) ($event->total ?? 0);
    $otherPayments = (float) $event->payments()
      ->where('id', '!=', $payment->id)
      ->sum('amount');

    if ($total <= 0) {
      throw ValidationException::withMessages([
        'amount' => 'Set a valid order total before updating a payment.',
      ]);
    }

    if (($otherPayments + (float) $validated['amount']) > ($total + 0.009)) {
      throw ValidationException::withMessages([
        'amount' => 'Payment cannot be greater than the outstanding balance.',
      ]);
    }

    DB::transaction(function () use ($event, $payment, $validated) {
      $payment->update($validated);
      $event->fresh()->refreshPaymentStatus();
    });

    if ($request->expectsJson()) {
      return response()->json([
        'message' => 'Payment updated successfully.',
        'data' => $this->paymentSummaryPayload($event->fresh()),
      ]);
    }

    return redirect()->route('admin.payments.show', $event)->with('success', 'Payment updated successfully.');
  }

  public function destroy(Request $request, Event $event, Payment $payment)
  {
    abort_if((int) $payment->event_id !== (int) $event->id, 404);

    DB::transaction(function () use ($event, $payment) {
      $payment->delete();
      $event->fresh()->refreshPaymentStatus();
    });

    if ($request->expectsJson()) {
      return response()->json([
        'message' => 'Payment removed successfully.',
        'data' => $this->paymentSummaryPayload($event->fresh()),
      ]);
    }

    return redirect()->route('admin.payments.show', $event)->with('success', 'Payment removed successfully.');
  }

  private function paymentSummaryPayload(Event $event): array
  {
    $event->load(['payments' => function ($query) {
      $query->orderByDesc('payment_date')->orderByDesc('id');
    }]);

    $total = (float) ($event->total ?? 0);
    $paid = (float) $event->payments->sum('amount');
    $advancePaid = (float) $event->payments->where('payment_type', 'advance')->sum('amount');
    $remainingPaid = (float) $event->payments->where('payment_type', 'remaining')->sum('amount');
    $balance = max(0, $total - $paid);

    return [
      'event' => [
        'id' => $event->id,
        'c_name' => $event->c_name,
        'total' => number_format($total, 2, '.', ''),
        'advance' => number_format((float) ($event->advance ?? 0), 2, '.', ''),
        'payment_status' => $event->payment_status ?: 'Pending',
      ],
      'summary' => [
        'total' => $total,
        'paid' => $paid,
        'advance_paid' => $advancePaid,
        'remaining_paid' => $remainingPaid,
        'balance' => $balance,
        'status' => $event->payment_status ?: 'Pending',
      ],
      'payments' => $event->payments->map(function ($payment) {
        return [
          'id' => $payment->id,
          'amount' => (float) $payment->amount,
          'payment_type' => $payment->payment_type,
          'payment_method' => $payment->payment_method,
          'payment_date' => optional($payment->payment_date)->format('Y-m-d'),
          'payment_date_display' => optional($payment->payment_date)->format('d-m-Y'),
          'reference' => $payment->reference,
          'notes' => $payment->notes,
        ];
      })->values()->all(),
    ];
  }
}
