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
}