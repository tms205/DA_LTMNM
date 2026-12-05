<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use stdClass;

class LibrarySettings
{
    public const DEFAULT_NAME = 'Thư viện Trường ĐH Công Thương TP. HCM';

    public const DEFAULT_ADDRESS = '140 Lê Trọng Tấn, P. Tây Thạnh, Q. Tân Phú, TP. HCM';

    public const DEFAULT_HOURS = 'Thứ 2 – Thứ 6: 07:30 – 20:00 · Thứ 7: 07:30 – 17:00';

    public const DEFAULT_CONTACT = 'thuvien@huit.edu.vn';

    public function current(): stdClass
    {
        return DB::table('caidatthuvien')->where('id', 1)->firstOrFail();
    }

    /** @param array<string, mixed> $settings */
    public function update(array $settings): void
    {
        DB::table('caidatthuvien')->where('id', 1)->update($settings);
    }

    /**
     * @return array{
     *     name: string,
     *     address: string,
     *     hours: string,
     *     contact: ?string,
     *     map_query: ?string,
     *     effective_map_query: string,
     *     maps_url: string,
     *     embed_url: string
     * }
     */
    public function location(): array
    {
        $settings = $this->current();

        $name = trim((string) ($settings->library_name ?? '')) ?: self::DEFAULT_NAME;
        $address = trim((string) ($settings->library_address ?? '')) ?: self::DEFAULT_ADDRESS;
        $hours = trim((string) ($settings->library_hours ?? '')) ?: self::DEFAULT_HOURS;
        $contactRaw = trim((string) ($settings->library_contact ?? ''));
        $contact = $contactRaw !== '' ? $contactRaw : null;
        $mapQueryRaw = trim((string) ($settings->library_map_query ?? ''));
        $mapQuery = $mapQueryRaw !== '' ? $mapQueryRaw : null;

        $effectiveMapQuery = $mapQuery ?? $address;
        $encodedQuery = rawurlencode($effectiveMapQuery);

        return [
            'name' => $name,
            'address' => $address,
            'hours' => $hours,
            'contact' => $contact,
            'map_query' => $mapQuery,
            'effective_map_query' => $effectiveMapQuery,
            'maps_url' => "https://www.google.com/maps/search/?api=1&query={$encodedQuery}",
            'embed_url' => "https://maps.google.com/maps?q={$encodedQuery}&t=&z=16&ie=UTF8&iwloc=&output=embed",
        ];
    }
}
