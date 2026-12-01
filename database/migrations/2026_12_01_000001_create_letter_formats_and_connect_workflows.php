<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_formats', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('kind', 20)->default('standard')->index();
            $table->string('code', 40)->nullable();
            $table->string('number_format', 255)
                ->default('[kode_surat]/[nomor,3]/[kode_desa]/[bulan_romawi]/[tahun]');
            $table->string('logo_source', 20)->default('village');
            $table->string('garuda_logo_path')->nullable();
            $table->json('form_fields')->nullable();
            $table->longText('template');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        DB::table('letter_formats')->insert([
            [
                'name' => 'Surat Keterangan Umum (contoh, sesuaikan aturan daerah)',
                'slug' => 'surat-keterangan-umum',
                'kind' => 'standard',
                'code' => 'SK',
                'number_format' => '[kode_surat]/[nomor,3]/[kode_desa]/[bulan_romawi]/[tahun]',
                'logo_source' => 'village',
                'form_fields' => json_encode([]),
                'template' => '<p>Yang bertanda tangan di bawah ini, {{jabatan_penandatangan}} {{nama_desa}}, menerangkan bahwa:</p><table><tbody><tr><th>Nama</th><td>{{nama}}</td></tr><tr><th>NIK</th><td>{{nik}}</td></tr><tr><th>Alamat</th><td>{{alamat}}</td></tr></tbody></table><p>{{keperluan}}</p><p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>',
                'sort_order' => 10,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Surat Dinas (contoh, sesuaikan aturan daerah)',
                'slug' => 'surat-dinas',
                'kind' => 'dinas',
                'code' => 'SD',
                'number_format' => '[kode_surat]/[nomor,3]/[kode_desa]/[bulan_romawi]/[tahun]',
                'logo_source' => 'village',
                'form_fields' => json_encode([
                    ['key' => 'tujuan_surat', 'label' => 'Tujuan surat', 'type' => 'text', 'required' => true],
                    ['key' => 'isi_surat', 'label' => 'Isi surat', 'type' => 'textarea', 'required' => true],
                ]),
                'template' => '<p>Kepada Yth. {{tujuan_surat}}</p><p>Dengan hormat,</p><p>{{isi_surat}}</p><p>Demikian disampaikan. Atas perhatian dan kerja sama Saudara, kami ucapkan terima kasih.</p>',
                'sort_order' => 20,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $defaultFormatId = DB::table('letter_formats')
            ->where('slug', 'surat-keterangan-umum')
            ->value('id');

        Schema::table('resident_service_types', function (Blueprint $table): void {
            $table->foreignId('letter_format_id')
                ->nullable()
                ->constrained('letter_formats')
                ->nullOnDelete();
        });
        DB::table('resident_service_types')
            ->whereNull('letter_format_id')
            ->update(['letter_format_id' => $defaultFormatId]);

        Schema::table('resident_service_requests', function (Blueprint $table): void {
            $table->json('form_data')->nullable();
        });

        Schema::table('issued_letters', function (Blueprint $table): void {
            $table->foreignId('letter_format_id')
                ->nullable()
                ->constrained('letter_formats')
                ->nullOnDelete();
            $table->foreignId('service_request_id')
                ->nullable()
                ->unique()
                ->constrained('resident_service_requests')
                ->nullOnDelete();
            $table->string('recipient_name', 255)->nullable();
            $table->text('recipient_address')->nullable();
            $table->json('template_values')->nullable();
            $table->foreignId('resident_id')->nullable()->change();
        });

        Schema::create('letter_number_counters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_format_id')
                ->constrained('letter_formats')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['letter_format_id', 'year'], 'letter_number_counters_format_year_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_number_counters');

        Schema::table('issued_letters', function (Blueprint $table): void {
            $table->dropForeign(['letter_format_id']);
            $table->dropForeign(['service_request_id']);
            $table->dropUnique(['service_request_id']);
            $table->dropColumn([
                'letter_format_id',
                'service_request_id',
                'recipient_name',
                'recipient_address',
                'template_values',
            ]);
            $table->foreignId('resident_id')->nullable(false)->change();
        });
        Schema::table('resident_service_requests', function (Blueprint $table): void {
            $table->dropColumn('form_data');
        });
        Schema::table('resident_service_types', function (Blueprint $table): void {
            $table->dropForeign(['letter_format_id']);
            $table->dropColumn('letter_format_id');
        });
        Schema::dropIfExists('letter_formats');
    }
};
