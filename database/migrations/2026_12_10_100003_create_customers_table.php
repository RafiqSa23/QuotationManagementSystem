<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_owner_id')->constrained('users');
            $table->string('company_name', 200);
            $table->string('pic_name', 150);
            $table->string('pic_title', 100)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('npwp', 30)->nullable();
            $table->text('billing_address');
            $table->string('default_payment_terms', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('CREATE INDEX idx_customers_company_name ON customers (company_name)');
        DB::statement('CREATE INDEX idx_customers_sales_owner ON customers (sales_owner_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
