<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderPaymentTabsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);

        Schema::dropIfExists('payments');
        Schema::dropIfExists('events');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(1);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('c_name');
            $table->string('date');
            $table->string('time')->nullable();
            $table->string('c_mobile')->nullable();
            $table->string('c_address')->nullable();
            $table->string('person')->nullable();
            $table->string('status')->nullable();
            $table->string('order_type')->default('personal');
            $table->text('note')->nullable();
            $table->string('payment_status')->nullable();
            $table->string('total')->nullable();
            $table->string('advance')->nullable();
            $table->boolean('is_delete')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('payment_type')->default('advance');
            $table->string('payment_method', 50);
            $table->date('payment_date');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    private function actingAsAdmin(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => bcrypt('secret'),
            'is_active' => 1,
        ]);

        $this->actingAs($user);
        $this->withSession(['user' => $user]);
    }

    public function test_dashboard_displays_summary_cards_and_payments_tabs_filter_correctly(): void
    {
        $this->actingAsAdmin();

        $today = Carbon::today()->toDateString();
        $yesterday = Carbon::yesterday()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $nextWeek = Carbon::today()->addDays(7)->toDateString();

        // 1. Today's partial payment (Due)
        $dueToday = Event::create([
            'c_name' => 'Due Today Client',
            'date' => $today,
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Partially Paid',
            'total' => 10000,
            'advance' => 4000,
            'is_delete' => 0,
        ]);
        Payment::create([
            'event_id' => $dueToday->id,
            'amount' => 4000,
            'payment_type' => 'advance',
            'payment_method' => 'cash',
            'payment_date' => $yesterday,
        ]);

        // 2. Past order without total set (Due + Total Not Set label)
        Event::create([
            'c_name' => 'No Total Past Client',
            'date' => $yesterday,
            'status' => 'Pending',
            'order_type' => 'other',
            'payment_status' => 'Pending',
            'total' => null,
            'advance' => 0,
            'is_delete' => 0,
        ]);

        // 3. Past order fully paid (Paid)
        $paidPast = Event::create([
            'c_name' => 'Paid Past Client',
            'date' => $yesterday,
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Fully Paid',
            'total' => 5000,
            'advance' => 2000,
            'is_delete' => 0,
        ]);
        Payment::create([
            'event_id' => $paidPast->id,
            'amount' => 5000,
            'payment_type' => 'remaining',
            'payment_method' => 'upi',
            'payment_date' => $yesterday,
        ]);

        // 4. Today's order marked Done (Paid)
        $doneToday = Event::create([
            'c_name' => 'Done Today Client',
            'date' => $today,
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Done',
            'total' => 3000,
            'advance' => 3000,
            'is_delete' => 0,
        ]);

        // 5. Upcoming events (> today) - both Pending and Confirmed
        Event::create([
            'c_name' => 'Next Week Event',
            'date' => $nextWeek,
            'status' => 'Pending',
            'order_type' => 'other',
            'payment_status' => 'Pending',
            'total' => 8000,
            'advance' => 0,
            'is_delete' => 0,
        ]);
        Event::create([
            'c_name' => 'Tomorrow Event',
            'date' => $tomorrow,
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Pending',
            'total' => 12000,
            'advance' => 0,
            'is_delete' => 0,
        ]);

        // 6. Soft-deleted event (must be excluded everywhere)
        Event::create([
            'c_name' => 'Deleted Client',
            'date' => $today,
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Pending',
            'total' => 9000,
            'is_delete' => 1,
        ]);

        // Dashboard summary assertions
        $dashboard = $this->get('/admin/dashboard');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Payment Baki (Today &amp; Past)', false);
        $dashboard->assertSee('Payment Done (Today &amp; Past)', false);
        $dashboard->assertSee('Next Events (Upcoming)', false);
        $dashboard->assertSee('Baki: 6,000.00', false);
        $dashboard->assertSee('1 Total Not Set', false);
        $dashboard->assertSee('Collected: 8,000.00', false);
        $dashboard->assertSee('Next: ' . Carbon::parse($tomorrow)->format('d-m-Y'), false);

        // Tab: due (default)
        $dueRes = $this->get('/admin/payments?tab=due');
        $dueRes->assertStatus(200);
        $dueRes->assertSee('<strong>Due Today Client</strong>', false);
        $dueRes->assertSee('<strong>No Total Past Client</strong>', false);
        $dueRes->assertSee('Total Not Set');
        $dueRes->assertDontSee('<strong>Paid Past Client</strong>', false);
        $dueRes->assertDontSee('<strong>Done Today Client</strong>', false);
        $dueRes->assertDontSee('<strong>Tomorrow Event</strong>', false);
        $dueRes->assertDontSee('<strong>Deleted Client</strong>', false);

        // Tab: paid
        $paidRes = $this->get('/admin/payments?tab=paid');
        $paidRes->assertStatus(200);
        $paidRes->assertSee('<strong>Paid Past Client</strong>', false);
        $paidRes->assertSee('<strong>Done Today Client</strong>', false);
        $paidRes->assertDontSee('<strong>Due Today Client</strong>', false);
        $paidRes->assertDontSee('<strong>No Total Past Client</strong>', false);
        $paidRes->assertDontSee('<strong>Tomorrow Event</strong>', false);

        // Tab: upcoming (> today, ordered nearest first)
        $upcomingRes = $this->get('/admin/payments?tab=upcoming');
        $upcomingRes->assertStatus(200);
        $upcomingRes->assertSeeInOrder(['<strong>Tomorrow Event</strong>', '<strong>Next Week Event</strong>'], false);
        $upcomingRes->assertDontSee('<strong>Due Today Client</strong>', false);
        $upcomingRes->assertDontSee('<strong>Paid Past Client</strong>', false);

        // Filter within upcoming by status
        $filteredUpcoming = $this->get('/admin/payments?tab=upcoming&status=Pending');
        $filteredUpcoming->assertStatus(200);
        $filteredUpcoming->assertSee('<strong>Next Week Event</strong>', false);
        $filteredUpcoming->assertDontSee('<strong>Tomorrow Event</strong>', false);
    }

    public function test_pagination_works_across_payment_tabs_and_booked_list_preserving_filters(): void
    {
        $this->actingAsAdmin();

        $today = Carbon::today();

        // Create 12 due orders (today and past)
        for ($i = 1; $i <= 12; $i++) {
            Event::create([
                'c_name' => sprintf('Due Client %02d', $i),
                'date' => $today->copy()->subDays($i - 1)->toDateString(),
                'status' => 'Confirmed',
                'order_type' => 'personal',
                'payment_status' => 'Pending',
                'total' => 1000,
                'advance' => 0,
                'is_delete' => 0,
            ]);
        }

        // Create 12 paid orders
        for ($i = 1; $i <= 12; $i++) {
            $paidEvent = Event::create([
                'c_name' => sprintf('Paid Client %02d', $i),
                'date' => $today->copy()->subDays($i - 1)->toDateString(),
                'status' => 'Confirmed',
                'order_type' => 'personal',
                'payment_status' => 'Fully Paid',
                'total' => 2000,
                'advance' => 0,
                'is_delete' => 0,
            ]);
            Payment::create([
                'event_id' => $paidEvent->id,
                'amount' => 2000,
                'payment_type' => 'remaining',
                'payment_method' => 'cash',
                'payment_date' => $today->toDateString(),
            ]);
        }

        // Create 12 upcoming orders (> today)
        for ($i = 1; $i <= 12; $i++) {
            Event::create([
                'c_name' => sprintf('Upcoming Client %02d', $i),
                'date' => $today->copy()->addDays($i)->toDateString(),
                'status' => 'Confirmed',
                'order_type' => 'personal',
                'payment_status' => 'Pending',
                'total' => 3000,
                'advance' => 0,
                'is_delete' => 0,
            ]);
        }

        // Due tab page 1 & page 2 (date DESC: 01..10 on page 1, 11..12 on page 2)
        $duePage1 = $this->get('/admin/payments?tab=due&status=Confirmed');
        $duePage1->assertStatus(200);
        $duePage1->assertSee('<strong>Due Client 01</strong>', false);
        $duePage1->assertSee('<strong>Due Client 10</strong>', false);
        $duePage1->assertDontSee('<strong>Due Client 11</strong>', false);
        $duePage1->assertSee('tab=due&amp;status=Confirmed&amp;page=2', false);

        $duePage2 = $this->get('/admin/payments?tab=due&status=Confirmed&page=2');
        $duePage2->assertStatus(200);
        $duePage2->assertSee('<strong>Due Client 11</strong>', false);
        $duePage2->assertSee('<strong>Due Client 12</strong>', false);
        $duePage2->assertDontSee('<strong>Due Client 01</strong>', false);

        // Paid tab page 2
        $paidPage2 = $this->get('/admin/payments?tab=paid&page=2');
        $paidPage2->assertStatus(200);
        $paidPage2->assertSee('<strong>Paid Client 11</strong>', false);
        $paidPage2->assertSee('<strong>Paid Client 12</strong>', false);
        $paidPage2->assertDontSee('<strong>Paid Client 01</strong>', false);

        // Upcoming tab page 1 & page 2 (date ASC: 01..10 on page 1, 11..12 on page 2)
        $upcomingPage1 = $this->get('/admin/payments?tab=upcoming');
        $upcomingPage1->assertStatus(200);
        $upcomingPage1->assertSee('<strong>Upcoming Client 01</strong>', false);
        $upcomingPage1->assertSee('<strong>Upcoming Client 10</strong>', false);
        $upcomingPage1->assertDontSee('<strong>Upcoming Client 11</strong>', false);
        $upcomingPage1->assertSee('tab=upcoming&amp;page=2', false);

        $upcomingPage2 = $this->get('/admin/payments?tab=upcoming&page=2');
        $upcomingPage2->assertStatus(200);
        $upcomingPage2->assertSee('<strong>Upcoming Client 11</strong>', false);
        $upcomingPage2->assertSee('<strong>Upcoming Client 12</strong>', false);
        $upcomingPage2->assertDontSee('<strong>Upcoming Client 01</strong>', false);

        // Booked list pagination with search filter (36 total events -> 12 matching "Due Client")
        $bookedPage1 = $this->get('/admin/booked?search=Due+Client');
        $bookedPage1->assertStatus(200);
        $bookedPage1->assertSee('search=Due%20Client&amp;page=2', false);

        $bookedPage2 = $this->get('/admin/booked?search=Due+Client&page=2');
        $bookedPage2->assertStatus(200);
        $bookedPage2->assertSee('Due Client');
    }
}
