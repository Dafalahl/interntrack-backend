<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequest;
use App\Models\Application;
use App\Models\JobPosting;
use Illuminate\Http\Request;

class JobController extends Controller
{
    // Daftar lowongan yang berstatus open
    public function index()
    {
        $jobs = JobPosting::where('status', 'open')->latest()->get();

        return response()->json([
            'data' => $jobs,
        ]);
    }

    // Rincian detail lowongan
    public function show($id)
    {
        $job = JobPosting::findOrFail($id);

        return response()->json([
            'data' => $job,
        ]);
    }

    // Mitra menyimpan lowongan baru
    public function store(StoreJobRequest $request)
    {
        $job = JobPosting::create([
            ...$request->validated(),
            'provider_id' => $request->user()->id,
            'status' => 'open',
        ]);

        return response()->json([
            'message' => 'Lowongan berhasil dibuat',
            'data' => $job,
        ], 201);
    }

    // Mitra menghapus lowongan miliknya
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $job = JobPosting::findOrFail($id);

        if (!in_array($user->role, ['penyedia', 'provider']) || (int) $user->id !== (int) $job->provider_id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus lowongan ini.'], 403);
        }

        Application::where('job_id', $job->id)->delete();
        $job->delete();

        return response()->json(['message' => 'Lowongan berhasil dihapus.'], 200);
    }
}