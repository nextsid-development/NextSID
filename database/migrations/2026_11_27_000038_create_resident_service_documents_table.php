<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_service_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_service_account_id')
                ->constrained('resident_service_accounts')
                ->cascadeOnDelete();
            $table->string('document_type', 100);
            $table->string('name', 160);
            $table->string('original_name', 255);
            $table->string('path');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            $table->timestamps();

            $table->index(
                ['resident_service_account_id', 'document_type'],
                'resident_service_docs_account_type_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_service_documents');
    }
};
