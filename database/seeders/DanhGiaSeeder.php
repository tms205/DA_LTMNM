<?php

namespace Database\Seeders;

use App\Models\DanhGia;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DanhGiaSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::query()
            ->where('role', 'user')
            ->orderBy('id')
            ->take(4)
            ->get();

        $books = Sach::query()
            ->orderByDesc('id')
            ->take(3)
            ->get();

        if ($users->isEmpty() || $books->isEmpty()) {
            return;
        }

        $samples = [
            ['so_sao' => 5, 'noi_dung' => 'Nội dung sách rất giá trị, trình bày mạch lạc và dễ áp dụng vào thực tế học tập.'],
            ['so_sao' => 5, 'noi_dung' => 'Cuốn sách hay ngoài mong đợi, bản in tại thư viện còn rất mới và rõ nét.'],
            ['so_sao' => 4, 'noi_dung' => 'Kiến thức nền tảng tốt, phù hợp cho sinh viên tham khảo khi làm đồ án.'],
            ['so_sao' => 5, 'noi_dung' => 'Đọc rất cuốn, có nhiều ví dụ minh họa sinh động và dễ hiểu.'],
            ['so_sao' => 4, 'noi_dung' => 'Tác phẩm kinh điển đáng đọc lại nhiều lần, rất cảm ơn thư viện đã bổ sung.'],
            ['so_sao' => 5, 'noi_dung' => 'Mạch văn sâu sắc, truyền cảm hứng mạnh mẽ cho người đọc trẻ.'],
        ];

        $index = 0;

        foreach ($books as $book) {
            foreach ($users->take(2) as $user) {
                $sample = $samples[$index % count($samples)];
                DanhGia::query()->updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'sach_id' => $book->id,
                    ],
                    [
                        'so_sao' => $sample['so_sao'],
                        'noi_dung' => $sample['noi_dung'],
                    ],
                );
                $index++;
            }
        }
    }
}
