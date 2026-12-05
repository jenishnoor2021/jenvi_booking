<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardPaymentJsonTest extends TestCase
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

    public function test_dashboard_renders_payments_tab_in_modal(): void
    {
        $this->actingAsAdmin();

        $response = $this->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertDontSee('id="payment_status"', false);
        $response->assertDontSee('id="advance"', false);
        $response->assertDontSee('id="pmOrderTotalInput"', false);
        $response->assertDontSee('id="pmUpdateTotalBtn"', false);
        $response->assertDontSee('id="pmPayFullBtn"', false);
        $response->assertDontSee('id="pmFullPageLink"', false);
        $response->assertSee('id="bookingTabAlert"', false);
        $response->assertSee('id="invalid_total"', false);
        $response->assertSee('id="invalid_pm_amount"', false);
        $response->assertSee('id="invalid_pm_date"', false);
        $response->assertSee('bookingPaymentsTab', false);
        $response->assertSee('id="pmPaymentStatus"', false);
        $response->assertSee('id="pmUpdateStatusBtn"', false);
        $response->assertSee('pmAddPaymentForm', false);
    }

    public function test_booking_store_and_update_return_validation_errors_for_invalid_fields(): void
    {
        $this->actingAsAdmin();

        $storeRes = $this->postJson('/admin/event/store', [
            'c_name' => '',
            'date' => 'not-a-date',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'total' => 'abc',
        ]);
        $storeRes->assertStatus(422)
            ->assertJsonValidationErrors(['c_name', 'date', 'total']);

        $event = Event::create([
            'c_name' => 'Paid Event',
            'date' => '2026-09-14',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Partially Paid',
            'total' => 1000,
            'advance' => 600,
            'is_delete' => 0,
        ]);

        $this->postJson("/admin/payments/{$event->id}", [
            'amount' => 600,
            'payment_type' => 'advance',
            'payment_method' => 'cash',
            'payment_date' => '2026-09-10',
        ])->assertStatus(200);

        $updateRes = $this->putJson("/admin/event/update/{$event->id}", [
            'c_name' => 'Paid Event',
            'date' => '2026-09-14',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'total' => 400,
        ]);
        $updateRes->assertStatus(422)
            ->assertJsonValidationErrors(['total']);
        $this->assertEquals(1000.0, (float) $event->fresh()->total);
    }

    public function test_updating_payment_status_from_payments_tab_blocks_when_payment_remaining_and_allows_when_paid(): void
    {
        $this->actingAsAdmin();

        $event = Event::create([
            'c_name' => 'Status Client',
            'date' => '2026-09-14',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Pending',
            'total' => 1000,
            'advance' => 0,
            'is_delete' => 0,
        ]);

        // Blocked when no payment recorded in payments table
        $blockedZeroRes = $this->putJson("/admin/payments/{$event->id}/status", [
            'payment_status' => 'Done',
        ]);
        $blockedZeroRes->assertStatus(422)
            ->assertJsonValidationErrors(['payment_status']);
        $this->assertSame('Pending', $event->fresh()->payment_status);

        // Partial payment (400 of 1000) -> still blocked for Fully Paid and Done
        $this->postJson("/admin/payments/{$event->id}", [
            'amount' => 400,
            'payment_type' => 'advance',
            'payment_method' => 'cash',
            'payment_date' => '2026-09-10',
        ])->assertStatus(200);

        $blockedPartialRes = $this->putJson("/admin/payments/{$event->id}/status", [
            'payment_status' => 'Fully Paid',
        ]);
        $blockedPartialRes->assertStatus(422)
            ->assertJsonValidationErrors(['payment_status']);
        $this->assertSame('Partially Paid', $event->fresh()->payment_status);

        // Pay remaining 600 -> now Done is allowed
        $this->postJson("/admin/payments/{$event->id}", [
            'amount' => 600,
            'payment_type' => 'remaining',
            'payment_method' => 'upi',
            'payment_date' => '2026-09-14',
        ])->assertStatus(200);

        $statusRes = $this->putJson("/admin/payments/{$event->id}/status", [
            'payment_status' => 'Done',
        ]);

        $statusRes->assertStatus(200)
            ->assertJsonPath('data.event.payment_status', 'Done')
            ->assertJsonPath('data.summary.status', 'Done');

        $this->assertSame('Done', $event->fresh()->payment_status);

        $invalidRes = $this->putJson("/admin/payments/{$event->id}/status", [
            'payment_status' => 'InvalidStatus',
        ]);
        $invalidRes->assertStatus(422)
            ->assertJsonValidationErrors(['payment_status']);

        // Updating booking details without payment_status or advance preserves Done and advance
        $bookingRes = $this->putJson("/admin/event/update/{$event->id}", [
            'c_name' => 'Status Client Updated',
            'date' => '2026-09-14',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'total' => 1000,
        ]);

        $bookingRes->assertStatus(200)
            ->assertJsonPath('payment_status', 'Done')
            ->assertJsonPath('advance', '400.00');
        $this->assertSame('Done', $event->fresh()->payment_status);
        $this->assertSame('400.00', (string) $event->fresh()->advance);

        // Increasing Order Total in Booking Details above paid amount recalculates status
        $increasedTotalRes = $this->putJson("/admin/event/update/{$event->id}", [
            'c_name' => 'Status Client Updated',
            'date' => '2026-09-14',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'total' => 1500,
        ]);

        $increasedTotalRes->assertStatus(200)
            ->assertJsonPath('payment_status', 'Partially Paid');
        $this->assertSame('Partially Paid', $event->fresh()->payment_status);
    }

    public function test_payment_json_crud_lifecycle_updates_summary_and_status(): void
    {
        $this->actingAsAdmin();

        $event = Event::create([
            'c_name' => 'Modal Payment Client',
            'date' => '2026-09-14',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Pending',
            'total' => 1000,
            'advance' => 0,
            'is_delete' => 0,
        ]);

        // 1. Initial JSON summary
        $showRes = $this->getJson("/admin/payments/{$event->id}");
        $showRes->assertStatus(200)
            ->assertJsonPath('summary.total', 1000)
            ->assertJsonPath('summary.paid', 0)
            ->assertJsonPath('summary.balance', 1000)
            ->assertJsonPath('summary.status', 'Pending');

        // 2. Partial advance payment
        $advRes = $this->postJson("/admin/payments/{$event->id}", [
            'amount' => 400,
            'payment_type' => 'advance',
            'payment_method' => 'upi',
            'payment_date' => '2026-09-10',
            'reference' => 'UPI-123',
        ]);
        $advRes->assertStatus(200)
            ->assertJsonPath('data.summary.paid', 400)
            ->assertJsonPath('data.summary.balance', 600)
            ->assertJsonPath('data.summary.status', 'Partially Paid')
            ->assertJsonPath('data.event.advance', '400.00');

        // 3. Overpayment rejected with 422 JSON
        $overRes = $this->postJson("/admin/payments/{$event->id}", [
            'amount' => 700,
            'payment_type' => 'remaining',
            'payment_method' => 'cash',
            'payment_date' => '2026-09-14',
        ]);
        $overRes->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);

        // 4. Full remaining payment
        $fullRes = $this->postJson("/admin/payments/{$event->id}", [
            'amount' => 600,
            'payment_type' => 'remaining',
            'payment_method' => 'cash',
            'payment_date' => '2026-09-14',
        ]);
        $fullRes->assertStatus(200)
            ->assertJsonPath('data.summary.paid', 1000)
            ->assertJsonPath('data.summary.balance', 0)
            ->assertJsonPath('data.summary.status', 'Fully Paid');

        // 5. Update total below paid rejected with 422
        $badTotalRes = $this->putJson("/admin/payments/{$event->id}/total", [
            'total' => 500,
        ]);
        $badTotalRes->assertStatus(422)
            ->assertJsonValidationErrors(['total']);

        // 6. Delete remaining payment reverts status to Partially Paid
        $remainingPaymentId = $event->payments()->where('payment_type', 'remaining')->first()->id;
        $delRes = $this->deleteJson("/admin/payments/{$event->id}/{$remainingPaymentId}");
        $delRes->assertStatus(200)
            ->assertJsonPath('data.summary.paid', 400)
            ->assertJsonPath('data.summary.balance', 600)
            ->assertJsonPath('data.summary.status', 'Partially Paid');
    }
}
