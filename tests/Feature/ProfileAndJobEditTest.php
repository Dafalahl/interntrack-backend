<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAndJobEditTest extends TestCase
{
    use RefreshDatabase;

    private function makeJob(User $provider): JobPosting
    {
        return JobPosting::create([
            'provider_id' => $provider->id,
            'title' => 'Backend Intern',
            'description' => 'Membantu tim backend',
            'quota' => 2,
            'status' => 'open',
        ]);
    }

    private function makeStudent(): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        StudentProfile::create([
            'user_id' => $user->id,
            'nim' => '2400010099',
            'prodi' => 'Teknologi Informasi',
        ]);

        return $user;
    }

    // ---------- Edit lowongan ----------

    public function test_provider_can_edit_own_job()
    {
        $owner = User::factory()->create(['role' => 'penyedia']);
        $job = $this->makeJob($owner);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/v1/jobs/{$job->id}", [
                'title' => 'Backend Intern Senior',
                'quota' => 5,
                'location' => 'Magelang',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('job_postings', [
            'id' => $job->id,
            'title' => 'Backend Intern Senior',
            'quota' => 5,
            'location' => 'Magelang',
        ]);
    }

    public function test_other_provider_cannot_edit_job()
    {
        $owner = User::factory()->create(['role' => 'penyedia']);
        $other = User::factory()->create(['role' => 'penyedia']);
        $job = $this->makeJob($owner);

        $this->actingAs($other, 'sanctum')
            ->patchJson("/api/v1/jobs/{$job->id}", ['title' => 'Dibajak'])
            ->assertStatus(403);

        $this->assertDatabaseHas('job_postings', [
            'id' => $job->id,
            'title' => 'Backend Intern',
        ]);
    }

    public function test_student_cannot_edit_job()
    {
        $owner = User::factory()->create(['role' => 'penyedia']);
        $student = $this->makeStudent();
        $job = $this->makeJob($owner);

        $this->actingAs($student, 'sanctum')
            ->patchJson("/api/v1/jobs/{$job->id}", ['title' => 'Dibajak'])
            ->assertStatus(403);
    }

    public function test_edit_job_rejects_invalid_quota()
    {
        $owner = User::factory()->create(['role' => 'penyedia']);
        $job = $this->makeJob($owner);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/v1/jobs/{$job->id}", ['quota' => 0])
            ->assertStatus(422);
    }

    // ---------- Profil ----------

    public function test_student_can_update_own_profile()
    {
        $student = $this->makeStudent();

        $this->actingAs($student, 'sanctum')
            ->patchJson('/api/v1/student/profile', [
                'headline' => 'Calon Backend Developer',
                'skills' => 'Laravel, Flutter',
                'city' => 'Magelang',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.headline', 'Calon Backend Developer');

        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $student->id,
            'headline' => 'Calon Backend Developer',
            'city' => 'Magelang',
        ]);
    }

    public function test_provider_profile_is_created_on_first_access_and_can_be_updated()
    {
        $provider = User::factory()->create(['role' => 'penyedia']);

        $this->actingAs($provider, 'sanctum')
            ->getJson('/api/v1/provider/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.company_name', $provider->name);

        $this->assertDatabaseHas('provider_profiles', ['user_id' => $provider->id]);

        $this->actingAs($provider, 'sanctum')
            ->patchJson('/api/v1/provider/profile', [
                'industry' => 'Teknologi',
                'city' => 'Yogyakarta',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.industry', 'Teknologi');
    }

    public function test_student_cannot_access_provider_profile()
    {
        $student = $this->makeStudent();

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/v1/provider/profile')
            ->assertStatus(403);
    }

    // ---------- Registrasi ----------

    public function test_register_rejects_duplicate_email()
    {
        User::factory()->create(['email' => 'dobel@untidar.ac.id']);

        $this->postJson('/api/v1/register', [
            'name' => 'Orang Lain',
            'email' => 'dobel@untidar.ac.id',
            'password' => 'password123',
            'role' => 'penyedia',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}