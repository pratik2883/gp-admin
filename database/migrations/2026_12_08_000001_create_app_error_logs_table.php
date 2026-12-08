<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_error_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('app_name', 40)->default('gp_app')->index();
            $table->string('role', 40)->nullable()->index();
            $table->string('platform', 30)->nullable()->index();
            $table->string('app_version', 40)->nullable();
            $table->string('screen', 150)->nullable();
            $table->string('error_type', 40)->default('non_fatal')->index();
            $table->text('error_message');
            $table->longText('stack_trace')->nullable();
            $table->json('context')->nullable();
            $table->boolean('is_resolved')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_error_logs');
    }
};
