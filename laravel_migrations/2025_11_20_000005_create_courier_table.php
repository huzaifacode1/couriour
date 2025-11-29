<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('courier', function (Blueprint $table) {
            $table->id('courier_id');
            $table->string('tracking_number', 100)->unique();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->enum('courier_type', ['Document','Parcel','Package','Other']);
            $table->string('courier_company', 100)->default('To Be Assigned');
            $table->string('origin', 255);
            $table->string('destination', 255);
            $table->date('delivery_date')->nullable();
            $table->enum('status', ['Pending','In Progress','Delivered','Cancelled'])->default('Pending');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index('customer_id');
            $table->index('agent_id');
            $table->foreign('customer_id')->references('customer_id')->on('customer')->onDelete('cascade');
            $table->foreign('agent_id')->references('agent_id')->on('agent')->onDelete('set null');
        });
    }
    public function down(): void {
        Schema::dropIfExists('courier');
    }
};