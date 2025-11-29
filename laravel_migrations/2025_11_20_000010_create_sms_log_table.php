<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sms_log', function (Blueprint $table) {
            $table->id('sms_id');
            $table->enum('sender_type', ['Admin','Agent','System']);
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->string('recipient_phone', 20);
            $table->text('message');
            $table->enum('message_status', ['pending','sent','delivered','failed'])->default('pending');
            $table->text('gateway_response')->nullable();
            $table->decimal('sms_cost', 5, 2)->default(0.00);
            $table->integer('retry_count')->default(0);
            $table->timestamp('sent_at')->useCurrent();
            $table->index('sender_id');
            $table->index('message_status');
            $table->index(['sender_type','sender_id']);
            $table->index('sent_at');
            $table->foreign('sender_id')->references('agent_id')->on('agent')->onDelete('set null');
        });
    }
    public function down(): void {
        Schema::dropIfExists('sms_log');
    }
};