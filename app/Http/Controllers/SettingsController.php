<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Centre;
use App\Models\CentreTariff;
use App\Models\RoomBed;
use App\Models\ServiceTariff;
use App\Models\SystemLookup;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeLegacySettings($user);

        $tab = $request->input('tab', 'lookups');
        $groups = SystemLookup::groups();
        $activeGroup = array_key_exists($request->input('group', 'region'), $groups)
            ? $request->input('group', 'region')
            : 'region';
        $lookupSearch = trim((string) $request->input('lookup_q', ''));

        $lookups = SystemLookup::query()
            ->where('group_key', $activeGroup)
            ->when($lookupSearch !== '', function ($q) use ($lookupSearch) {
                $q->where(function ($sq) use ($lookupSearch) {
                    $sq->where('code', 'like', "%{$lookupSearch}%")
                        ->orWhere('label_en', 'like', "%{$lookupSearch}%")
                        ->orWhere('label_sw', 'like', "%{$lookupSearch}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('label_en')
            ->paginate(25)
            ->withQueryString();

        $centres = Centre::with('beds')->orderBy('id')->get();
        $tariffs = ServiceTariff::with('centreOverrides')->orderBy('category')->orderBy('code')->get();
        $policies = AppSetting::orderBy('id')->get();
        $policyUpdaters = User::whereIn('id', $policies->pluck('updated_by')->filter()->unique())
            ->pluck('name', 'id');

        return view('settings.index', compact(
            'tab',
            'groups',
            'activeGroup',
            'lookupSearch',
            'lookups',
            'centres',
            'tariffs',
            'policies',
            'policyUpdaters',
        ));
    }

    public function storeLookup(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeLegacySettings($user);

        $data = $request->validate([
            'group_key' => ['required', 'in:'.implode(',', array_keys(SystemLookup::groups()))],
            'code' => ['nullable', 'string', 'max:60'],
            'label_en' => ['required', 'string', 'max:150'],
            'label_sw' => ['nullable', 'string', 'max:150'],
            'months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'timing' => ['nullable', 'in:same_day,follow_up'],
            'gender_scope' => ['nullable', 'in:all,male,female'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $code = ($data['code'] ?? null) ?: Str::slug($data['label_en'], '_');

        $meta = null;
        if ($data['group_key'] === 'stay_program') {
            $meta = ['months' => (int) ($data['months'] ?? 3)];
        } elseif ($data['group_key'] === 'screening_test') {
            $meta = [
                'timing' => $data['timing'] ?? 'same_day',
                'gender' => $data['gender_scope'] ?? 'all',
            ];
        }

        $lookup = SystemLookup::updateOrCreate(
            ['group_key' => $data['group_key'], 'code' => $code],
            [
                'label_en' => $data['label_en'],
                'label_sw' => ($data['label_sw'] ?? null) ?: $data['label_en'],
                'meta' => $meta,
                'sort_order' => (int) ($data['sort_order'] ?? 10),
                'is_active' => true,
            ]
        );

        AuditLogger::record('settings.lookup_saved', $lookup, null, null, [
            'group_key' => $lookup->group_key,
            'code' => $lookup->code,
            'label' => $lookup->label_en,
        ]);

        return redirect()
            ->route('settings.index', ['tab' => 'lookups', 'group' => $data['group_key']])
            ->with('success', "Saved {$lookup->label_en}.");
    }

    public function toggleLookup(Request $request, SystemLookup $lookup): RedirectResponse
    {
        $this->authorizeLegacySettings($request->user());

        $lookup->update(['is_active' => ! $lookup->is_active]);

        AuditLogger::record('settings.lookup_toggled', $lookup, null, null, [
            'group_key' => $lookup->group_key,
            'is_active' => $lookup->is_active,
        ]);

        return redirect()
            ->route('settings.index', ['tab' => 'lookups', 'group' => $lookup->group_key])
            ->with('success', 'Status updated.');
    }

    public function storeCentre(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('settings.centres'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:centres,code'],
            'name' => ['required', 'string', 'max:191'],
            'region' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'tier' => ['nullable', 'in:vip,standard_men,standard_women,mixed'],
            'tier_type' => ['nullable', 'in:standard,vip'],
            'gender_restriction' => ['nullable', 'in:male,female,coed'],
            'bed_capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $tier = $data['tier'] ?? match (true) {
            ($data['tier_type'] ?? null) === 'vip' => 'vip',
            ($data['gender_restriction'] ?? null) === 'female' => 'standard_women',
            ($data['gender_restriction'] ?? null) === 'coed' => 'mixed',
            default => 'standard_men',
        };

        $address = trim((string) ($data['address'] ?? ''));

        $centre = Centre::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'region' => trim($data['region']),
            'address' => $address !== '' ? $address : trim($data['region']),
            'phone' => ! empty($data['phone']) ? trim((string) $data['phone']) : null,
            'tier' => $tier,
            'bed_capacity' => $data['bed_capacity'],
            'is_active' => true,
        ]);

        AuditLogger::record('settings.centre_created', $centre, $centre->id);

        if ($request->input('_redirect_to') === 'settings_center') {
            return redirect()
                ->route('settings.center.show', 'centres')
                ->with('success', "Centre {$centre->name} created.");
        }

        return redirect()
            ->route('settings.index', ['tab' => 'centres'])
            ->with('success', "Centre {$centre->name} created.");
    }

    public function storeBed(Request $request, Centre $centre): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('settings.centres'), 403);

        $data = $request->validate([
            'room_name' => ['required', 'string', 'max:60'],
            'bed_label' => ['required', 'string', 'max:40'],
        ]);

        $bed = RoomBed::create([
            'centre_id' => $centre->id,
            'room_name' => $data['room_name'],
            'bed_label' => $data['bed_label'],
            'status' => 'available',
            'is_active' => true,
        ]);

        AuditLogger::record('settings.bed_created', $bed, $centre->id);

        if ($request->input('_redirect_to') === 'settings_center') {
            return redirect()
                ->route('settings.center.show', 'centres')
                ->with('success', "Bed {$bed->bed_label} added to {$centre->name}.");
        }

        return redirect()
            ->route('settings.index', ['tab' => 'centres'])
            ->with('success', "Bed {$bed->bed_label} added to {$centre->name}.");
    }

    public function toggleBedStatus(Request $request, RoomBed $bed): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('settings.centres'), 403);

        if ($bed->status === 'occupied') {
            return redirect()
                ->route('settings.index', ['tab' => 'centres'])
                ->withErrors(['bed' => 'Cannot change status of an occupied bed. Discharge or transfer the resident first.']);
        }

        $oldStatus = $bed->status;
        $newStatus = $oldStatus === 'maintenance' ? 'available' : 'maintenance';
        $bed->update(['status' => $newStatus]);

        AuditLogger::record('settings.bed_status_toggled', $bed, $bed->centre_id, ['status' => $oldStatus], ['status' => $newStatus]);

        return redirect()
            ->route('settings.index', ['tab' => 'centres'])
            ->with('success', "Bed {$bed->displayLabel()} marked as {$newStatus}.");
    }

    public function updatePolicies(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeLegacySettings($user);

        $data = $request->validate([
            'policies' => ['nullable', 'array'],
            'tariff_prices' => ['nullable', 'array'],
            'tariff_prices.*' => ['numeric', 'min:0'],
            'centre_tariffs' => ['nullable', 'array'],
        ]);

        foreach (AppSetting::all() as $setting) {
            if ($setting->value_type === 'bool') {
                $val = isset($data['policies'][$setting->key]) ? '1' : '0';
                $setting->update(['value' => $val, 'updated_by' => $user->id]);
            } elseif (isset($data['policies'][$setting->key])) {
                $setting->update(['value' => (string) $data['policies'][$setting->key], 'updated_by' => $user->id]);
            }
        }

        foreach ($data['tariff_prices'] ?? [] as $tariffId => $price) {
            ServiceTariff::where('id', (int) $tariffId)->update(['default_price' => (float) $price]);
        }

        foreach ($data['centre_tariffs'] ?? [] as $tariffId => $centrePrices) {
            if (! is_array($centrePrices)) {
                continue;
            }
            foreach ($centrePrices as $centreId => $overridePrice) {
                if ($overridePrice === null || $overridePrice === '') {
                    CentreTariff::where('service_tariff_id', (int) $tariffId)
                        ->where('centre_id', (int) $centreId)
                        ->delete();
                } else {
                    CentreTariff::updateOrCreate(
                        ['service_tariff_id' => (int) $tariffId, 'centre_id' => (int) $centreId],
                        ['price' => (float) $overridePrice]
                    );
                }
            }
        }

        AuditLogger::record('settings.policies_updated', AppSetting::class, null, null, ['updated_by' => $user->id]);

        return redirect()
            ->route('settings.index', ['tab' => 'policies'])
            ->with('success', 'Settings & Tariffs updated.');
    }

    public function generatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings.security') || $user->hasPermission('settings.users'), 403);

        $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%^&*';
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }

        // Flash once in session for retrieval in the view
        $request->session()->flash('generated_password', $password);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Password generated successfully.')
            ->with('password_generated', true);
    }

    private function authorizeLegacySettings(User $user): void
    {
        abort_unless(
            $user->hasPermission('settings.general')
            || $user->hasPermission('settings.centres')
            || $user->hasPermission('settings.finance'),
            403
        );
    }
}
