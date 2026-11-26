<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->string('borrower_name', 120);
            $table->string('borrower_reference', 80);
            $table->dateTime('loaned_at');
            $table->date('due_on');
            $table->dateTime('returned_at')->nullable();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('returned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['returned_at', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
