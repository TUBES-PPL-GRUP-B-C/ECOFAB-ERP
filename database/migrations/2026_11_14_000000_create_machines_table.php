<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->decimal('power_kw', 10, 3)->default(0);     // daya mesin dalam kW
            $table->string('power_unit', 20)->default('kW');     // satuan daya (kW)
            $table->foreignId('emission_factor_id')             // FK ke faktor emisi listrik
                  ->nullable()
                  ->constrained('emission_factors')
                  ->nullOnDelete();
            $table->string('status', 20)->default('active');    // active | maintenance | inactive
            $table->date('maintenance_due')->nullable();         // jadwal maintenance berikutnya
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
