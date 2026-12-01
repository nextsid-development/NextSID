<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $regionPaths = [];
        $ambiguousPaths = [];

        DB::table('regions as rt')
            ->join('regions as rw', 'rw.id', '=', 'rt.parent_id')
            ->join('regions as dusun', 'dusun.id', '=', 'rw.parent_id')
            ->where('rt.type', 'rt')
            ->where('rw.type', 'rw')
            ->where('dusun.type', 'dusun')
            ->select([
                'rt.id as region_id',
                'rt.name as rt_name',
                'rw.name as rw_name',
                'dusun.name as dusun_name',
            ])
            ->orderBy('rt.id')
            ->get()
            ->each(function (object $region) use (&$regionPaths, &$ambiguousPaths): void {
                $key = json_encode([$region->dusun_name, $region->rw_name, $region->rt_name], JSON_THROW_ON_ERROR);

                if (isset($ambiguousPaths[$key])) {
                    return;
                }

                if (array_key_exists($key, $regionPaths)) {
                    unset($regionPaths[$key]);
                    $ambiguousPaths[$key] = true;

                    return;
                }

                $regionPaths[$key] = $region;
            });

        foreach ($regionPaths as $region) {
            DB::table('residents')
                ->whereNull('region_id')
                ->where('dusun', $region->dusun_name)
                ->where('rw', $region->rw_name)
                ->where('rt', $region->rt_name)
                ->update(['region_id' => $region->region_id]);
        }
    }

    public function down(): void
    {
        // The backfill only adds derived links; the preceding migration removes the column.
    }
};
