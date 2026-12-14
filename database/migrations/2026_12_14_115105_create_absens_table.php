<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penempatan_id')
                ->constrained('penempatan_pkl')   // <-- ini yang benar
                ->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['sakit', 'izin']);
            $table->text('keterangan')->nullable();
            $table->text('dokumentasi')->nullable();
            $table->timestamps();

            $table->unique(['penempatan_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absens');
    }
};
