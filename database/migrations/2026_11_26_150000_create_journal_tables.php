<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * General journal: one header per entry, two or more lines that must balance.
 * Posted entries are never edited; they are corrected by a reversing entry.
 * Auto-posted entries point at their source row (source_type + source_id), and
 * the unique key on that pair stops the same row being posted twice.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('journal_entries', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->string('entry_no', 20);
      $table->date('entry_date');
      $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
      $table->string('memo', 255);
      $table->string('reference', 60)->nullable();
      $table->string('source_type', 30)->default('manual');
      $table->unsignedBigInteger('source_id')->nullable();
      $table->enum('status', ['draft', 'posted', 'void'])->default('draft');
      $table->decimal('total', 15, 2)->default(0);
      $table->foreignId('reverses_id')->nullable()->constrained('journal_entries')->nullOnDelete();
      $table->foreignId('reversed_by_id')->nullable()->constrained('journal_entries')->nullOnDelete();
      $table->timestamp('posted_at')->nullable();
      $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
      $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();

      $table->unique(['school_id', 'entry_no']);
      $table->unique(['school_id', 'source_type', 'source_id']);
      $table->index(['school_id', 'status', 'entry_date']);
    });

    Schema::create('journal_lines', function (Blueprint $table) {
      $table->id();
      $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
      $table->unsignedSmallInteger('line_no');
      $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
      $table->decimal('debit', 15, 2)->default(0);
      $table->decimal('credit', 15, 2)->default(0);
      $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
      $table->string('memo', 255)->nullable();
      $table->timestamps();

      $table->index(['account_id', 'journal_entry_id']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('journal_lines');
    Schema::dropIfExists('journal_entries');
  }
};
