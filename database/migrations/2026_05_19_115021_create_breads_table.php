<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A BREAD definition maps a configurable CRUD UI onto an existing
     * Eloquent model and its database table.
     */
    public function up(): void
    {
        Schema::create('breads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_plural');
            $table->string('slug')->unique();
            $table->string('model');
            $table->string('table_name');
            $table->string('icon')->nullable();
            $table->string('description')->nullable();
            $table->unsignedInteger('order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('breads');
    }
};
