<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Services\GoogleMaps\GoogleBusinessProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class GoogleMapsOAuthController extends Controller
{
    public function redirect(Request $request, GoogleBusinessProfileService $google): RedirectResponse
    {
        abort_unless(auth('tenant')->user()?->can('staff.manage'), 403);

        if (! $google->isConfigured()) {
            return redirect()
                ->route('admin.catalog')
                ->with('error', 'Google Maps OAuth credentials are not configured yet (set GOOGLE_MAPS_CLIENT_ID and GOOGLE_MAPS_CLIENT_SECRET in .env).');
        }

        $state = Str::random(40);
        $request->session()->put('google_maps_oauth_state', $state);

        return redirect()->away($google->authorizationUrl($state));
    }

    public function callback(Request $request, GoogleBusinessProfileService $google): RedirectResponse
    {
        abort_unless(auth('tenant')->user()?->can('staff.manage'), 403);

        if ($request->filled('error')) {
            return redirect()
                ->route('admin.catalog')
                ->with('error', 'Google Maps connection was cancelled: '.$request->string('error'));
        }

        $expectedState = (string) $request->session()->pull('google_maps_oauth_state', '');
        $actualState = (string) $request->query('state', '');
        if ($expectedState === '' || ! hash_equals($expectedState, $actualState)) {
            return redirect()
                ->route('admin.catalog')
                ->with('error', 'Invalid Google Maps OAuth state. Please try connecting again.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()
                ->route('admin.catalog')
                ->with('error', 'Missing authorization code from Google.');
        }

        try {
            $tenant = BusinessSetting::singleton();
            $tokens = $google->exchangeCodeForTokens($code);
            $google->storeTokens($tenant, $tokens);

            // Auto-select location if there is exactly one
            try {
                $locations = $google->listLocations($tenant);
                if (count($locations) === 1) {
                    $google->selectLocation($tenant, $locations[0]['location_name'], $locations[0]['title']);
                }
            } catch (Throwable) {
                // Admin can still fetch/pick location from the modal
            }
        } catch (Throwable $e) {
            return redirect()
                ->route('admin.catalog')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.catalog')
            ->with('status', 'Google Maps connected! Select your location and sync products.');
    }
}
