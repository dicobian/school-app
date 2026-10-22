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
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('elementary_students')->cascadeOnDelete();
            $table->foreignId('fee_type_id')->constrained(('fee_types'))->cascadeOnDelete();
            $table->string('tahun_ajaran');
            $table->string('nama_tagihan');
            $table->string('period_key')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('diskon')->default(0);
            $table->unsignedBigInteger('nominal');
            $table->unsignedBigInteger('total')->storedAs('nominal - diskon')->after('diskon');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->string('status')->default('belum_lunas');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->unique([
                'student_id', 'tahun_ajaran', 'fee_type_id', 'period_key'
            ], 'bills_unique_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
