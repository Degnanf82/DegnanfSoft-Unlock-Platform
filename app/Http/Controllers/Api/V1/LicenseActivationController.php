<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Licensing\LicenseActivationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseActivationController extends Controller
{
    public function activate(Request $request, LicenseActivationService $activations): JsonResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'installation_fingerprint' => ['required', 'string', 'min:32', 'max:128'],
            'installation_name' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json($activations->activate(
            $data['license_key'],
            $data['installation_fingerprint'],
            $data['installation_name'] ?? null,
        ), 201);
    }

    public function heartbeat(Request $request, LicenseActivationService $activations): JsonResponse
    {
        $data = $request->validate([
            'activation_id' => ['required', 'string', 'size:26'],
            'activation_token' => ['required', 'string', 'size:64'],
        ]);

        if (! $activations->heartbeat($data['activation_id'], $data['activation_token'])) {
            return response()->json(['message' => 'Activation is invalid or inactive.'], 403);
        }

        return response()->json(['status' => 'active', 'checked_at' => now()->toIso8601String()]);
    }

    public function deactivate(Request $request, LicenseActivationService $activations): JsonResponse
    {
        $data = $request->validate([
            'activation_id' => ['required', 'string', 'size:26'],
            'activation_token' => ['required', 'string', 'size:64'],
        ]);

        if (! $activations->deactivate($data['activation_id'], $data['activation_token'])) {
            return response()->json(['message' => 'Activation is invalid or inactive.'], 403);
        }

        return response()->json(['status' => 'deactivated']);
    }
}
