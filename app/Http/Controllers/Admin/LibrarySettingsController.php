<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LibrarySettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LibrarySettingsController extends Controller
{
    public function edit(LibrarySettings $settings): View
    {
        return view('admin.library-settings.edit', ['settings' => $settings->current()]);
    }

    public function update(Request $request, LibrarySettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'maintenance_enabled' => ['required', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:300'],
            'borrow_duration_days' => ['required', 'integer', 'between:1,365'],
        ], [
            'borrow_duration_days.between' => 'Thời hạn mượn phải từ 1 đến 365 ngày.',
        ]);

        $settings->update($data);

        return redirect()->route('admin.library-settings.edit')->with('success', 'Đã lưu cấu hình thư viện.');
    }
}
