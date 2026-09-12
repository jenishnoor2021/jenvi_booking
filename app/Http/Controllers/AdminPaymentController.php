<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
  public function index(Request $request)
  {
    $query = Event::where('is_delete', 0)->with('payments');

    if ($request->filled('search')) {
      $search = $request->search;
      $query->where(function ($builder) use ($search) {
        $builder->where('c_name', 'like', "%{$search}%")
          ->orWhere('c_mobile', 'like', "%{$search}%");
      });
    }

    $events = $query->orderByDesc('date')->paginate(10)->withQueryString();
    $clientNames = Event::where('is_delete', 0)
      ->whereNotNull('c_name')
      ->where('c_name', '!=', '')
      ->distinct()
      ->orderBy('c_name')
      ->pluck('c_name');
    $clientMobiles = Event::where('is_delete', 0)
      ->whereNotNull('c_mobile')
      ->where('c_mobile', '!=', '')
      ->distinct()
      ->orderBy('c_mobile')
      ->pluck('c_mobile');

    return view('admin.payments.index', compact('events', 'clientNames', 'clientMobiles'));
  }

  public function show(Event $event)
  {
    abort_if($event->is_delete, 404);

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
      return back()->withErrors([
        'total' => 'Order total cannot be less than the total amount already paid (' . number_format($paid, 2) . ').',
      ])->withInput();
    }

    DB::transaction(function () use ($event, $total) {
      $event->update(['total' => $total]);
      $event->fresh()->refreshPaymentStatus();
    });

    return redirect()->route('admin.payments.show', $event)->with('success', 'Order total updated successfully.');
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
      return back()->withErrors(['amount' => 'Set a valid order total before recording a payment.'])->withInput();
    }

    if (($paid + $amount) > ($total + 0.009)) {
      return back()->withErrors(['amount' => 'Payment cannot be greater than the outstanding balance.'])->withInput();
    }

    DB::transaction(function () use ($event, $validated) {
      $event->payments()->create($validated);
      $event->fresh()->refreshPaymentStatus();
    });

    return redirect()->route('admin.payments.show', $event)->with('success', 'Payment recorded successfully.');
  }

  public function update(Request $request, Event $event, Payment $payment)
  {
    abort_if($event->is_delete || $payment->event_id !== $event->id, 404);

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
      return back()->withErrors(['amount' => 'Set a valid order total before updating a payment.'])->withInput();
    }

    if (($otherPayments + (float) $validated['amount']) > ($total + 0.009)) {
      return back()->withErrors(['amount' => 'Payment cannot be greater than the outstanding balance.'])->withInput();
    }

    DB::transaction(function () use ($event, $payment, $validated) {
      $payment->update($validated);
      $event->fresh()->refreshPaymentStatus();
    });

    return redirect()->route('admin.payments.show', $event)->with('success', 'Payment updated successfully.');
  }

  public function destroy(Event $event, Payment $payment)
  {
    abort_if($payment->event_id !== $event->id, 404);

    DB::transaction(function () use ($event, $payment) {
      $payment->delete();
      $event->fresh()->refreshPaymentStatus();
    });

    return redirect()->route('admin.payments.show', $event)->with('success', 'Payment removed successfully.');
  }
}
