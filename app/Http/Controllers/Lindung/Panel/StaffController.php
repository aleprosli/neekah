<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\AddStaff;
use App\Actions\Lindung\RemoveStaff;
use App\Enums\Lindung\StaffRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\StoreStaffRequest;
use App\Models\Lindung\Staff;
use App\Support\VueProps;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Who works in Lindung and as what. Saving an email that already has a role
 * changes that role, so the one form both appoints and re-assigns.
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Staff::class);

        $staff = Staff::with('user')->orderBy('role')->orderBy('id')->get();

        return view('lindung.panel.staff.index', [
            'form' => VueProps::for(['sections' => [[
                'id' => 'staff',
                'icon' => '🛡️',
                'label' => __('lindung.panel.staff.add_title'),
                'title' => __('lindung.panel.staff.add_title'),
                'description' => __('lindung.panel.staff.add_description'),
                'action' => route('lindung.panel.staff.store'),
                'submit' => __('lindung.panel.staff.add_submit'),
                'columns' => true,
                'note' => e(implode(' · ', array_map(fn (StaffRole $role): string => $role->label().': '.$role->description(), StaffRole::cases()))),
                'fields' => [
                    ['name' => 'email', 'label' => ucfirst(__('lindung.form.email')), 'type' => 'email', 'value' => old('email', ''), 'required' => true, 'help' => __('lindung.panel.staff.email_help')],
                    ['name' => 'role', 'label' => ucfirst(__('lindung.panel.staff.role')), 'type' => 'select', 'value' => old('role', StaffRole::Consultant->value), 'required' => true,
                        'options' => array_map(fn (StaffRole $role): array => ['value' => $role->value, 'label' => $role->label()], StaffRole::cases())],
                ],
            ]]]),
            'columns' => [
                ['key' => 'name', 'label' => __('lindung.panel.staff.name')],
                ['key' => 'email', 'label' => ucfirst(__('lindung.form.email'))],
                ['key' => 'role', 'label' => ucfirst(__('lindung.panel.staff.role'))],
                ['key' => 'since', 'label' => __('lindung.panel.staff.since')],
            ],
            'rows' => $staff->map(fn (Staff $member): array => [
                'id' => $member->id,
                'name' => $member->user->name,
                'email' => $member->user->email,
                'role' => $member->role->label(),
                'since' => $member->created_at->translatedFormat('j M Y'),
                'remove_url' => $request->user()->can('delete', $member) ? route('lindung.panel.staff.destroy', $member) : null,
            ])->all(),
        ]);
    }

    public function store(StoreStaffRequest $request, AddStaff $addStaff): RedirectResponse
    {
        $account = $request->account();

        if ($account->isAdmin()) {
            return back()->withErrors(['email' => __('lindung.panel.staff.already_super_admin')])->withInput();
        }

        $addStaff->handle($account, $request->role(), $request->user());

        return back()->with('status', __('lindung.panel.staff.saved', ['name' => $account->name, 'role' => $request->role()->label()]));
    }

    public function destroy(Request $request, Staff $staff, RemoveStaff $removeStaff): RedirectResponse
    {
        Gate::authorize('delete', $staff);

        $name = $staff->user->name;

        $removeStaff->handle($staff, $request->user());

        return back()->with('status', __('lindung.panel.staff.removed', ['name' => $name]));
    }
}
