<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('status')->default('active')->after('role');
            $table->timestamp('last_login_at')->nullable()->after('status');
        });

        Schema::table('pakets', function (Blueprint $table) {
            $table->softDeletes();
            $table->integer('urutan')->default(0)->after('is_active');
        });

        Schema::table('addons', function (Blueprint $table) {
            $table->softDeletes();
            $table->text('deskripsi')->nullable()->after('kategori');
            $table->boolean('is_active')->default(true)->after('harga');
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->softDeletes();
            $table->text('admin_note')->nullable()->after('catatan');
        });

        Schema::table('galeris', function (Blueprint $table) {
            $table->softDeletes();
            $table->boolean('is_active')->default(true)->after('kategori');
            $table->integer('urutan')->default(0)->after('is_active');
            $table->string('alt')->nullable()->after('gambar');
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->foreignId('verified_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action')->index();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('description')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('pesanan_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_status_histories');
        Schema::dropIfExists('activity_logs');

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn('verified_at');
        });

        Schema::table('galeris', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'urutan', 'alt', 'deleted_at']);
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn(['admin_note', 'deleted_at']);
        });

        Schema::table('addons', function (Blueprint $table) {
            $table->dropColumn(['deskripsi', 'is_active', 'deleted_at']);
        });

        Schema::table('pakets', function (Blueprint $table) {
            $table->dropColumn(['urutan', 'deleted_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['status', 'last_login_at', 'deleted_at']);
        });
    }
};
