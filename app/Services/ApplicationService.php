<?php

namespace App\Services;

use App\Models\JobPosting;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Exception;

class ApplicationService
{
    public function applyForJob(User $studentUser, int $jobId): Application
    {
        $profile = $studentUser->studentProfile;
        if (!$profile) {
            throw new Exception("Profil mahasiswa belum dilengkapi.", 422);
        }

        $job = JobPosting::findOrFail($jobId);

        if ($job->status !== 'open') {
            throw new Exception("Lowongan magang ini sudah ditutup.", 400);
        }

        // Cek duplikasi (HTTP 409 Conflict)
        $alreadyApplied = Application::where('job_id', $jobId)
            ->where('student_id', $profile->id)
            ->exists();

        if ($alreadyApplied) {
            throw new Exception("Anda sudah mengajukan lamaran pada lowongan ini.", 409);
        }

        return DB::transaction(function () use ($job, $profile) {
            return Application::create([
                'job_id' => $job->id,
                'student_id' => $profile->id,
                'status' => 'pending',
                'applied_at' => now(),
            ]);
        });
    }

    public function updateApplicationStatus(Application $application, string $newStatus): Application
    {
        return DB::transaction(function () use ($application, $newStatus) {
            $application->update(['status' => $newStatus]);

            if ($newStatus === 'accepted') {
                $job = $application->job;
                if ($job->quota > 0) {
                    $job->decrement('quota');
                }
            }

            return $application;
        });
    }
}
