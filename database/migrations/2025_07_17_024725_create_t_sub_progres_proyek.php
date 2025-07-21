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
        Schema::create('t_sub_progres_proyek', function (Blueprint $table) {
            $table->string('sub_progres_proyek_id', 36)->primary();
            $table->string('progres_proyek_id', 36);
            $table->string('nama_sub_progres');
            $table->text('deskripsi_sub_progres')->nullable();
            $table->integer('persentase_sub_progres');

            $table->dateTime('created_at')->nullable();
            $table->string('created_by', 36)->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->string('updated_by', 36)->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->string('deleted_by', 36)->nullable();

            $table->foreign('progres_proyek_id')->references('progres_proyek_id')->on('t_progres_proyek');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_sub_progres_proyek');
    }
};
