<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\RecordAudit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\UpdateLindungSettingsRequest;
use App\Support\Lindung\LindungSettings;
use App\Support\VueProps;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Lindung's own switches, kept out of Admin → Tetapan so a Lindung admin who is
 * not a Neekah admin can run them, and so Lindung stays a module apart.
 */
class SettingController extends Controller
{
    public function edit(LindungSettings $settings): View
    {
        Gate::authorize('manageLindungSettings');

        $values = $settings->all();

        return view('lindung.panel.settings', [
            'props' => VueProps::for(['sections' => [[
                'id' => 'lindung',
                'icon' => '🛡️',
                'label' => __('lindung.panel.settings.title'),
                'title' => __('lindung.panel.settings.title'),
                'description' => __('lindung.panel.settings.description'),
                'action' => route('lindung.panel.settings.update'),
                'submit' => __('lindung.panel.settings.submit'),
                'badge' => ['active' => $settings->isEnabled(), 'label' => $settings->isEnabled() ? __('props.copy.active') : __('props.copy.inactive')],
                'warning' => e(__('lindung.panel.settings.launch_warning')),
                'fields' => [
                    ['name' => 'enabled', 'label' => __('lindung.panel.settings.enabled'), 'type' => 'checkbox', 'value' => $values['enabled'], 'help' => __('lindung.panel.settings.enabled_help')],
                    ['name' => 'notice_version', 'label' => ucfirst(__('lindung.panel.settings.notice_version')), 'value' => $values['notice_version'], 'required' => true, 'help' => __('lindung.panel.settings.notice_version_help')],
                    ['name' => 'agency_name', 'label' => ucfirst(__('lindung.panel.settings.agency_name')), 'value' => $values['agency_name'], 'help' => __('lindung.panel.settings.agency_name_help')],
                    ['name' => 'agency_registration', 'label' => ucfirst(__('lindung.panel.settings.agency_registration')), 'value' => $values['agency_registration']],
                ],
            ]]]),
        ]);
    }

    public function update(UpdateLindungSettingsRequest $request, LindungSettings $settings, RecordAudit $audit): RedirectResponse
    {
        $before = $settings->all();
        $after = $request->settings();

        $settings->save($after);

        $changed = array_keys(array_diff_assoc(array_map('strval', $after), array_map('strval', array_intersect_key($before, $after))));

        if ($changed !== []) {
            $audit->handle(
                $request->user(),
                'settings.updated',
                null,
                array_intersect_key($before, array_flip($changed)),
                array_intersect_key($after, array_flip($changed)),
            );
        }

        return back()->with('status', __('lindung.panel.settings.saved'));
    }
}
