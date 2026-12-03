<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the contacts table (people at each customer company)
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->foreignId('customer_id')                      // which company they work for
                  ->constrained()                                 // must be a real customer
                  ->restrictOnDelete();                           // a customer with contacts can't be deleted
            $table->string('name', 150);                          // e.g. "Nimal Perera"
            $table->string('designation', 100)->nullable();       // job title, e.g. "Logistics Manager"
            $table->string('phone', 30)->nullable();              // phone (form requires phone OR email)
            $table->string('email', 150)->nullable()->index();    // email (index = fast lookup for online enquiries later)
            $table->string('contact_type', 20)->default('main');  // main / billing / operations / other
            $table->boolean('is_primary')->default(false);        // the main person to contact (one per customer)
            $table->boolean('is_active')->default(true);          // switched off = left the company
            $table->timestamps();                                 // created_at and updated_at
        });
    }

    // Runs on rollback: removes the table
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};