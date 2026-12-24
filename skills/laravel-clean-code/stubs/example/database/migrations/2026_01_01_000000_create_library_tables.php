<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->unsignedBigInteger('organization_id')->nullable()->index());

        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->foreignId('created_by')->constrained('users');
            $table->string('title', 150);
            $table->string('code', 30);
            $table->string('status', 20);
            $table->timestamps();
            $table->unique(['organization_id', 'code']);
        });

        Schema::create('loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('borrower', 100);
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('book_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('name');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_files');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('books');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['organization_id']);
            $table->dropColumn('organization_id');
        });
    }
};
