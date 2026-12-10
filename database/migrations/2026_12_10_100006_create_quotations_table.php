<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->foreignId('root_quotation_id')->nullable()->constrained('quotations');
            $table->foreignId('parent_quotation_id')->nullable()->constrained('quotations');
            $table->string('quotation_number', 50)->unique();
            $table->integer('revision_number')->default(0);
            $table->boolean('is_latest')->default(true);
            $table->string('status', 20)->default('draft');
            $table->date('quotation_date');
            $table->date('valid_until');
            $table->string('payment_terms', 150);
            $table->text('terms_and_conditions')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->decimal('subtotal', 19, 4)->default(0);
            $table->string('discount_type', 20)->default('fixed');
            $table->decimal('discount_value', 19, 4)->default(0);
            $table->decimal('discount_amount', 19, 4)->default(0);
            $table->decimal('dpp_amount', 19, 4)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 19, 4)->default(0);
            $table->decimal('grand_total', 19, 4)->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        DB::statement('CREATE INDEX idx_quotations_list ON quotations (is_latest, status, created_at DESC)');
        DB::statement("CREATE INDEX idx_quotations_expiry ON quotations (status, valid_until) WHERE status = 'sent'");
        DB::statement('CREATE INDEX idx_quotations_customer ON quotations (customer_id, created_at DESC)');
        DB::statement('CREATE INDEX idx_quotations_root ON quotations (root_quotation_id, revision_number)');
        DB::statement('CREATE INDEX idx_quotations_created_by ON quotations (created_by, created_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
