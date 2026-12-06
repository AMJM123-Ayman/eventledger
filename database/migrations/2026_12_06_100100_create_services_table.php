<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The catalog the owner manages from the UI. A service may carry a task
        // template: picking it on an order creates that task for that team.
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('revenue_category', 60);
            $table->decimal('unit_price', 12, 2);
            $table->string('vat_treatment', 20)->default('standard');
            $table->string('task_team', 20)->nullable();
            $table->string('task_title')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
