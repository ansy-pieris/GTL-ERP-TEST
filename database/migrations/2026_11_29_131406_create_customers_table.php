<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the customers table (one row per company)
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->string('customer_code', 20)->unique();        // CUS-0001 — given by the system, never repeats
            $table->string('company_name', 150)->index();         // everyday name (index = fast search)
            $table->string('status', 20)->default('prospect');    // prospect / customer / inactive
            $table->foreignId('account_manager_id')               // which GTL user looks after them
                  ->nullable()                                    // can be empty (e.g. before assignment)
                  ->constrained('users')                          // must be a real user
                  ->nullOnDelete();                               // if the user is removed, just empty it
            $table->foreignId('billing_currency_id')              // which currency they're billed in
                  ->nullable()                                    // filled automatically with LKR if empty
                  ->constrained('currencies')                     // must be a real currency
                  ->restrictOnDelete();                           // a currency in use can't be deleted
            $table->boolean('is_intercompany')->default(false);   // group or related company
            $table->string('registered_name', 200)->nullable();   // legal name (usually at confirmation)
            $table->text('registered_address')->nullable();       // legal address
            $table->text('billing_address')->nullable();          // where invoices go
            $table->string('business_registration_no', 50)->nullable(); // BR number
            $table->string('tax_number', 50)->nullable();         // VAT / tax number
            $table->text('notes')->nullable();                    // free notes
            $table->timestamps();                                 // created_at and updated_at
        });
    }

    // Runs on rollback: removes the table
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};