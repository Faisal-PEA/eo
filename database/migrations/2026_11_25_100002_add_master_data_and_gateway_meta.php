<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategoris', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->string('order_id')->nullable()->index()->after('metode');
            $table->string('transaction_id')->nullable()->index()->after('order_id');
            $table->string('payment_type')->nullable()->after('transaction_id');
            $table->string('fraud_status')->nullable()->after('payment_type');
        });
    }

    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropColumn(['order_id', 'transaction_id', 'payment_type', 'fraud_status']);
        });

        Schema::dropIfExists('settings');
        Schema::dropIfExists('kategoris');
    }
};
