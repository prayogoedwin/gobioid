<?php

namespace Database\Seeders;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Role;
use App\Models\Story;
use App\Models\User;
use App\Services\AccountProvisioner;
use App\Support\GobioRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GobioContentSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Biografi', 'Memoar', 'Tokoh Inspiratif', 'Bisnis & Karier',
            'Pendidikan', 'Pengabdian', 'Sejarah Keluarga', 'Spiritual',
        ];

        $categoryIds = [];

        foreach ($categories as $name) {
            $category = Category::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
            $categoryIds[$name] = $category->id;
        }

        $raka = $this->writer('Raka Wijaya', 'raka@gobio.id', 'Menulis kisah para perantau dan pekerja yang membangun hidup dari nol.', 'Jawa Tengah', 'raka@gobio.test');
        $sekar = $this->writer('Sekar Ayuningtyas', 'sekar@gobio.id', 'Memoar keluarga dan perempuan-perempuan yang jarang tercatat sejarah.', 'DI Yogyakarta', 'sekar@gobio.test');

        $rantau = Channel::query()->firstOrCreate(
            ['slug' => 'catatan-perantau'],
            [
                'user_id' => $raka->id,
                'name' => 'Catatan Perantau',
                'bio' => 'Kisah para perantau dan pekerja yang membangun hidup dari nol.',
                'color' => '#8A5A2B',
                'status' => 'published',
            ],
        );

        $kenang = Channel::query()->firstOrCreate(
            ['slug' => 'ruang-kenang'],
            [
                'user_id' => $sekar->id,
                'name' => 'Ruang Kenang',
                'bio' => 'Surat lama, keluarga, dan memori yang disusun ulang menjadi cerita.',
                'color' => '#7A4E7E',
                'status' => 'published',
            ],
        );

        $body = [
            'Pagi itu kabut belum turun dari bukit ketika ia menutup pintu rumah untuk terakhir kalinya sebagai anak yang tinggal. Di tangannya hanya ada tas kain, dua potong baju, dan selembar kertas berisi alamat yang ditulis tangan oleh pamannya.',
            'Ia ingat betul bagaimana ibunya tidak menangis di depan pintu. Perempuan itu hanya merapikan kerah bajunya, menyelipkan uang yang dilipat kecil ke saku, lalu berkata pelan, “Kalau capek, pulang. Rumah ini tidak ke mana-mana.”',
            'Kalimat itu yang kelak ia ulang-ulang di kepala setiap kali bus malam berhenti di terminal yang asing.',
        ];

        $this->story($rantau, $categoryIds['Bisnis & Karier'], 'Dari Pabrik ke Podium', 'Seorang buruh sif malam menabung upah di kaleng biskuit, kuliah di kelas malam, lalu membangun usaha sendiri.', 15000, 2, true, '#8A5A2B', '#2B1A0E', 6, $body);
        $this->story($rantau, $categoryIds['Biografi'], 'Jejak di Tanah Rantau', 'Perjalanan seorang anak desa yang merantau, lalu pulang membawa sesuatu yang tak terduga.', 15000, 1, false, '#6E4B3A', '#21140D', 4, $body);
        $this->story($kenang, $categoryIds['Memoar'], 'Surat-Surat untuk Ibu', 'Tiga puluh tahun surat yang tak pernah dikirim, ditemukan di lemari jati setelah Ibu berpulang.', 10000, 2, false, '#7A4E7E', '#2A1730', 4, $body);
        $this->story($kenang, $categoryIds['Tokoh Inspiratif'], 'Warung yang Menyekolahkan Tujuh Anak', 'Sebuah warung nasi di pinggir terminal dan seorang ibu yang mengubah uang receh menjadi tujuh ijazah.', 0, 3, false, '#C08A2E', '#4A2E08', 3, $body);
    }

    private function writer(string $name, string $email, string $bio, string $province, ?string $previousEmail = null): User
    {
        if ($previousEmail !== null) {
            User::query()->where('email', $previousEmail)->update(['email' => $email]);
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $accounts = app(AccountProvisioner::class);
        $accounts->provision($user);
        $accounts->activateWriter($user);
        $user->roles()->sync([Role::query()->where('name', GobioRoles::UMUM)->firstOrFail()->id]);

        $profile = $user->authorProfile;
        $profile->pen_name = $name;
        $profile->bio = $bio;
        if (! filled($profile->province)) {
            $profile->province = $province;
        }
        $profile->save();

        return $user;
    }

    /**
     * @param  list<string>  $paragraphs
     */
    private function story(Channel $channel, int $categoryId, string $title, string $synopsis, int $price, int $free, bool $featured, string $from, string $to, int $episodes, array $paragraphs): void
    {
        $story = Story::query()->firstOrCreate(
            ['slug' => Str::slug($title)],
            [
                'channel_id' => $channel->id,
                'category_id' => $categoryId,
                'title' => $title,
                'synopsis' => $synopsis,
                'price' => $price,
                'free_episode_count' => $free,
                'status' => 'published',
                'is_featured' => $featured,
                'cover_from' => $from,
                'cover_to' => $to,
                'reads_count' => $featured ? 18400 : 3200,
            ],
        );

        if (Episode::query()->where('story_id', $story->id)->exists()) {
            return;
        }

        $titles = ['Awal Mula', 'Rumah di Ujung Desa', 'Nasihat Bapak', 'Kota yang Asing', 'Pekerjaan Pertama', 'Titik Balik'];

        for ($number = 1; $number <= $episodes; $number++) {
            $text = implode("\n\n", $paragraphs);
            Episode::query()->create([
                'story_id' => $story->id,
                'number' => $number,
                'title' => $titles[$number - 1] ?? 'Episode '.$number,
                'body' => $text,
                'access' => $number <= $free ? 'free' : 'premium',
                'status' => EpisodeStatus::Published,
                'published_at' => now()->subDays($episodes - $number),
                'word_count' => Episode::countWords($text),
            ]);
        }
    }
}
