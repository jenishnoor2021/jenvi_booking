<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminEventController extends Controller
{
    public function index(Request $request)
    {
        // dd(Carbon::now()->subHours(48));
        // Event::where('status', 'Pending')
        //     ->where('created_at', '<', Carbon::now()->subHours(48))
        //     ->delete();

        $status = ['Confirmed' => 'Confirmed', 'Pending' => 'Pending'];
        $paymentStatus = ['Pending' => 'Pending', 'Done' => 'Done'];
        $initialDate = $request->filled('month') ? $request->input('month') . '-01' : date('Y-m-d');
        $dashboardSummary = Event::orderSummaryStats(Carbon::today()->toDateString());
        $events = Event::where('is_delete', 0)->get()->map(function ($event) {
            return [
                'id' => $event->id,
                'start' => $event->date,
                'extendedProps' => [
                    'c_name' => $event->c_name,
                    'c_mobile' => $event->c_mobile,
                    'time' => $event->time,
                    'status' => $event->status,
                    'order_type' => $event->order_type,
                    'person' => $event->person,
                    'c_address' => $event->c_address,
                    'note' => $event->note,
                    'payment_status' => $event->payment_status,
                    'total' => $event->total,
                    'advance' => $event->advance,
                ]
            ];
        });
        return view('admin.index', compact('events', 'status', 'paymentStatus', 'initialDate', 'dashboardSummary'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'c_name' => 'required|string|max:255', // Client name
            //'c_mobile' => 'required|digits_between:10,15', // Client mobile number
            // 'time' => 'required',
            'status' => 'required|string', // Status of event
            'order_type' => 'required|in:personal,other',
            'payment_status' => 'nullable|string|max:50',
            'total' => 'nullable|numeric|min:0',
            'advance' => 'nullable|numeric|min:0',
        ]);

        $paymentStatus = $this->resolvePaymentStatus($request);

        $event = Event::create([
            'c_name' => $validated['c_name'],
            'c_mobile' => $request['c_mobile'],
            'date' => $validated['date'],
            'time' => $request['time'],
            'person' => $request['person'],
            'c_address' => $request['c_address'],
            'note' => $request['note'],
            'payment_status' => $paymentStatus,
            'total' => $validated['total'] ?? null,
            'advance' => $validated['advance'] ?? 0,
            'status' => $validated['status'],
            'order_type' => $validated['order_type'],
            'is_delete' => 0
        ]);

        if ((float) ($request['advance'] ?? 0) > 0) {
            $event->payments()->create([
                'amount' => $request['advance'],
                'payment_type' => 'advance',
                'payment_method' => 'other',
                'payment_date' => now()->toDateString(),
                'reference' => 'Recorded during booking',
            ]);
            if ($paymentStatus === 'Pending') {
                $event->refreshPaymentStatus();
            }
        }

        return response()->json($event);
    }

    public function update(Request $request, Event $event)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'c_name' => 'required|string|max:255',
            // 'c_mobile' => 'required|digits_between:10,15',
            'status' => 'required|string',
            'order_type' => 'required|in:personal,other',
            'payment_status' => 'nullable|string|max:50',
            'total' => 'nullable|numeric|min:0',
            'advance' => 'nullable|numeric|min:0',
        ]);

        $paid = (float) $event->payments()->sum('amount');
        $newTotal = (float) ($validated['total'] ?? 0);
        if ($paid > 0 && ($newTotal + 0.009) < $paid) {
            throw ValidationException::withMessages([
                'total' => 'Order total cannot be less than the total amount already paid (' . number_format($paid, 2) . ').',
            ]);
        }

        $event->update([
            'c_name' => $validated['c_name'],
            'c_mobile' => $request['c_mobile'],
            'date' => $validated['date'],
            'time' => $request['time'],
            'person' => $request['person'],
            'c_address' => $request['c_address'],
            'note' => $request['note'],
            'payment_status' => $this->resolvePaymentStatus($request, $event),
            'total' => $validated['total'] ?? null,
            'advance' => $request->has('advance') ? ($validated['advance'] ?? 0) : $event->advance,
            'status' => $validated['status'],
            'order_type' => $validated['order_type'],
        ]);

        if ($paid > 0 && ($newTotal - $paid) > 0.009 && in_array($event->payment_status, ['Done', 'Fully Paid'], true)) {
            $event->refreshPaymentStatus();
        }

        // if ($validated['status'] == 'Confirmed') {
        //     Event::whereDate('date', $validated['date'])
        //         ->where('id', '!=', $event->id)
        //         ->update(['is_delete' => 1]);
        // }

        return response()->json($event);
    }

    public function destroy(Event $event)
    {
        $event->delete();
        return response()->json(['message' => 'Event deleted']);
    }

    public function destroyEvent(Event $event)
    {
        $event->delete();
        return redirect()->back();
    }

    // public function bookedIndex()
    // {
    //     // $events = Event::where('is_delete',0)->where('status','Confirmed')->get();
    //     $events = Event::where('is_delete', 0)->get();
    //     return view('admin.booked.index', compact('events'));
    // }

    public function bookedIndex(Request $request)
    {
        $query = Event::where('is_delete', 0);

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        // 🔍 Filter by name or mobile
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('c_name', 'like', "%{$search}%")
                    ->orWhere('c_mobile', 'like', "%{$search}%");
            });
        }

        // When no date filter is selected, show the current month first.
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $events = $query
            ->orderByRaw('CASE WHEN date BETWEEN ? AND ? THEN 0 ELSE 1 END', [$monthStart, $monthEnd])
            ->orderBy('date', 'ASC')
            ->paginate(10)
            ->withQueryString();

        return view('admin.booked.index', compact('events'));
    }

    public function bookedEvent(Request $request)
    {
        $event = Event::find($request->id);

        if ($event) {
            // Update the status to the new status sent from the frontend
            $event->status = $request->status;
            $event->save();

            return response()->json([
                'success' => true,
                'status' => $event->status == 'Confirmed' ? 'Confirmed' : 'Pending'
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Event not found!']);
    }

    public function editEvent($id)
    {
        $event = Event::find($id);

        if (!$event) {
            return response()->json(['success' => false, 'message' => 'Event not found']);
        }

        return response()->json(['success' => true, 'event' => $event]);
    }


    public function updateEvent(Request $request, $id)
    {
        $event = Event::find($id);

        if (!$event) {
            return response()->json(['success' => false, 'message' => 'Event not found']);
        }

        $event->update([
            'date' => $request->date,
            'time' => $request->time,
            'c_name' => $request->c_name,
            'c_mobile' => $request->c_mobile,
            'status' => $request->status,
            'order_type' => $request->input('order_type', 'personal'),
            'person' => $request->person,
            'c_address' => $request->c_address,
            'note' => $request->note,
            'payment_status' => $this->resolvePaymentStatus($request, $event),
            'total' => $request->total,
            'advance' => $request->advance,
        ]);

        return response()->json(['success' => true, 'event' => $event]);
    }

    private function resolvePaymentStatus(Request $request, ?Event $event = null): string
    {
        $paymentStatus = $request->input('payment_status');
        if ($paymentStatus === null || $paymentStatus === '') {
            return ($event && $event->payment_status) ? $event->payment_status : 'Pending';
        }

        return (string) $paymentStatus;
    }
}
