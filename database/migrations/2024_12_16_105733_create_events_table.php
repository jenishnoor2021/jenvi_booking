<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEventsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('c_name');
            $table->string('date');
            $table->string('time')->nullable();
            $table->string('c_mobile')->nullable();
            $table->string('c_address')->nullable();
            $table->string('person')->nullable();
            $table->string('status')->nullable();
            $table->text('note')->nullable();
            $table->string('payment_status')->nullable();
            $table->string('total')->nullable();
            $table->string('advance')->nullable();
            $table->boolean('is_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('events');
    }
}
