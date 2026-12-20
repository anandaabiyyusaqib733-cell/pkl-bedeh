<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('attendance_radius_meters')->default(100);
        });

        $locations = [
            [
                'id' => 1,
                'name' => 'PT. Daya Berkibar Jaya (TechAd)',
                'address' => 'Jl. Kemang Timur No.90, RT.1/RW.3, Bangka, Kec. Mampang Prpt., Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12730',
                'latitude' => -6.272895,
                'longitude' => 106.821045,
            ],
            [
                'id' => 2,
                'name' => 'PT Kals Corpora Indonesia',
                'address' => 'Jl. Moh. Kahfi 1 No.55, RT.3/RW.4, Jagakarsa, Kec. Jagakarsa, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12620',
                'latitude' => -6.321700,
                'longitude' => 106.811200,
            ],
            [
                'id' => 3,
                'name' => 'PT. Power Commerce Asia',
                'address' => 'Menara 165, Jl. TB Simatupang No.Kav.1 Lantai 19, Cilandak Tim., Ps. Minggu, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12560',
                'latitude' => -6.290622,
                'longitude' => 106.809482,
            ],
        ];

        foreach ($locations as $location) {
            DB::table('companies')
                ->where('id', $location['id'])
                ->where('name', $location['name'])
                ->where('address', $location['address'])
                ->update([
                    'latitude' => $location['latitude'],
                    'longitude' => $location['longitude'],
                    'attendance_radius_meters' => 100,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'attendance_radius_meters']);
        });
    }
};
