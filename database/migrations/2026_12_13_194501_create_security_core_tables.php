<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('password');
            $table->string('phone', 30)->nullable()->after('is_active');
        });

        Schema::create('personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('staff_number')->unique();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('department')->default('Security Unit');
            $table->string('position');
            $table->string('employment_status')->default('Active');
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('full_name');
            $table->string('phone', 30)->nullable();
            $table->string('identification_type');
            $table->string('identification_reference');
            $table->string('purpose');
            $table->string('host_name')->nullable();
            $table->string('host_department')->nullable();
            $table->string('entry_gate');
            $table->foreignId('registered_by')->constrained('users');
            $table->foreignId('checked_out_by')->nullable()->constrained('users');
            $table->timestamp('arrival_at');
            $table->timestamp('departure_at')->nullable();
            $table->string('exit_gate')->nullable();
            $table->string('verification_status')->default('Pending');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['departure_at', 'arrival_at']);
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number')->unique();
            $table->string('vehicle_type');
            $table->string('make')->nullable();
            $table->string('model')->nullable();
            $table->string('colour')->nullable();
            $table->string('ownership_class')->default('Visitor');
            $table->string('classification')->default('Visitor');
            $table->string('security_status')->default('Normal');
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('vehicle_movements', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->string('entry_driver_name');
            $table->string('entry_driver_phone', 30)->nullable();
            $table->string('purpose');
            $table->string('destination')->nullable();
            $table->string('entry_gate');
            $table->timestamp('entry_at');
            $table->foreignId('entry_gatekeeper_id')->constrained('users');
            $table->timestamp('exit_at')->nullable();
            $table->string('exit_gate')->nullable();
            $table->foreignId('exit_gatekeeper_id')->nullable()->constrained('users');
            $table->string('current_driver_name')->nullable();
            $table->string('verification_status')->default('Verified');
            $table->text('exception_notes')->nullable();
            $table->boolean('has_exception')->default(false);
            $table->timestamps();
            $table->index(['vehicle_id', 'exit_at']);
        });

        Schema::create('driver_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_movement_id')->constrained()->cascadeOnDelete();
            $table->string('original_driver');
            $table->string('new_driver');
            $table->timestamp('handover_at');
            $table->string('reason');
            $table->string('verification_status')->default('Pending');
            $table->string('authorisation_status')->default('Pending');
            $table->foreignId('recorded_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cameras', function (Blueprint $table) {
            $table->id();
            $table->string('camera_identifier')->unique();
            $table->string('location');
            $table->string('coverage_area')->nullable();
            $table->string('gate_or_building')->nullable();
            $table->string('status')->default('Operational');
            $table->text('maintenance_notes')->nullable();
            $table->timestamp('last_status_update')->nullable();
            $table->timestamps();
        });

        Schema::create('cctv_evidence_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')->nullable()->constrained('cameras')->nullOnDelete();
            $table->string('evidence_reference');
            $table->timestamp('recording_start_at');
            $table->timestamp('recording_end_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['related_type', 'related_id']);
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('category');
            $table->text('description');
            $table->timestamp('occurred_at');
            $table->string('location');
            $table->foreignId('reporter_id')->constrained('users');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('severity')->default('Medium');
            $table->string('status')->default('Submitted');
            $table->string('confidentiality')->default('Internal');
            $table->timestamp('deadline')->nullable();
            $table->text('resolution')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['status', 'severity', 'occurred_at']);
        });

        Schema::create('investigation_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('officer_id')->constrained('users');
            $table->text('update');
            $table->string('progress_status')->nullable();
            $table->timestamps();
        });

        Schema::create('lost_found_items', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('item_name');
            $table->string('category');
            $table->text('description');
            $table->string('location_found');
            $table->timestamp('found_at');
            $table->foreignId('received_by')->constrained('users');
            $table->string('storage_location');
            $table->string('photograph_path')->nullable();
            $table->string('status')->default('Found / Available');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'category']);
        });

        Schema::create('lost_found_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_found_item_id')->constrained()->cascadeOnDelete();
            $table->string('claimant_name');
            $table->string('claimant_phone', 30)->nullable();
            $table->text('ownership_details');
            $table->string('verification_status')->default('Pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();
        });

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

        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('duty_roster_id')->constrained()->cascadeOnDelete();
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->string('status')->default('Pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('patrols', function (Blueprint $table) {
            $table->id();
            $table->foreignId('officer_id')->constrained('users');
            $table->string('area');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('status')->default('Assigned');
            $table->text('observations')->nullable();
            $table->timestamps();
        });

        Schema::create('patrol_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_id')->constrained()->cascadeOnDelete();
            $table->string('checkpoint_name');
            $table->timestamp('checked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('keys', function (Blueprint $table) {
            $table->id();
            $table->string('key_identifier')->unique();
            $table->string('description');
            $table->string('room_or_building')->nullable();
            $table->string('restricted_classification')->default('Standard');
            $table->string('status')->default('Available');
            $table->timestamps();
        });

        Schema::create('key_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('key_id')->constrained()->restrictOnDelete();
            $table->string('holder_name');
            $table->foreignId('issued_by')->constrained('users');
            $table->timestamp('issued_at');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->string('approval_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['key_id', 'returned_at']);
        });

        Schema::create('restricted_access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users');
            $table->string('area');
            $table->text('reason');
            $table->timestamp('requested_start');
            $table->timestamp('requested_end');
            $table->string('status')->default('Pending');
            $table->foreignId('approver_id')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('expiry')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('record_type')->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->text('summary')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'notifications', 'restricted_access_requests', 'key_transactions', 'keys',
            'patrol_checkpoints', 'patrols', 'attendance', 'duty_rosters', 'lost_found_claims',
            'lost_found_items', 'investigation_updates', 'incidents', 'cctv_evidence_references',
            'cameras', 'driver_handovers', 'vehicle_movements', 'vehicles', 'visitors', 'personnel',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'phone']);
        });
    }
};
