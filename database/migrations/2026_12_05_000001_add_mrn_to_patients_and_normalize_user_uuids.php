<?php

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('patients', 'mrn')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->string('mrn', 20)->nullable()->unique()->after('user_id');
            });
        }

        // Backfill random unique 7-digit MRN for existing patients
        Patient::query()->whereNull('mrn')->orWhere('mrn', '')->chunkById(100, function ($patients) {
            foreach ($patients as $patient) {
                $patient->forceFill(['mrn' => Patient::generateMrn()])->saveQuietly();
            }
        });

        // Normalize all user UUIDs to random unique 7-digit IDs
        User::query()->chunkById(100, function ($users) {
            foreach ($users as $user) {
                if (empty($user->uuid) || strlen((string) $user->uuid) !== 7 || ! ctype_digit((string) $user->uuid)) {
                    $user->forceFill(['uuid' => User::generateUuid()])->saveQuietly();
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('patients', 'mrn')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->dropUnique(['mrn']);
                $table->dropColumn('mrn');
            });
        }
    }
};
