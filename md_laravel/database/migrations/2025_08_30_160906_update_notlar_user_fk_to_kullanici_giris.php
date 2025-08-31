<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notlar', function (Blueprint $table) {
            // mevcut foreign key adını Laravel varsayılanına göre tahmin edip düşürmeye çalış
            // eğer isim farklıysa manuel SQL gerekebilir
            try {
                $table->dropForeign(['user_id']);
            } catch (\Throwable $e) {
                // ignore: farklı isimli FK olabilir
            }
            $table->foreign('user_id')->references('id')->on('kullanici_giris')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notlar', function (Blueprint $table) {
            try {
                $table->dropForeign(['user_id']);
            } catch (\Throwable $e) {
                // ignore
            }
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
