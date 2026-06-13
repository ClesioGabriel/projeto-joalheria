<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Índice
        DB::unprepared('CREATE INDEX idx_sales_date ON sales(date);');

        // 2. View: Usamos o comando "OR REPLACE" para reescrever a view caso ela tenha sobrevivido à limpeza
        DB::unprepared('
            CREATE OR REPLACE VIEW vw_relatorio_vendas_completas AS
            SELECT 
                s.id AS sale_id, 
                s.date AS sale_date, 
                c.name AS customer_name, 
                p.name AS product_name, 
                si.quantity, 
                si.subtotal
            FROM sales s
            JOIN customers c ON s.customer_id = c.id
            JOIN sale_items si ON s.id = si.sale_id
            JOIN products p ON si.product_id = p.id;
        ');

        // 3. Trigger: Apagamos antes se já existir, para evitar erro de duplicidade
        DB::unprepared('DROP TRIGGER IF EXISTS trg_atualiza_estoque_venda;');
        DB::unprepared('
            CREATE TRIGGER trg_atualiza_estoque_venda
            AFTER INSERT ON sale_items
            FOR EACH ROW
            BEGIN
                UPDATE products 
                SET stock = stock - NEW.quantity 
                WHERE id = NEW.product_id;
            END;
        ');

        // 4. Stored Procedure: Apagamos antes se já existir
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_concluir_venda;");
        DB::unprepared("
            CREATE PROCEDURE sp_concluir_venda (IN p_sale_id INT)
            BEGIN
                UPDATE sales
                SET status = 'concluido'
                WHERE id = p_sale_id;
            END;
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_concluir_venda;');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_atualiza_estoque_venda;');
        DB::unprepared('DROP VIEW IF EXISTS vw_relatorio_vendas_completas;');
        
        // Evita erro no rollback caso a tabela já tenha sido destruída
        try {
            DB::unprepared('ALTER TABLE sales DROP INDEX idx_sales_date;');
        } catch (\Exception $e) {
            // Ignora se o índice não existir
        }
    }
};