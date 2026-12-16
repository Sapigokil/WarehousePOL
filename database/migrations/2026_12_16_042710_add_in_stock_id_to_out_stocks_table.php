<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('out_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('in_stock_id')->nullable()->after('material_id');
            $table->foreign('in_stock_id')->references('id')->on('in_stocks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('out_stocks', function (Blueprint $table) {
            $table->dropForeign(['in_stock_id']);
            $table->dropColumn('in_stock_id');
        });
    }
};