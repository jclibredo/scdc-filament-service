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
        Schema::create('inven_in', function (Blueprint $table) {
            $table->id();
            $table->string('itemcode')->index();
            $table->string('origin')->index();
            $table->integer('qty');
            $table->string('serial_num')->nullable()->index();
            $table->string('ps')->nullable()->index();
            $table->string('ts')->nullable()->index();
            $table->string('origin_type');
            $table->string('purchasedetails');
            $table->string('po')->nullable()->index();
            $table->string('mr')->nullable()->index();
            $table->string('remarks')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inven_in');
    }
};
