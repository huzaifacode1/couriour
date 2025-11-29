<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('shipment_status', function (Blueprint $table) {
            $table->id('status_id');
            $table->unsignedBigInteger('courier_id');
            $table->enum('status', ['Pending','In Progress','Delivered','Cancelled']);
            $table->text('status_update')->nullable();
            $table->timestamp('updated_at')->useCurrent();
            $table->index('courier_id');
            $table->foreign('courier_id')->references('courier_id')->on('courier')->onDelete('cascade');
        });
    }
    public function down(): void {
        Schema::dropIfExists('shipment_status');
    }
};