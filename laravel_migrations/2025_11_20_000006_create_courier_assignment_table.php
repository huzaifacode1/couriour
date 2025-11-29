<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('courier_assignment', function (Blueprint $table) {
            $table->id('assignment_id');
            $table->unsignedBigInteger('courier_id');
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('assigned_by_admin_id')->nullable();
            $table->timestamp('assigned_at')->useCurrent();
            $table->enum('handover_status', ['Assigned','Acknowledged','In Progress','Completed'])->default('Assigned');
            $table->text('handover_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->index('courier_id');
            $table->index('agent_id');
            $table->index('handover_status');
            $table->foreign('courier_id')->references('courier_id')->on('courier')->onDelete('cascade');
            $table->foreign('agent_id')->references('agent_id')->on('agent')->onDelete('cascade');
        });
    }
    public function down(): void {
        Schema::dropIfExists('courier_assignment');
    }
};