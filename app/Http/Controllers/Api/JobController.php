<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequest;
use App\Models\Application;
use App\Models\JobPosting;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function index()
    {
        $jobs = JobPosting::with('provider:id,name')
            ->where('status', 'open')
            ->latest()
            ->get();

        return response()->json([
            'data' => $jobs,
        ]);
    }

        public function recommended(Request $request)
    {
        $profile = $request->user()->studentProfile;

        if (! $profile) {
            return response()->json(['data' => []]);
        }

        // Kata kunci dari profil mahasiswa: skills, headline, prodi, jurusan
        $text = mb_strtolower(implode(' ', array_filter([
            $profile->skills,
            $profile->headline,
            $profile->prodi,
            $profile->major,
        ])));

        $stopwords = ['dan', 'yang', 'untuk', 'dengan', 'the', 'and', 'dari', 'atau'];

        $keywords = collect(preg_split('/[^a-z0-9+#]+/i', $text, -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stopwords, true))
            ->unique()
            ->values();

        if ($keywords->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $jobs = JobPosting::with('provider:id,name')
            ->where('status', 'open')
            ->get()
            ->map(function ($job) use ($keywords) {
                $title = mb_strtolower($job->title);
                $body = mb_strtolower($job->description.' '.$job->location);

                $score = 0;
                $matched = [];

                foreach ($keywords as $word) {
                    if (str_contains($title, $word)) {
                        $score += 3; // cocok di judul lebih berbobot
                        $matched[] = $word;
                    } elseif (str_contains($body, $word)) {
                        $score += 1;
                        $matched[] = $word;
                    }
                }

                $job->setAttribute('match_score', $score);
                $job->setAttribute('match_keywords', $matched);

                return $job;
            })
            ->filter(fn ($job) => $job->match_score > 0)
            ->sortByDesc('match_score')
            ->take(5)
            ->values();

        return response()->json(['data' => $jobs]);
    }

    public function show($id)
    {
        $job = JobPosting::with('provider:id,name')->findOrFail($id);

        return response()->json([
            'data' => $job,
        ]);
    }

    public function store(StoreJobRequest $request)
    {
        $validated = $request->validated();
        $clientRef = $validated['client_ref'] ?? null;

        if ($clientRef !== null && $clientRef !== '') {
            $existing = JobPosting::with('provider:id,name')
                ->where('provider_id', $request->user()->id)
                ->where('client_ref', $clientRef)
                ->first();

            if ($existing) {
                return response()->json([
                    'message' => 'Lowongan sudah tercatat.',
                    'data' => $existing,
                ], 200);
            }
        }

        $job = JobPosting::create([
            ...$validated,
            'provider_id' => $request->user()->id,
            'status' => 'open',
        ]);

        return response()->json([
            'message' => 'Lowongan berhasil dibuat',
            'data' => $job->load('provider:id,name'),
        ], 201);
    }

        public function update(Request $request, $id)
    {
        $user = $request->user();
        $job = JobPosting::findOrFail($id);

        if (! in_array($user->role, ['penyedia', 'provider']) || (int) $user->id !== (int) $job->provider_id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah lowongan ini.'], 403);
        }

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'quota' => 'sometimes|required|integer|min:1',
            'status' => 'sometimes|in:open,closed',
            'location' => 'nullable|string|max:255',
            'maps_url' => 'nullable|string|max:500',
        ]);

        $job->update($data);

        return response()->json([
            'message' => 'Lowongan berhasil diperbarui.',
            'data' => $job->load('provider:id,name'),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $job = JobPosting::findOrFail($id);

        if (! in_array($user->role, ['penyedia', 'provider']) || (int) $user->id !== (int) $job->provider_id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus lowongan ini.'], 403);
        }

        Application::where('job_id', $job->id)->delete();
        $job->delete();

        return response()->json(['message' => 'Lowongan berhasil dihapus.'], 200);
    }
}
