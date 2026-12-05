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

    public function editLocation(LibrarySettings $settings): View
    {
        return view('admin.library-settings.location', [
            'location' => $settings->location(),
        ]);
    }

    public function updateLocation(Request $request, LibrarySettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'library_name' => ['required', 'string', 'max:200'],
            'library_address' => ['required', 'string', 'max:300'],
            'library_hours' => ['required', 'string', 'max:200'],
            'library_contact' => ['nullable', 'string', 'max:200'],
            'library_map_query' => ['nullable', 'string', 'max:300'],
        ], [
            'library_name.required' => 'Vui lòng nhập tên cơ sở / thư viện.',
            'library_name.max' => 'Tên cơ sở không được vượt quá 200 ký tự.',
            'library_address.required' => 'Vui lòng nhập địa chỉ thư viện.',
            'library_address.max' => 'Địa chỉ không được vượt quá 300 ký tự.',
            'library_hours.required' => 'Vui lòng nhập giờ phục vụ.',
            'library_hours.max' => 'Giờ phục vụ không được vượt quá 200 ký tự.',
            'library_contact.max' => 'Thông tin liên hệ không được vượt quá 200 ký tự.',
            'library_map_query.max' => 'Từ khóa hoặc tọa độ bản đồ không được vượt quá 300 ký tự.',
        ]);

        $contact = trim((string) ($data['library_contact'] ?? ''));
        $mapQuery = trim((string) ($data['library_map_query'] ?? ''));

        $settings->update([
            'library_name' => trim($data['library_name']),
            'library_address' => trim($data['library_address']),
            'library_hours' => trim($data['library_hours']),
            'library_contact' => $contact !== '' ? $contact : null,
            'library_map_query' => $mapQuery !== '' ? $mapQuery : null,
        ]);

        return redirect()->route('admin.library-location.edit')
            ->with('success', 'Đã cập nhật địa chỉ và vị trí bản đồ thư viện.');
    }
}
