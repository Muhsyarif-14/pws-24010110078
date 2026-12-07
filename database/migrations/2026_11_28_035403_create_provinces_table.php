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
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();                           // kolom id
            $table->string('code', 10)->unique();   // kolom code
            $table->string('name', 100);            // kolom name
            $table->timestamps();                   // kolom created_at dan updated_at
            $table->softDeletes();                  // kolom deleted_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provinces');
    }
};
