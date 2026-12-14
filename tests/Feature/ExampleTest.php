<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach(['System Administrator','Chief Security Officer','Supervisor','Guard','Gatekeeper','Student','Staff'] as $role) {
            Role::findOrCreate($role);
        }
    }

    public function test_student_can_register_and_open_portal(): void
    {
        $response=$this->post('/register',['name'=>'Test Student','email'=>'student.test@fuw.edu.ng','password'=>'PortalPass!2026','password_confirmation'=>'PortalPass!2026','role'=>'Student','identifier'=>'FUW/2026/001']);
        $response->assertRedirect('/portal');
        $this->assertDatabaseHas('users',['email'=>'student.test@fuw.edu.ng','is_active'=>1]);
    }

    public function test_student_can_submit_portal_complaint(): void
    {
        $student=User::factory()->create(['is_active'=>true,'email'=>'portal.student@fuw.edu.ng']);
        $student->assignRole('Student');
        $response=$this->actingAs($student)->post('/portal/submissions',['type'=>'Complaint','title'=>'Suspicious activity','category'=>'Suspicious activities','description'=>'Test complaint','location'=>'Hostel area','occurred_at'=>now()->format('Y-m-d\TH:i'),'phone'=>'08000000000','identifier'=>'FUW/2026/002']);
        $response->assertRedirect('/portal');
        $this->assertDatabaseHas('public_portal_submissions',['user_id'=>$student->id,'type'=>'Complaint','title'=>'Suspicious activity','status'=>'Submitted']);
    }

    public function test_password_reset_link_can_be_created_and_password_changed(): void
    {
        foreach(['System Administrator','Chief Security Officer','Supervisor','Guard','Gatekeeper','Student','Staff'] as $role) {
            Role::findOrCreate($role);
        }
        $user=User::factory()->create(['email'=>'reset.test@fuw.edu.ng','is_active'=>true]);

        $linkResponse=$this->post('/forgot-password',['email'=>$user->email]);
        $linkResponse->assertSessionHas('reset_url');

        $resetUrl=$linkResponse->getSession()->get('reset_url');
        $token=rawurldecode(parse_url($resetUrl,PHP_URL_PATH));
        $token=basename($token);

        $response=$this->post('/reset-password',[
            'token'=>$token,
            'email'=>$user->email,
            'password'=>'NewSecurePassword!2026',
            'password_confirmation'=>'NewSecurePassword!2026',
        ]);
        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('NewSecurePassword!2026',$user->fresh()->password));
    }

    public function test_root_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_register_a_visitor(): void
    {
        $user=User::factory()->create(['is_active'=>true]);
        $user->assignRole('Gatekeeper');
        $response=$this->actingAs($user)->post('/visitors',[
            'full_name'=>'Test Visitor','visitor_category'=>'Student','matric_or_staff_number'=>'FUW/TEST/001','phone'=>'08000000000','identification_type'=>'NIN','identification_reference'=>'12345678901','purpose'=>'Official meeting','host_name'=>'Test Host','host_department'=>'Registry','entry_gate'=>'Main Gate','verification_status'=>'Verified','notes'=>'Test record',
        ]);
        $response->assertRedirect('/visitors');
        $this->assertDatabaseHas('visitors',['full_name'=>'Test Visitor','registered_by'=>$user->id]);
    }

    public function test_vehicle_entry_is_persisted(): void
    {
        $user=User::factory()->create(['is_active'=>true]);
        $user->assignRole('Gatekeeper');
        $vehicleId=DB::table('vehicles')->insertGetId(['registration_number'=>'FUW-TEST','vehicle_type'=>'Car','ownership_class'=>'University','classification'=>'University','security_status'=>'Normal','created_at'=>now(),'updated_at'=>now()]);
        $response=$this->actingAs($user)->post("/vehicles/{$vehicleId}/entry",['entry_driver_name'=>'Test Driver','purpose'=>'Official visit','entry_gate'=>'Main Gate','verification_status'=>'Verified']);
        $response->assertRedirect('/vehicles');
        $this->assertDatabaseHas('vehicle_movements',['vehicle_id'=>$vehicleId,'entry_driver_name'=>'Test Driver','entry_gatekeeper_id'=>$user->id]);
        $this->assertDatabaseHas('audit_logs',['action'=>'vehicle.entry','record_type'=>'vehicle_movement']);
    }

    public function test_vehicle_entry_and_exit_update_on_campus_count(): void
    {
        $user=User::factory()->create(['is_active'=>true]);
        $user->assignRole('Gatekeeper');
        $vehicleId=DB::table('vehicles')->insertGetId(['registration_number'=>'FUW-LIFECYCLE','vehicle_type'=>'Car','ownership_class'=>'University','classification'=>'University','security_status'=>'Normal','created_at'=>now(),'updated_at'=>now()]);

        $this->actingAs($user)->post("/vehicles/{$vehicleId}/entry",['entry_driver_name'=>'Lifecycle Driver','purpose'=>'Official visit','entry_gate'=>'Main Gate','verification_status'=>'Verified'])->assertRedirect('/vehicles');
        $movement=DB::table('vehicle_movements')->where('vehicle_id',$vehicleId)->whereNull('exit_at')->first();
        $this->assertNotNull($movement);
        $this->assertSame(1, DB::table('vehicle_movements')->whereNull('exit_at')->count());

        $this->actingAs($user)->post('/vehicle-movements/'.$movement->id.'/exit',['exit_gate'=>'Main Gate','current_driver_name'=>'Lifecycle Driver','verification_status'=>'Verified','notes'=>'Test exit'])->assertRedirect();
        $this->assertSame(0, DB::table('vehicle_movements')->whereNull('exit_at')->count());
        $this->assertSame(1, DB::table('vehicle_movements')->whereNotNull('exit_at')->count());
    }

    public function test_lost_found_detail_page_opens(): void
    {
        $user=User::factory()->create(['is_active'=>true]);
        $user->assignRole('Chief Security Officer');
        $itemId=DB::table('lost_found_items')->insertGetId([
            'reference'=>'LF-TEST-002','item_name'=>'Test Bag','category'=>'Bag','description'=>'Test item','location_found'=>'Gate','found_at'=>now(),'received_by'=>$user->id,'storage_location'=>'Security Office','status'=>'Found / Available','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($user)->get('/lost-found/'.$itemId)->assertOk()->assertSee('Change status');
    }

    public function test_lost_found_status_change_is_persisted(): void
    {
        $user=User::factory()->create(['is_active'=>true]);
        $user->assignRole('Chief Security Officer');
        $itemId=DB::table('lost_found_items')->insertGetId([
            'reference'=>'LF-TEST-001','item_name'=>'Test Wallet','category'=>'Wallet','description'=>'Test item','location_found'=>'Main Gate','found_at'=>now(),'received_by'=>$user->id,'storage_location'=>'Security Office','status'=>'Found / Available','created_at'=>now(),'updated_at'=>now(),
        ]);

        $response=$this->actingAs($user)->from('/lost-found/'.$itemId)->post('/lost-found/'.$itemId.'/status',['status'=>'Verified / Collected']);
        $response->assertRedirect('/lost-found/'.$itemId);
        $this->assertDatabaseHas('lost_found_items',['id'=>$itemId,'status'=>'Verified / Collected']);
        $this->assertDatabaseHas('audit_logs',['action'=>'lost_found.status_changed','record_id'=>$itemId]);
        $this->assertSame(0, DB::table('lost_found_items')->where('status','Found / Available')->count());
    }

    public function test_guard_can_view_patrols_but_cannot_create_patrol(): void
    {
        $guard=User::factory()->create(['is_active'=>true]);
        $guard->assignRole('Guard');

        $this->actingAs($guard)->get('/patrols')->assertOk()->assertSee('Patrol Management');
        $this->actingAs($guard)->post('/operations/patrols',['area'=>'Test Patrol','observations'=>'Test'])->assertStatus(403);
    }

    public function test_cso_can_create_duty_roster(): void
    {
        $cso=User::factory()->create(['is_active'=>true]);
        $cso->assignRole('Chief Security Officer');
        $personnelId=DB::table('personnel')->insertGetId(['staff_number'=>'SEC-TEST','name'=>'Test Officer','department'=>'Security Unit','position'=>'Guard','employment_status'=>'Active','created_at'=>now(),'updated_at'=>now()]);

        $response=$this->actingAs($cso)->post('/operations/duty',['personnel_id'=>$personnelId,'duty_date'=>'2026-12-15','duty_end_date'=>'2026-12-17','shift_start'=>'08:00','shift_end'=>'16:00','post'=>'Main Gate']);
        $response->assertRedirect();
        $this->assertDatabaseHas('duty_rosters',['personnel_id'=>$personnelId,'duty_date'=>'2026-12-15','duty_end_date'=>'2026-12-17','shift_start'=>'08:00','shift_end'=>'16:00','post'=>'Main Gate','status'=>'Scheduled']);
        $this->assertDatabaseHas('audit_logs',['action'=>'duty.record.created','record_type'=>'duty']);
    }

    public function test_off_duty_period_blocks_duty_assignment(): void
    {
        $cso=User::factory()->create(['is_active'=>true]);
        $cso->assignRole('Chief Security Officer');
        $personnelId=DB::table('personnel')->insertGetId(['staff_number'=>'OFF-TEST','name'=>'Off Duty Officer','department'=>'Security Unit','position'=>'Guard','employment_status'=>'Active','created_at'=>now(),'updated_at'=>now()]);
        DB::table('off_duty_periods')->insert(['personnel_id'=>$personnelId,'start_date'=>'2026-12-15','end_date'=>'2026-12-17','reason'=>'Leave','approved_by'=>$cso->id,'created_at'=>now(),'updated_at'=>now()]);

        $this->actingAs($cso)->from('/duty')->post('/operations/duty',['personnel_id'=>$personnelId,'duty_date'=>'2026-12-16','duty_end_date'=>'2026-12-16','shift_start'=>'08:00','shift_end'=>'16:00','post'=>'Main Gate'])->assertSessionHasErrors();
        $this->assertDatabaseMissing('duty_rosters',['personnel_id'=>$personnelId,'duty_date'=>'2026-12-16']);
    }

    public function test_guard_can_view_duty_roster_but_cannot_create_duty(): void
    {
        $guard=User::factory()->create(['is_active'=>true]);
        $guard->assignRole('Guard');

        $this->actingAs($guard)->get('/duty')->assertOk()->assertSee('Duty Roster');
        $this->actingAs($guard)->post('/operations/duty',[ 'personnel_id'=>1,'duty_date'=>'2026-12-14','shift_start'=>'08:00','shift_end'=>'16:00','post'=>'Main Gate' ])->assertForbidden();
    }

    public function test_administrator_can_view_read_only_incident_overview(): void
    {
        $admin=User::factory()->create(['is_active'=>true]);
        $admin->assignRole('System Administrator');
        DB::table('incidents')->insert([
            'reference'=>'INC-TEST-001','category'=>'Theft','description'=>'Test summary','occurred_at'=>now(),'location'=>'Main Gate','reporter_id'=>$admin->id,'severity'=>'High','status'=>'Submitted','confidentiality'=>'Internal','created_at'=>now(),'updated_at'=>now(),
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Visible incidents')->assertSee('INC-TEST-001');
        $this->actingAs($admin)->get('/admin/incidents')->assertOk()->assertSee('INC-TEST-001');
        $this->actingAs($admin)->delete('/incidents/1')->assertForbidden();
    }

    public function test_gatekeeper_cannot_access_admin_panel(): void
    {
        $gatekeeper=User::factory()->create(['is_active'=>true]);
        $gatekeeper->assignRole('Gatekeeper');
        $this->actingAs($gatekeeper)->get('/admin')->assertForbidden();
    }

    public function test_system_administrator_is_redirected_to_admin_panel(): void
    {
        $administrator=User::factory()->create(['is_active'=>true]);
        $administrator->assignRole('System Administrator');
        $this->actingAs($administrator)->get('/dashboard')->assertRedirect('/admin');
    }

    public function test_authenticated_user_can_export_a_pdf_report(): void
    {
        $user=User::factory()->create(['is_active'=>true]);
        $user->assignRole('Chief Security Officer');
        $response=$this->actingAs($user)->get('/reports/export/pdf?category=visitors');
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_active_vehicle_movement_prevents_duplicate_entry(): void
    {
        $user=User::factory()->create(['is_active'=>true]);
        $user->assignRole('Gatekeeper');
        $vehicleId=DB::table('vehicles')->insertGetId(['registration_number'=>'FUW-TEST','vehicle_type'=>'Car','ownership_class'=>'University','classification'=>'University','security_status'=>'Normal','created_at'=>now(),'updated_at'=>now()]);
        DB::table('vehicle_movements')->insert(['vehicle_id'=>$vehicleId,'reference'=>'VM-TEST','entry_driver_name'=>'Original Driver','purpose'=>'Test','entry_gate'=>'Main Gate','entry_at'=>now(),'entry_driver_phone'=>null,'entry_gatekeeper_id'=>$user->id,'verification_status'=>'Verified','has_exception'=>false,'created_at'=>now(),'updated_at'=>now()]);
        $response=$this->actingAs($user)->from("/vehicles/{$vehicleId}")->post("/vehicles/{$vehicleId}/entry",['entry_driver_name'=>'Second Driver','purpose'=>'Test','entry_gate'=>'Main Gate','verification_status'=>'Verified']);
        $response->assertRedirect("/vehicles/{$vehicleId}");
        $response->assertSessionHasErrors('vehicle');
    }
}
