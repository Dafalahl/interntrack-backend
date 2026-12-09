<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    // ---------- Mahasiswa ----------

    public function showStudent(Request $request): JsonResponse
    {
        return $this->studentResponse($this->ownStudent($request));
    }

    public function updateStudent(Request $request): JsonResponse
    {
        $profile = $this->ownStudent($request);

        $data = $request->validate([
            'full_name' => ['nullable', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'university' => ['nullable', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'availability' => ['nullable', 'string', 'max:255'],
            'portfolio_url' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $profile->update($data);

        return $this->studentResponse($profile->fresh());
    }

    public function viewStudent(int $id): JsonResponse
    {
        $profile = StudentProfile::findOrFail($id);

        return $this->studentResponse($profile);
    }

    public function uploadStudentPhoto(Request $request): JsonResponse
    {
        $profile = $this->ownStudent($request);

        return $this->savePhoto($request, $profile);
    }

    // ---------- Penyedia ----------

    public function showProvider(Request $request): JsonResponse
    {
        return $this->providerResponse($this->ownProvider($request));
    }

    public function updateProvider(Request $request): JsonResponse
    {
        $profile = $this->ownProvider($request);

        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:255'],
            'company_size' => ['nullable', 'string', 'max:100'],
            'founded_year' => ['nullable', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:3000'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'maps_url' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $profile->update($data);

        return $this->providerResponse($profile->fresh());
    }

    public function viewProvider(int $id): JsonResponse
    {
        $profile = ProviderProfile::firstOrCreate(['user_id' => $id]);

        return $this->providerResponse($profile);
    }

    public function uploadProviderPhoto(Request $request): JsonResponse
    {
        $profile = $this->ownProvider($request);

        return $this->savePhoto($request, $profile);
    }

        public function photo(string $filename)
    {
        $path = 'profiles/'.basename($filename);

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }

    // ---------- Helper ----------

    private function ownStudent(Request $request): StudentProfile
    {
        $user = $request->user();

        if ($user->role !== 'mahasiswa') {
            abort(403, 'Hanya untuk mahasiswa');
        }

        return StudentProfile::where('user_id', $user->id)->firstOrFail();
    }

    private function ownProvider(Request $request): ProviderProfile
    {
        $user = $request->user();

        if ($user->role !== 'penyedia') {
            abort(403, 'Hanya untuk penyedia');
        }

        return ProviderProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['company_name' => $user->name]
        );
    }

    private function savePhoto(Request $request, $profile): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'max:2048'],
        ]);

        $path = $request->file('photo')->store('profiles', 'public');
        $url = url('/api/v1/photos/'.basename($path));

        $profile->update(['photo_url' => $url]);

        return response()->json(['data' => ['photo_url' => $url]]);
    }

    private function studentResponse(StudentProfile $profile): JsonResponse
    {
        $user = $profile->user;

        return response()->json([
            'data' => array_merge($profile->only([
                'user_id', 'full_name', 'photo_url', 'headline', 'bio',
                'university', 'major', 'skills', 'availability',
                'portfolio_url', 'phone', 'city',
            ]), [
                'full_name' => $profile->full_name ?: $user->name,
                'email' => $user->email,
            ]),
        ]);
    }

    private function providerResponse(ProviderProfile $profile): JsonResponse
    {
        $user = $profile->user;

        return response()->json([
            'data' => array_merge($profile->only([
                'user_id', 'photo_url', 'tagline', 'industry', 'company_size',
                'founded_year', 'description', 'address', 'city', 'maps_url',
                'website', 'contact_phone',
            ]), [
                'company_name' => $profile->company_name ?: $user->name,
                'email' => $user->email,
            ]),
        ]);
    }
}