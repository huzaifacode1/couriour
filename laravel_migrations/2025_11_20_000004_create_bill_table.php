<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bill', function (Blueprint $table) {
            $table->id('bill_id');
            $table->unsignedBigInteger('agent_id');
            $table->string('sender_name', 255);
            $table->string('sender_phone', 50);
            $table->string('receiver_name', 255);
            $table->string('receiver_phone', 50);
            $table->string('courier_type', 100);
            $table->date('delivery_date');
            $table->string('courier_company', 255);
            $table->string('from_location', 255);
            $table->string('to_location', 255);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index('agent_id');
            $table->index('from_location');
            $table->index('to_location');
        });
    }
    public function down(): void {
        Schema::dropIfExists('bill');
    }
};