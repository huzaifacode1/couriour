<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sms_report', function (Blueprint $table) {
            $table->id('report_id');
            $table->enum('sender_type', ['admin','agent']);
            $table->unsignedBigInteger('sender_id');
            $table->date('report_date');
            $table->integer('total_sms')->default(0);
            $table->integer('delivered')->default(0);
            $table->integer('failed')->default(0);
            $table->integer('pending')->default(0);
            $table->decimal('delivery_rate', 5, 2)->default(0.00);
            $table->decimal('total_cost', 10, 2)->default(0.00);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['sender_type','sender_id','report_date'],'unique_report');
            $table->index('report_date');
            $table->index(['sender_type','sender_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('sms_report');
    }
};