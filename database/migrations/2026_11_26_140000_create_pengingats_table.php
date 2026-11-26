<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengingats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained()->cascadeOnDelete();
            $table->string('jenis');
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['pesanan_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingats');
    }
};
