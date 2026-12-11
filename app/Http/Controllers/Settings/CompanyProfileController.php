<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\CompanyProfileDeleteRequest;
use App\Http\Requests\Settings\CompanyProfileUpdateRequest;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * @see CompanyProfileController::edit
 * @see app/Http/Controllers/Settings/CompanyProfileController.php:20
 */
class CompanyProfileController extends Controller
{
    /** Show the company profile settings page. */
    public function edit(Request $request): Response
    {
        $profile = CompanyProfile::firstOrCreate();

        return Inertia::render('settings/company-profile', [
            'profile' => $profile,
        ]);
    }

    /** Update the company profile information. */
    public function update(CompanyProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $profile = CompanyProfile::firstOrCreate();
        $profile->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company profile updated.')]);

        return to_route('company-profile.edit');
    }

    /** Delete the company profile (soft reset). */
    public function destroy(CompanyProfileDeleteRequest $request): RedirectResponse
    {
        $profile = CompanyProfile::firstOrCreate();

        // Clear logo and bank info when resetting
        $profile->update([
            'logo_path' => null,
            'bank_account_info' => null,
            'default_terms' => null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company profile reset.')]);

        return to_route('company-profile.edit');
    }
}
