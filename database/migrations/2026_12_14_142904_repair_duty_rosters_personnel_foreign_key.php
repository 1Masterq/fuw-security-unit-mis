<?php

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
        // Repairs a SQLite-only foreign key problem; MySQL rejects the DROP INDEX syntax below.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            return;
        }

        if (!Schema::hasTable('personnel')) {
            return;
        }

        if (Schema::hasTable('duty_rosters_old') && Schema::hasTable('duty_rosters')) {
            Schema::drop('duty_rosters_old');
        } elseif (Schema::hasTable('duty_rosters_old') && !Schema::hasTable('duty_rosters')) {
            Schema::rename('duty_rosters_old', 'duty_rosters');
        }

        if (!Schema::hasTable('duty_rosters')) {
            return;
        }

        \Illuminate\Support\Facades\DB::statement('DROP INDEX IF EXISTS duty_rosters_personnel_id_duty_date_shift_start_unique');
        Schema::rename('duty_rosters', 'duty_rosters_old');
        \Illuminate\Support\Facades\DB::statement('DROP INDEX IF EXISTS duty_rosters_personnel_id_duty_date_shift_start_unique');

        Schema::create('duty_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->date('duty_date');
            $table->time('shift_start');
            $table->time('shift_end');
            $table->string('post')->nullable();
            $table->string('status')->default('Scheduled');
            $table->timestamps();
            $table->unique(['personnel_id', 'duty_date', 'shift_start']);
        });

        $rows=\Illuminate\Support\Facades\DB::table('duty_rosters_old')->get();
        foreach ($rows as $row) {
            \Illuminate\Support\Facades\DB::table('duty_rosters')->insert((array)$row);
        }
        Schema::drop('duty_rosters_old');
    }

    public function down(): void
    {
        // Rebuilding the repaired table is non-destructive; no reverse migration is needed.
    }
};
