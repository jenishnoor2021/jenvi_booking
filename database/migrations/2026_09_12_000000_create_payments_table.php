<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
  public function up()
  {
    Schema::create('payments', function (Blueprint $table) {
      $table->id();
      $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
      $table->decimal('amount', 12, 2);
      $table->enum('payment_type', ['advance', 'remaining'])->default('advance');
      $table->string('payment_method', 50);
      $table->date('payment_date');
      $table->string('reference')->nullable();
      $table->text('notes')->nullable();
      $table->timestamps();

      $table->index(['event_id', 'payment_date']);
    });

    foreach (DB::table('events')->get() as $event) {
      if ((float) ($event->advance ?? 0) > 0) {
        DB::table('payments')->insert([
          'event_id' => $event->id,
          'amount' => $event->advance,
          'payment_type' => 'advance',
          'payment_method' => 'other',
          'payment_date' => substr($event->created_at ?: date('Y-m-d'), 0, 10),
          'reference' => 'Imported from booking advance',
          'created_at' => now(),
          'updated_at' => now(),
        ]);
      }
    }
  }

  public function down()
  {
    Schema::dropIfExists('payments');
  }
}
