<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('email');
            $table->string('telepon');
            $table->string('jenis_acara')->nullable();
            $table->date('tanggal_acara')->nullable();
            $table->string('anggaran')->nullable();
            $table->text('pesan');
            $table->string('status')->default('baru');
            $table->string('sumber')->default('form_kontak');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
