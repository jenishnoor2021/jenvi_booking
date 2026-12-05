<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventPaymentStatusTest extends TestCase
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

    public function test_updating_event_from_dashboard_saves_payment_status(): void
    {
        $this->actingAsAdmin();

        $event = Event::create([
            'c_name' => 'Test Client',
            'date' => '2026-09-21',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Pending',
            'total' => 10000,
            'advance' => 2000,
            'is_delete' => 0,
        ]);

        $response = $this->putJson("/admin/event/update/{$event->id}", [
            'c_name' => 'Test Client',
            'date' => '2026-09-21',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Done',
            'total' => 10000,
            'advance' => 2000,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('payment_status', 'Done');

        $event->refresh();
        $this->assertSame('Done', $event->payment_status);
        $this->assertSame('2000.00', (string) $event->advance);
    }

    public function test_updating_event_from_booked_list_saves_payment_status(): void
    {
        $this->actingAsAdmin();

        $event = Event::create([
            'c_name' => 'Booked Client',
            'date' => '2026-09-21',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Pending',
            'total' => 5000,
            'advance' => 0,
            'is_delete' => 0,
        ]);

        $response = $this->putJson("/admin/event/{$event->id}", [
            'c_name' => 'Booked Client',
            'date' => '2026-09-21',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Done',
            'total' => 5000,
            'advance' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('event.payment_status', 'Done');

        $this->assertSame('Done', $event->fresh()->payment_status);
    }

    public function test_storing_event_saves_selected_payment_status(): void
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/admin/event/store', [
            'c_name' => 'New Client',
            'date' => '2026-09-22',
            'status' => 'Confirmed',
            'order_type' => 'personal',
            'payment_status' => 'Done',
            'total' => 8000,
            'advance' => 8000,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('payment_status', 'Done');
        $this->assertSame('Done', Event::first()->payment_status);
    }
}
