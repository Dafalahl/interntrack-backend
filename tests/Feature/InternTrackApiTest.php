<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Job;
use App\Models\StudentProfile;
use App\Models\Application;

class InternTrackApiTest extends TestCase
{
    use RefreshDatabase;

    // 1. Sukses Registrasi (201)
    public function test_user_can_register_as_student() {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi', 'email' => 'budi@untidar.ac.id',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'mahasiswa'
        ]);
        $response->assertStatus(201);
    }

    // 2. Gagal Registrasi: Field Kosong (422)
    public function test_registration_fails_if_fields_missing() {
        $response = $this->postJson('/api/v1/auth/register', []);
        $response->assertStatus(422);
    }

    // 3. Sukses Login Dapat Token (200)
    public function test_user_can_login_with_correct_credentials() {
        $user = User::factory()->create(['email' => 'test@untidar.ac.id', 'password' => bcrypt('secret123')]);
        $response = $this->postJson('/api/v1/auth/login', ['email' => 'test@untidar.ac.id', 'password' => 'secret123']);
        $response->assertStatus(200)->assertJsonStructure(['token']);
    }

    // 4. Gagal Login: Password Salah (401)
    public function test_login_fails_with_wrong_password() {
        $user = User::factory()->create(['email' => 'test@untidar.ac.id']);
        $response = $this->postJson('/api/v1/auth/login', ['email' => 'test@untidar.ac.id', 'password' => 'salah']);
        $response->assertStatus(401);
    }

    // 5. Sukses Ambil Katalog Lowongan (200)
    public function test_authenticated_user_can_view_jobs_list() {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->getJson('/api/v1/jobs');
        $response->assertStatus(200);
    }

    // 6. Sukses Mahasiswa Melamar Magang (201)
    public function test_student_can_apply_job_successfully() {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $profile = StudentProfile::create(['user_id' => $user->id, 'nim' => '240001', 'prodi' => 'TI']);
        $job = Job::factory()->create(['status' => 'open', 'quota' => 5]);

        $response = $this->actingAs($user)->postJson("/api/v1/jobs/{$job->id}/applications");
        $response->assertStatus(201);
    }

    // 7. Gagal Melamar Ganda / Bisnis Galat (409 Conflict)
    public function test_student_cannot_apply_twice_to_same_job() {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $profile = StudentProfile::create(['user_id' => $user->id, 'nim' => '240002', 'prodi' => 'TI']);
        $job = Job::factory()->create(['status' => 'open', 'quota' => 5]);

        $this->actingAs($user)->postJson("/api/v1/jobs/{$job->id}/applications");
        $response = $this->actingAs($user)->postJson("/api/v1/jobs/{$job->id}/applications");
        $response->assertStatus(409);
    }

    // 8. Gagal Otorisasi Policy: Mitra Lain Dilarang Ubah Status (403 Forbidden)
    public function test_unauthorized_provider_cannot_update_application_status() {
        $provider1 = User::factory()->create(['role' => 'penyedia']);
        $provider2 = User::factory()->create(['role' => 'penyedia']);

        $job = Job::factory()->create(['provider_id' => $provider1->id]);
        $student = StudentProfile::factory()->create();
        $application = Application::create(['job_id' => $job->id, 'student_id' => $student->id, 'status' => 'pending']);

        $response = $this->actingAs($provider2)->patchJson("/api/v1/applications/{$application->id}/status", ['status' => 'accepted']);
        $response->assertStatus(403);
    }
}