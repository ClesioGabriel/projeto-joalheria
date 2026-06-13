<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            
            $table->date('date');
            
            // AQUI ESTÁ A SOLUÇÃO: Colocamos nullable(). Assim o banco nunca vai travar
            // caso algum teste do Laravel envie essa data em branco.
            $table->date('date_finish')->nullable(); 
            
            $table->string('status')->default('em_aberto');
            $table->decimal('total_amount', 10, 2)->default(0); // Padrão zero de segurança
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};