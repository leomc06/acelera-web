<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pesquisa por nome ignorando acentos.
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');

        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('apresentacao')->nullable();
            $table->string('categoria', 30)->index();
            $table->unsignedInteger('estoque_minimo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        // Mesmo nome e mesma apresentação (sem diferenciar maiúsculas) é o mesmo produto.
        DB::statement("CREATE UNIQUE INDEX produtos_identico ON produtos (lower(nome), lower(coalesce(apresentacao, '')))");

        Schema::create('lotes_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->date('data_validade')->nullable();
            $table->integer('quantidade');
        });
        // Um saldo por validade; "sem validade" também é um só.
        DB::statement('CREATE UNIQUE INDEX lotes_por_validade ON lotes_estoque (produto_id, data_validade) NULLS NOT DISTINCT');
        DB::statement('ALTER TABLE lotes_estoque ADD CONSTRAINT lotes_quantidade_positiva CHECK (quantidade > 0)');

        Schema::create('movimentacoes', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 10)->index();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->integer('quantidade'); // no ajuste é a diferença e pode ser negativa
            $table->timestamp('data')->index();
            $table->string('status', 10)->default('ativa');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo')->nullable();
            // entrada
            $table->string('tipo_origem', 10)->nullable();
            $table->string('identificacao_origem')->nullable();
            $table->string('documento')->nullable();
            $table->string('detalhe_origem')->nullable();
            $table->date('data_validade')->nullable();
            // saída
            $table->string('destino')->nullable();
            $table->string('retirado_por')->nullable();
            // ajuste
            $table->integer('quantidade_anterior')->nullable();
            $table->integer('quantidade_apurada')->nullable();
        });

        // De quais validades uma saída (ou ajuste para baixo) retirou, para poder desfazer.
        Schema::create('movimentacao_lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movimentacao_id')->constrained('movimentacoes')->cascadeOnDelete();
            $table->date('data_validade')->nullable();
            $table->unsignedInteger('quantidade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentacao_lotes');
        Schema::dropIfExists('movimentacoes');
        Schema::dropIfExists('lotes_estoque');
        Schema::dropIfExists('produtos');
    }
};
