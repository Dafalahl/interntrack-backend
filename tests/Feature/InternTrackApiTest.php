<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternTrackApiTest extends TestCase
{
    use RefreshDatabase;

    // 1. Sukses Registrasi Mahasiswa (201)
    public function test_user_can_register_as_student()
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Budi',
            'email' => 'budi@untidar.ac.id',
            'password' => 'password123',
            'role' => 'mahasiswa',
            'nim' => '2400010001',
            'prodi' => 'Teknologi Informasi',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ]);
    }

    // 2. Gagal Registrasi: Field Kosong (422)
    public function test_registration_fails_if_fields_missing()
    {
        $response = $this->postJson('/api/v1/register', []);

        $response->assertStatus(422);
    }

    // 3. Sukses Login Dapat Token (200)
    public function test_user_can_login_with_correct_credentials()
    {
        User::factory()->create([
            'email' => 'test@untidar.ac.id',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@untidar.ac.id',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ]);
    }

    // 4. Gagal Login: Password Salah (401)
    public function test_login_fails_with_wrong_password()
    {
        User::factory()->create([
            'email' => 'test@untidar.ac.id',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@untidar.ac.id',
            'password' => 'salah',
        ]);

        $response->assertStatus(401);
    }

    // 5. Lihat Daftar Lowongan (200)
    public function test_can_view_jobs_list()
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $provider = User::factory()->create([
            'role' => 'penyedia',
        ]);

        JobPosting::create([
            'provider_id' => $provider->id,
            'title' => 'Backend Laravel Intern',
            'description' => 'Membangun REST API InternTrack',
            'quota' => 3,
            'status' => 'open',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/jobs');

        $response->assertStatus(200);
    }

    // 6. Mahasiswa Melamar Lowongan (201)
    public function test_student_can_apply_job()
    {
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        StudentProfile::create([
            'user_id' => $studentUser->id,
            'nim' => '2400010099',
            'prodi' => 'Teknologi Informasi',
        ]);

        $provider = User::factory()->create([
            'role' => 'penyedia',
        ]);

        $job = JobPosting::create([
            'provider_id' => $provider->id,
            'title' => 'Fullstack Intern',
            'description' => 'Pengembangan aplikasi magang',
            'quota' => 2,
            'status' => 'open',
        ]);

        $response = $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/jobs/{$job->id}/applications");

        $response->assertStatus(201);
    }

    // 7. Mahasiswa Tidak Bisa Melamar Dua Kali ke Lowongan Sama (409)
    public function test_student_cannot_apply_twice()
    {
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $profile = StudentProfile::create([
            'user_id' => $studentUser->id,
            'nim' => '2400010100',
            'prodi' => 'Teknologi Informasi',
        ]);

        $provider = User::factory()->create([
            'role' => 'penyedia',
        ]);

        $job = JobPosting::create([
            'provider_id' => $provider->id,
            'title' => 'QA Intern',
            'description' => 'Pengujian fitur API',
            'quota' => 2,
            'status' => 'open',
        ]);

        Application::create([
            'job_id' => $job->id,
            'student_id' => $profile->id,
            'status' => 'pending',
            'applied_at' => now(),
        ]);

        $response = $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/jobs/{$job->id}/applications");

        $response->assertStatus(409);
    }

    // 8. Mitra Lain Dilarang Mengubah Status Lamaran Milik Mitra Lain (403)
    public function test_unauthorized_provider_forbidden()
    {
        $ownerProvider = User::factory()->create([
            'role' => 'penyedia',
        ]);

        $otherProvider = User::factory()->create([
            'role' => 'penyedia',
        ]);

        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $profile = StudentProfile::create([
            'user_id' => $studentUser->id,
            'nim' => '2400010101',
            'prodi' => 'Teknologi Informasi',
        ]);

        $job = JobPosting::create([
            'provider_id' => $ownerProvider->id,
            'title' => 'Data Intern',
            'description' => 'Analisis data magang',
            'quota' => 2,
            'status' => 'open',
        ]);

        $application = Application::create([
            'job_id' => $job->id,
            'student_id' => $profile->id,
            'status' => 'pending',
            'applied_at' => now(),
        ]);

        $response = $this->actingAs($otherProvider, 'sanctum')
            ->patchJson("/api/v1/applications/{$application->id}/status", [
                'status' => 'accepted',
            ]);

        $response->assertStatus(403);
    }

    // 9. Idempotensi Apply Magang dengan client_ref Sama (201 lalu 200, tetap 1 baris)
    public function test_apply_job_is_idempotent_with_same_client_ref()
    {
        $studentUser = User::factory()->create(['role' => 'mahasiswa']);
        StudentProfile::create([
            'user_id' => $studentUser->id,
            'nim' => '2400010102',
            'prodi' => 'Teknologi Informasi',
        ]);
        $provider = User::factory()->create(['role' => 'penyedia']);
        $job = JobPosting::create([
            'provider_id' => $provider->id,
            'title' => 'Cloud Intern',
            'description' => 'Pengelolaan server Linux',
            'quota' => 2,
            'status' => 'open',
        ]);

        $ref = '11111111-1111-4111-8111-111111111111';

        $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/jobs/{$job->id}/applications", ['client_ref' => $ref])
            ->assertStatus(201);

        $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/v1/jobs/{$job->id}/applications", ['client_ref' => $ref])
            ->assertStatus(200)
            ->assertJsonPath('message', 'Lamaran sudah tercatat.');

        $this->assertDatabaseCount('applications', 1);
    }

    // 10. Idempotensi Buat Lowongan dengan client_ref Sama (201 lalu 200, tetap 1 baris)
    public function test_create_job_is_idempotent_with_same_client_ref()
    {
        $provider = User::factory()->create(['role' => 'penyedia']);
        $ref = '22222222-2222-4222-8222-222222222222';
        $payload = [
            'title' => 'UI/UX Intern',
            'description' => 'Merancang prototipe Figma',
            'quota' => 1,
            'client_ref' => $ref,
        ];

        $this->actingAs($provider, 'sanctum')->postJson('/api/v1/jobs', $payload)->assertStatus(201);
        $this->actingAs($provider, 'sanctum')->postJson('/api/v1/jobs', $payload)->assertStatus(200);

        $this->assertDatabaseCount('job_postings', 1);
    }

    // 11. Penyedia Dilarang Melamar Magang (403)
    public function test_provider_cannot_apply_for_job()
    {
        $provider = User::factory()->create(['role' => 'penyedia']);
        $job = JobPosting::create([
            'provider_id' => $provider->id,
            'title' => 'DevOps Intern',
            'description' => 'CI/CD Pipeline',
            'quota' => 1,
            'status' => 'open',
        ]);

        $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/jobs/{$job->id}/applications")
            ->assertStatus(403);
    }

    // 12. Request Tanpa Token Mengembalikan Pesan 401 Berbahasa Indonesia
    public function test_unauthenticated_request_returns_indonesian_401()
    {
        $this->getJson('/api/v1/jobs')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Sesi tidak valid, silakan login kembali.');
    }

    // 13. Mitra Pemilik Lowongan Dapat Melihat Pelamar dan ACC Lamaran (200)
    public function test_provider_can_list_and_accept_application()
    {
        $provider = User::factory()->create(['role' => 'penyedia']);
        $studentUser = User::factory()->create(['role' => 'mahasiswa']);
        $profile = StudentProfile::create([
            'user_id' => $studentUser->id,
            'nim' => '2400010103',
            'prodi' => 'Teknologi Informasi',
        ]);
        $job = JobPosting::create([
            'provider_id' => $provider->id,
            'title' => 'Backend Intern',
            'description' => 'Laravel',
            'quota' => 2,
            'status' => 'open',
        ]);
        $app = Application::create([
            'job_id' => $job->id,
            'student_id' => $profile->id,
            'status' => 'pending',
            'applied_at' => now(),
        ]);

        $this->actingAs($provider, 'sanctum')
            ->getJson('/api/v1/provider/applications')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->actingAs($provider, 'sanctum')
            ->patchJson("/api/v1/applications/{$app->id}/status", ['status' => 'accepted'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'accepted');
    }

    // 14. Mitra Pemilik Dapat Menghapus Lowongan, Mitra Lain Ditolak 403
    public function test_provider_can_delete_own_job_and_other_provider_is_forbidden()
    {
        $owner = User::factory()->create(['role' => 'penyedia']);
        $other = User::factory()->create(['role' => 'penyedia']);
        $job = JobPosting::create([
            'provider_id' => $owner->id,
            'title' => 'Temp Intern',
            'description' => 'Akan dihapus',
            'quota' => 1,
            'status' => 'open',
        ]);

        $this->actingAs($other, 'sanctum')->deleteJson("/api/v1/jobs/{$job->id}")->assertStatus(403);
        $this->actingAs($owner, 'sanctum')->deleteJson("/api/v1/jobs/{$job->id}")->assertStatus(200);
        $this->assertDatabaseMissing('job_postings', ['id' => $job->id]);
    }
}