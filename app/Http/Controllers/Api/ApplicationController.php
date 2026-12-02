<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    protected ApplicationService $applicationService;

    public function __construct(ApplicationService $applicationService)
    {
        $this->applicationService = $applicationService;
    }

    public function store(Request $request, $jobId)
    {
        $validated = $request->validate([
            'client_ref' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $result = $this->applicationService->applyForJobWithOutcome(
                $request->user(),
                (int) $jobId,
                $validated['client_ref'] ?? null,
                $validated['note'] ?? null,
            );

            if ($result['already_recorded']) {
                return response()->json([
                    'message' => 'Lamaran sudah tercatat.',
                    'data' => $result['application'],
                ], 200);
            }

            return response()->json([
                'message' => 'Lamaran magang berhasil diajukan.',
                'data' => $result['application'],
            ], 201);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Lowongan tidak ditemukan.'], 404);
        } catch (Exception $e) {
            $statusCode = in_array($e->getCode(), [400, 403, 404, 409, 422]) ? $e->getCode() : 500;

            return response()->json(['message' => $e->getMessage()], $statusCode);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:accepted,rejected']);
        $application = Application::with(['job', 'student.user'])->findOrFail($id);

        if ($request->user()->cannot('updateStatus', $application)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $updated = $this->applicationService->updateApplicationStatus($application, $request->status);
        $updated->load(['job', 'student.user']);

        return response()->json([
            'message' => 'Status lamaran berhasil diperbarui.',
            'data' => $this->formatForFrontend($updated),
        ], 200);
    }

    public function myApplications(Request $request)
    {
        $studentProfile = $request->user()->studentProfile;
        if (! $studentProfile) {
            return response()->json(['message' => 'Profil mahasiswa tidak ditemukan.'], 404);
        }

        $applications = Application::with('job.provider:id,name')
            ->where('student_id', $studentProfile->id)
            ->latest()
            ->get();

        return response()->json(['data' => $applications], 200);
    }

    public function providerApplications(Request $request)
    {
        $user = $request->user();

        if (! in_array($user->role, ['penyedia', 'provider'])) {
            return response()->json(['message' => 'Akses khusus akun mitra/penyedia.'], 403);
        }

        $applications = Application::with(['job', 'student.user'])
            ->whereHas('job', function ($query) use ($user) {
                $query->where('provider_id', $user->id);
            })
            ->latest()
            ->get()
            ->map(fn ($app) => $this->formatForFrontend($app));

        return response()->json(['data' => $applications], 200);
    }

    private function formatForFrontend(Application $app): array
    {
        $data = $app->toArray();
        $user = $app->student?->user;

        if ($user) {
            $data['student'] = [
                'id' => $app->student->id,
                'name' => $user->name,
                'email' => $user->email,
            ];
        }

        return $data;
    }
}
