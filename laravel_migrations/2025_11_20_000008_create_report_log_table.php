<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('report_log', function (Blueprint $table) {
            $table->id('report_id');
            $table->enum('generated_by_type', ['Admin','Agent']);
            $table->unsignedBigInteger('generated_by_id')->nullable();
            $table->string('report_type', 100);
            $table->text('report_description')->nullable();
            $table->timestamp('generated_at')->useCurrent();
            $table->index('generated_by_id');
            $table->foreign('generated_by_id')->references('agent_id')->on('agent')->onDelete('set null');
        });
    }
    public function down(): void {
        Schema::dropIfExists('report_log');
    }
};