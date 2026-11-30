<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->string('path')->nullable(); // removed once the scan finishes
            $table->string('status', 16)->default('queued'); // queued | running | done | failed
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('total_lines')->default(0);
            $table->unsignedInteger('findings')->default(0);
            $table->json('logs')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_scans');
    }
};
