<?php

namespace Tests\Unit;

use Tests\TestCase;

class MediaUrlTest extends TestCase
{
    public function test_remote_and_local_media_urls_remain_supported(): void
    {
        $this->assertSame('https://cdn.example.com/hero.jpg', media_url('https://cdn.example.com/hero.jpg'));
        $this->assertSame('//cdn.example.com/hero.jpg', media_url('//cdn.example.com/hero.jpg'));
        $this->assertStringContainsString('assets/images/hero.jpg', (string) media_url('assets/images/hero.jpg'));
        $this->assertStringContainsString('assets/images/fallback.jpg', (string) media_url('  ', 'assets/images/fallback.jpg'));
        $this->assertNull(media_url('data:text/html,test', 'assets/images/fallback.jpg'));
    }

    public function test_active_and_unknown_schemes_are_not_passed_to_media_sinks(): void
    {
        foreach ([
            'data:image/svg+xml,<svg onload=alert(1)>',
            'data:text/html,<script>alert(1)</script>',
            'blob:https://example.com/id',
            'javascript:alert(1)',
            'vbscript:msgbox(1)',
            'unknown:value',
            "java\nscript:alert(1)",
        ] as $value) {
            $this->assertNull(media_url($value), $value);
        }
    }
}
