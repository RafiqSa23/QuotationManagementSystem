<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\CompanyProfileDeleteRequest;
use App\Http\Requests\Settings\CompanyProfileUpdateRequest;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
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
            'profile' => [
                ...$profile->toArray(),
                'logo_url' => $this->logoUrl($profile),
            ],
        ]);
    }

    /** Update the company profile information. */
    public function update(CompanyProfileUpdateRequest $request): RedirectResponse
    {
        $data = Arr::except($request->validated(), ['logo']);

        $profile = CompanyProfile::firstOrCreate();

        if ($request->hasFile('logo')) {
            $this->deleteLogoFile($profile);
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $profile->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company profile updated.')]);

        return to_route('company-profile.edit');
    }

    /** Remove the company logo and its file. */
    public function destroyLogo(): RedirectResponse
    {
        $profile = CompanyProfile::firstOrCreate();

        $this->deleteLogoFile($profile);
        $profile->update(['logo_path' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company logo removed.')]);

        return to_route('company-profile.edit');
    }

    /** Reset optional company profile data. */
    public function destroy(CompanyProfileDeleteRequest $request): RedirectResponse
    {
        $profile = CompanyProfile::firstOrCreate();

        $this->deleteLogoFile($profile);

        $profile->update([
            'logo_path' => null,
            'bank_account_info' => null,
            'default_terms' => null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company profile reset.')]);

        return to_route('company-profile.edit');
    }

    private function logoUrl(CompanyProfile $profile): ?string
    {
        return $profile->logo_path
            ? Storage::disk('public')->url($profile->logo_path)
            : null;
    }

    private function deleteLogoFile(CompanyProfile $profile): void
    {
        if ($profile->logo_path) {
            Storage::disk('public')->delete($profile->logo_path);
        }
    }
}
