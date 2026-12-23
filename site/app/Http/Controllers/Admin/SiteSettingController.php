<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteSettingRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('SiteSetting/Edit', ['setting' => SiteSetting::current()]);
    }

    public function update(SiteSettingRequest $request): RedirectResponse
    {
        SiteSetting::current()->fill($request->validated())->save();

        return redirect()->route('site.setting.edit')->with('success', 'Configurações salvas.');
    }
}
