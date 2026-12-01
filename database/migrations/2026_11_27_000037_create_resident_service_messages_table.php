<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_service_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_service_account_id')
                ->constrained('resident_service_accounts')
                ->cascadeOnDelete();
            $table->string('sender_type', 20);
            $table->string('subject', 160);
            $table->text('body');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();

            $table->index(['resident_service_account_id', 'sender_type', 'created_at'], 'resident_messages_account_sender_created_index');
            $table->index(['sender_type', 'is_archived', 'is_read'], 'resident_messages_inbox_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_service_messages');
    }
};
