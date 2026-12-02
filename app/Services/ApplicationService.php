<?php

namespace App\Services;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class ApplicationService
{
    /**
     * Mengajukan lamaran magang dengan dukungan kunci idempoten (client_ref).
     *
     * @return array{application: Application, already_recorded: bool}
     */
    public function applyForJobWithOutcome(
        User $studentUser,
        int $jobId,
        ?string $clientRef = null,
        ?string $note = null
    ): array {
        if ($studentUser->role !== 'mahasiswa') {
            throw new Exception('Hanya mahasiswa yang dapat mengajukan lamaran.', 403);
        }

        $profile = $studentUser->studentProfile;
        if (! $profile) {
            throw new Exception('Profil mahasiswa belum dilengkapi.', 422);
        }

        if ($clientRef !== null && $clientRef !== '') {
            $existingByRef = Application::with('job.provider:id,name')
                ->where('student_id', $profile->id)
                ->where('client_ref', $clientRef)
                ->first();

            if ($existingByRef) {
                return [
                    'application' => $existingByRef,
                    'already_recorded' => true,
                ];
            }
        }

        $job = JobPosting::findOrFail($jobId);

        if ($job->status !== 'open') {
            throw new Exception('Lowongan magang ini sudah ditutup.', 400);
        }

        $alreadyApplied = Application::where('job_id', $jobId)
            ->where('student_id', $profile->id)
            ->exists();

        if ($alreadyApplied) {
            throw new Exception('Anda sudah mengajukan lamaran pada lowongan ini.', 409);
        }

        $application = DB::transaction(function () use ($job, $profile, $clientRef, $note) {
            return Application::create([
                'job_id' => $job->id,
                'student_id' => $profile->id,
                'status' => 'pending',
                'client_ref' => $clientRef ?: null,
                'note' => $note ?: null,
                'applied_at' => now(),
            ]);
        });

        return [
            'application' => $application->load('job.provider:id,name'),
            'already_recorded' => false,
        ];
    }

    public function applyForJob(User $studentUser, int $jobId): Application
    {
        return $this->applyForJobWithOutcome($studentUser, $jobId)['application'];
    }

    public function updateApplicationStatus(Application $application, string $newStatus): Application
    {
        return DB::transaction(function () use ($application, $newStatus) {
            $application->update(['status' => $newStatus]);

            if ($newStatus === 'accepted') {
                $job = $application->job;
                if ($job && $job->quota > 0) {
                    $job->decrement('quota');
                }
            }

            return $application;
        });
    }
}
