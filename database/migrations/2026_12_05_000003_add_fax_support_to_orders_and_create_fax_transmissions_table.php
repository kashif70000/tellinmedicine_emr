<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('prescriptions', 'pharmacy_fax_snapshot')) {
                $table->string('pharmacy_fax_snapshot', 40)->nullable()->after('pharmacy_phone_snapshot');
            }
            if (!Schema::hasColumn('prescriptions', 'fax_status')) {
                $table->string('fax_status', 30)->default('not_sent')->after('email_error');
            }
            if (!Schema::hasColumn('prescriptions', 'fax_job_id')) {
                $table->string('fax_job_id', 64)->nullable()->after('fax_status');
            }
            if (!Schema::hasColumn('prescriptions', 'fax_sent_at')) {
                $table->timestamp('fax_sent_at')->nullable()->after('fax_job_id');
            }
            if (!Schema::hasColumn('prescriptions', 'fax_error')) {
                $table->text('fax_error')->nullable()->after('fax_sent_at');
            }
        });

        Schema::table('lab_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_orders', 'laboratory_fax_snapshot')) {
                $table->string('laboratory_fax_snapshot', 40)->nullable()->after('laboratory_phone_snapshot');
            }
            if (!Schema::hasColumn('lab_orders', 'fax_status')) {
                $table->string('fax_status', 30)->default('not_sent')->after('email_error');
            }
            if (!Schema::hasColumn('lab_orders', 'fax_job_id')) {
                $table->string('fax_job_id', 64)->nullable()->after('fax_status');
            }
            if (!Schema::hasColumn('lab_orders', 'fax_sent_at')) {
                $table->timestamp('fax_sent_at')->nullable()->after('fax_job_id');
            }
            if (!Schema::hasColumn('lab_orders', 'fax_error')) {
                $table->text('fax_error')->nullable()->after('fax_sent_at');
            }
        });

        if (!Schema::hasTable('fax_transmissions')) {
            Schema::create('fax_transmissions', function (Blueprint $table) {
                $table->id();
                $table->string('faxable_type');
                $table->unsignedBigInteger('faxable_id');
                $table->string('provider', 30)->default('faxage');
                $table->string('mode', 20)->default('sandbox');
                $table->string('recipient_name', 191);
                $table->string('recipient_fax', 20);
                $table->string('job_id', 64)->nullable()->index();
                $table->string('status', 30)->default('pending')->index();
                $table->text('status_detail')->nullable();
                $table->unsignedInteger('page_count')->nullable();
                $table->foreignId('sent_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->json('response_payload')->nullable();
                $table->json('webhook_payload')->nullable();
                $table->timestamps();

                $table->index(['faxable_type', 'faxable_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fax_transmissions');

        Schema::table('prescriptions', function (Blueprint $table) {
            foreach (['pharmacy_fax_snapshot', 'fax_status', 'fax_job_id', 'fax_sent_at', 'fax_error'] as $col) {
                if (Schema::hasColumn('prescriptions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('lab_orders', function (Blueprint $table) {
            foreach (['laboratory_fax_snapshot', 'fax_status', 'fax_job_id', 'fax_sent_at', 'fax_error'] as $col) {
                if (Schema::hasColumn('lab_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
