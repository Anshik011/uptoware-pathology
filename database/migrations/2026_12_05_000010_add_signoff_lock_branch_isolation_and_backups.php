<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('is_active')->constrained()->nullOnDelete();
            }
        });

        Schema::table('lab_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_orders', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('pathologist_signature');
            }
            if (!Schema::hasColumn('lab_orders', 'signature_hash')) {
                $table->string('signature_hash', 64)->nullable()->after('is_locked');
            }
        });

        Schema::table('lab_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_reports', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('approved_at');
            }
            if (!Schema::hasColumn('lab_reports', 'signature_hash')) {
                $table->string('signature_hash', 64)->nullable()->after('is_locked');
            }
        });

        if (!Schema::hasTable('db_backups')) {
            Schema::create('db_backups', function (Blueprint $table) {
                $table->id();
                $table->string('filename');
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('driver')->default('local');
                $table->string('offserver_status')->default('Local Only');
                $table->string('offserver_target')->nullable();
                $table->string('checksum_sha256', 64)->nullable();
                $table->string('created_by')->default('System Scheduler');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('db_backups');

        Schema::table('lab_reports', function (Blueprint $table) {
            $table->dropColumn(['is_locked', 'signature_hash']);
        });

        Schema::table('lab_orders', function (Blueprint $table) {
            $table->dropColumn(['is_locked', 'signature_hash']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }
};
