<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('green_boms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('version', 30);
            $table->decimal('output_qty', 12, 3)->default(1.0);
            $table->decimal('total_emission', 15, 4)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'version']);
        });

        Schema::create('green_bom_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('green_bom_id')->constrained('green_boms')->cascadeOnDelete();
            $table->string('material_name', 150);
            $table->foreignId('emission_factor_id')->nullable()->constrained('emission_factors')->nullOnDelete();
            $table->decimal('quantity', 12, 4);
            $table->string('unit', 30)->default('kg');
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('subtotal_emission', 15, 4)->default(0);
            $table->decimal('subtotal_cost', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('green_bom_machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('green_bom_id')->constrained('green_boms')->cascadeOnDelete();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->decimal('hours', 10, 3)->default(1.0);
            $table->decimal('power_kw', 10, 3)->default(0);
            $table->decimal('rate_per_hour', 15, 2)->default(0);
            $table->decimal('subtotal_emission', 15, 4)->default(0);
            $table->decimal('subtotal_cost', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('green_bom_machines');
        Schema::dropIfExists('green_bom_materials');
        Schema::dropIfExists('green_boms');
    }
};
