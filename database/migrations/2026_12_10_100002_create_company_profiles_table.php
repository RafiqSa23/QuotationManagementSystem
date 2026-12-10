<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 10)->unique();
            $table->string('npwp', 30)->nullable();
            $table->text('address');
            $table->string('phone', 30);
            $table->string('email', 150);
            $table->string('logo_path', 255)->nullable();
            $table->text('bank_account_info')->nullable();
            $table->text('default_terms')->nullable();
            $table->decimal('default_tax_rate', 5, 2)->default(11.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_profiles');
    }
};
