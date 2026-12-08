<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah kolom status di registrations menjadi VARCHAR(30) agar mendukung 'pending_payment', 'paid', 'expired', dll.
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('status', 30)->default('pending_payment')->change();
        });

        // Buat tabel transactions untuk menyimpan riwayat pembayaran Midtrans
        Schema::create('transactions', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->foreignId('registration_id');
            $table->string('order_id', 100)->unique();
            $table->string('presale_name', 100)->nullable();
            $table->unsignedBigInteger('amount')->default(0);
            $table->string('payment_status', 30)->default('pending'); // pending, settlement, capture, expire, cancel, deny
            $table->string('payment_type', 50)->nullable();
            $table->text('snap_token')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->foreign('registration_id')
                ->references('registration_id')
                ->on('registrations')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};