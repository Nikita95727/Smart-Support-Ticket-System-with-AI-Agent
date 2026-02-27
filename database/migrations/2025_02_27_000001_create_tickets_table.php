<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('status')->default('open');
            $table->string('category')->nullable();
            $table->string('sentiment')->nullable();
            $table->text('suggested_reply')->nullable();
            $table->string('urgency')->nullable();
            $table->string('ai_status')->default('pending');
            $table->timestamp('ai_processed_at')->nullable();
            $table->text('ai_error')->nullable();
            $table->timestamps();
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->index('status');
            $table->index('category');
            $table->index('ai_status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
