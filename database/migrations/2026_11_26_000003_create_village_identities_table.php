<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_identities', function (Blueprint $table) {
            $table->id();
            $table->string('village_name', 100);
            $table->string('village_code', 30)->nullable();
            $table->string('bps_code', 30)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('head_name', 100)->nullable();
            $table->string('head_nip', 50)->nullable();
            $table->text('office_address')->nullable();
            $table->string('email', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('mobile', 30)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('district_name', 100)->nullable();
            $table->string('district_code', 30)->nullable();
            $table->string('district_head_name', 100)->nullable();
            $table->string('district_head_nip', 50)->nullable();
            $table->string('regency_name', 100)->nullable();
            $table->string('regency_code', 30)->nullable();
            $table->string('province_name', 100)->nullable();
            $table->string('province_code', 30)->nullable();
            $table->string('notification_contact_name', 100)->nullable();
            $table->string('notification_contact_phone', 30)->nullable();
            $table->string('notification_contact_role', 100)->nullable();
            $table->text('ecology_land_type')->nullable();
            $table->text('ecology_topography')->nullable();
            $table->text('natural_resources')->nullable();
            $table->text('flora_fauna')->nullable();
            $table->text('disaster_risk')->nullable();
            $table->text('local_wisdom')->nullable();
            $table->text('internet_network_type')->nullable();
            $table->text('internet_provider')->nullable();
            $table->text('internet_coverage')->nullable();
            $table->text('internet_speed')->nullable();
            $table->text('public_internet_access')->nullable();
            $table->string('village_status', 30)->nullable();
            $table->string('indigenous_organization', 150)->nullable();
            $table->text('indigenous_territory')->nullable();
            $table->text('indigenous_rules')->nullable();
            $table->string('indigenous_regulation', 255)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('office_photo_path')->nullable();
            $table->string('indigenous_structure_path')->nullable();
            $table->string('indigenous_regulation_document_path')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_identities');
    }
};
