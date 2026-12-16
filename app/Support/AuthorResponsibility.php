<?php

namespace App\Support;

final class AuthorResponsibility
{
    public const VERSION = '2026.12';

    public const FIELD = 'tanggung_jawab';

    public static function statement(): string
    {
        return 'Saya menyatakan bahwa karya nonfiksi yang saya unggah di GOBIO Story adalah tanggung jawab saya sepenuhnya sebagai penulis. GOBIO tidak bertanggung jawab atas kebenaran, keaslian, hak pihak ketiga, atau sengketa yang timbul dari karya tersebut. Apabila ada komplain, sengketa, atau tuntutan terkait karya, hal itu menjadi tanggung jawab saya sebagai penulis, bukan GOBIO.';
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            self::FIELD => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            self::FIELD.'.accepted' => 'Centang pernyataan tanggung jawab penulis terlebih dahulu.',
        ];
    }
}
