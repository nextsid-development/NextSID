<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institution_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('institutions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('institution_categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('leader_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('group_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('resident_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('group_categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('leader_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('population_supplements', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('population_supplement_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplement_id')->constrained('population_supplements')->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['supplement_id', 'resident_id']);
        });

        $now = now();

        foreach ([
            ['Lembaga Kemasyarakatan', 'Lembaga desa yang dibentuk warga.', 10],
            ['Organisasi Desa', 'Organisasi dan kelompok pemerintahan desa.', 20],
        ] as [$name, $description, $sortOrder]) {
            DB::table('institution_categories')->insert([
                'name' => $name,
                'description' => $description,
                'is_active' => true,
                'sort_order' => $sortOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ([
            ['Kelompok Tani', 'Kelompok pertanian dan peternakan.', 10],
            ['Kelompok Pemberdayaan Masyarakat', 'Kelompok pemberdayaan desa.', 20],
            ['Kelompok Usaha', 'Kelompok ekonomi dan usaha masyarakat.', 30],
        ] as [$name, $description, $sortOrder]) {
            DB::table('group_categories')->insert([
                'name' => $name,
                'description' => $description,
                'is_active' => true,
                'sort_order' => $sortOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('population_supplement_members');
        Schema::dropIfExists('population_supplements');
        Schema::dropIfExists('resident_groups');
        Schema::dropIfExists('group_categories');
        Schema::dropIfExists('institutions');
        Schema::dropIfExists('institution_categories');
    }
};
