<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaksi_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number')->nullable();
            $table->foreignId('student_id')->constrained('elementary_students')->cascadeOnDelete();
            $table->string('nama_pembayaran');
            $table->date('tanggal_bayar');
            $table->unsignedBigInteger('nominal');
            $table->text('keterangan')->nullable(); // Nominal SPP (Presisi PostgreSQL)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi_pembayarans');
    }
};
