<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_bookings', function (Blueprint $table) {
            $table->string('service_unit', 120)->default('Lainnya')->after('purpose');
            $table->boolean('needs_music')->default(false)->after('service_unit');
            $table->text('music_equipment')->nullable()->after('needs_music');
            $table->boolean('needs_multimedia')->default(false)->after('music_equipment');
            $table->text('multimedia_equipment')->nullable()->after('needs_multimedia');
        });
    }

    public function down(): void
    {
        Schema::table('room_bookings', function (Blueprint $table) {
            $table->dropColumn([
                'service_unit',
                'needs_music',
                'music_equipment',
                'needs_multimedia',
                'multimedia_equipment',
            ]);
        });
    }
};
