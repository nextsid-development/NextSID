<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('resident_service_types')) {
            Schema::create('resident_service_types', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 160)->unique();
                $table->text('description')->nullable();
                $table->json('required_documents');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('resident_service_requests')) {
            Schema::create('resident_service_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('resident_service_account_id')
                    ->constrained('resident_service_accounts')
                    ->cascadeOnDelete();
                $table->foreignId('resident_service_type_id')
                    ->constrained('resident_service_types')
                    ->restrictOnDelete();
                $table->string('service_name', 160);
                $table->string('contact_phone', 30)->nullable();
                $table->text('details')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->text('review_note')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at'], 'resident_service_requests_status_created_idx');
            });
        }

        if (! Schema::hasTable('resident_service_request_documents')) {
            Schema::create('resident_service_request_documents', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('resident_service_request_id');
                $table->unsignedBigInteger('resident_service_document_id');
                $table->foreign('resident_service_request_id', 'resident_request_documents_request_fk')
                    ->references('id')
                    ->on('resident_service_requests')
                    ->cascadeOnDelete();
                $table->foreign('resident_service_document_id', 'resident_request_documents_document_fk')
                    ->references('id')
                    ->on('resident_service_documents')
                    ->restrictOnDelete();
                $table->string('requirement_name', 100);
                $table->timestamps();

                $table->unique(
                    ['resident_service_request_id', 'requirement_name'],
                    'resident_service_request_requirement_unique'
                );
            });
        }

        if (! Schema::hasTable('resident_service_request_status_logs')) {
            Schema::create('resident_service_request_status_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('resident_service_request_id');
                $table->foreign('resident_service_request_id', 'resident_request_status_request_fk')
                    ->references('id')
                    ->on('resident_service_requests')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('from_status')->nullable();
                $table->unsignedTinyInteger('to_status');
                $table->string('actor_type', 20);
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['resident_service_request_id', 'created_at'], 'resident_service_request_logs_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_service_request_status_logs');
        Schema::dropIfExists('resident_service_request_documents');
        Schema::dropIfExists('resident_service_requests');
        Schema::dropIfExists('resident_service_types');
    }
};
