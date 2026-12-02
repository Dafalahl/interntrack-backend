<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ApplicationService;
use App\Models\Application;
use Illuminate\Http\Request;
use Exception;

class ApplicationController extends Controller
{
    protected ApplicationService $applicationService;

    public function __construct(ApplicationService $applicationService)
    {
        $this->applicationService = $applicationService;
    }

    public function store(Request $request, $jobId)
    {
        try {
            $application = $this->applicationService->applyForJob($request->user(), (int) $jobId);
            return response()->json([
                'message' => 'Lamaran magang berhasil diajukan.',
                'data' => $application
            ], 201);
        } catch (Exception $e) {
            $statusCode = in_array($e->getCode(), [400, 409, 422]) ? $e->getCode() : 500;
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
        if (!$studentProfile) {
            return response()->json(['message' => 'Profil mahasiswa tidak ditemukan.'], 404);
        }

        $applications = Application::with('job')
            ->where('student_id', $studentProfile->id)
            ->latest()
            ->get();

        return response()->json(['data' => $applications], 200);
    }

    public function providerApplications(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->role, ['penyedia', 'provider'])) {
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