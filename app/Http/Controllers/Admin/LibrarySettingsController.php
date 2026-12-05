<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LibrarySettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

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

    public function reverseGeocode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'lat.between' => 'Vĩ độ không hợp lệ.',
            'lng.between' => 'Kinh độ không hợp lệ.',
        ]);

        $lat = (float) $data['lat'];
        $lng = (float) $data['lng'];
        $coordinates = sprintf('%.6f, %.6f', $lat, $lng);

        // shortcut: Nominatim public reverse endpoint without caching, upgrade if traffic grows
        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withHeaders([
                    'User-Agent' => 'HUIT-Library-App/1.0',
                    'Accept-Language' => 'vi',
                ])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $lat,
                    'lon' => $lng,
                    'zoom' => 18,
                    'addressdetails' => 1,
                ]);
        } catch (Throwable) {
            return response()->json([
                'ok' => false,
                'coordinates' => $coordinates,
                'address' => null,
                'message' => 'Đã lấy tọa độ GPS nhưng không thể tra cứu địa chỉ tự động lúc này. Bạn có thể tự kiểm tra/nhập địa chỉ rồi nhấn "Lưu địa chỉ".',
            ]);
        }

        if (! $response->successful()) {
            return response()->json([
                'ok' => false,
                'coordinates' => $coordinates,
                'address' => null,
                'message' => 'Đã lấy tọa độ GPS nhưng không thể tra cứu địa chỉ tự động lúc này. Bạn có thể tự kiểm tra/nhập địa chỉ rồi nhấn "Lưu địa chỉ".',
            ]);
        }

        $displayName = trim((string) $response->json('display_name', ''));
        if ($displayName === '') {
            return response()->json([
                'ok' => false,
                'coordinates' => $coordinates,
                'address' => null,
                'message' => 'Đã lấy tọa độ GPS nhưng không tìm thấy tên địa chỉ phù hợp. Bạn có thể tự nhập địa chỉ rồi nhấn "Lưu địa chỉ".',
            ]);
        }

        return response()->json([
            'ok' => true,
            'coordinates' => $coordinates,
            'address' => mb_substr($displayName, 0, 300),
            'message' => 'Đã điền địa chỉ và tọa độ theo vị trí hiện tại. Nhấn "Lưu địa chỉ" để áp dụng.',
        ]);
    }
}
