<?php

namespace Tests\Unit;

use App\Support\EpisodeHtml;
use Tests\TestCase;

class EpisodeHtmlTest extends TestCase
{
    public function test_plain_text_keeps_line_breaks_when_rendered(): void
    {
        $html = EpisodeHtml::render("Baris satu\nBaris dua");

        $this->assertSame("Baris satu<br>\nBaris dua", $html);
    }

    public function test_scripts_and_event_handlers_are_stripped(): void
    {
        $clean = EpisodeHtml::sanitize('<p onclick="alert(1)">Aman</p><script>alert(1)</script><img src="javascript:alert(1)" alt="x">');

        $this->assertStringContainsString('Aman', $clean);
        $this->assertStringNotContainsString('script', strtolower($clean));
        $this->assertStringNotContainsString('onclick', strtolower($clean));
        $this->assertStringNotContainsString('javascript:', strtolower($clean));
    }

    public function test_https_and_uploaded_images_are_kept(): void
    {
        $clean = EpisodeHtml::sanitize(
            '<p>Isi</p><img src="https://cdn.example.com/foto.jpg" alt="Foto"><img src="/episode-images/abc123.jpg" alt="Unggah">'
        );

        $this->assertStringContainsString('https://cdn.example.com/foto.jpg', $clean);
        $this->assertStringContainsString('/episode-images/abc123.jpg', $clean);
    }

    public function test_local_paths_outside_episode_images_are_removed(): void
    {
        $clean = EpisodeHtml::sanitize('<img src="/covers/rahasia.jpg" alt="x"><img src="/episode-images/../.env" alt="x">');

        $this->assertStringNotContainsString('/covers/', $clean);
        $this->assertStringNotContainsString('.env', $clean);
        $this->assertStringNotContainsString('<img', strtolower($clean));
    }

    public function test_plain_text_helper_strips_tags(): void
    {
        $this->assertSame('Halo dunia', EpisodeHtml::plainText('<p>Halo <strong>dunia</strong></p>'));
    }

    public function test_lists_are_kept_when_sanitized(): void
    {
        $clean = EpisodeHtml::sanitize('<ul><li>Satu</li></ul><ol><li>Dua</li></ol>');

        $this->assertStringContainsString('<ul>', $clean);
        $this->assertStringContainsString('<ol>', $clean);
        $this->assertStringContainsString('Satu', $clean);
    }
}
