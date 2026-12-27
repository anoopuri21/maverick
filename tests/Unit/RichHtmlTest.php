<?php

namespace Tests\Unit;

use Tests\TestCase;

class RichHtmlTest extends TestCase
{
    public function test_empty_and_blank_html_render_nothing(): void
    {
        $this->assertSame('', rich_html(null));
        $this->assertSame('', rich_html(''));
        $this->assertSame('', rich_html('   '));
        $this->assertSame('', rich_html('<p></p>'));
        $this->assertSame('', rich_html('<p><br></p>'));
        $this->assertFalse(html_filled('<p>&nbsp;</p>'));
    }

    public function test_plain_text_is_escaped_and_keeps_line_breaks(): void
    {
        $this->assertSame('Hello &amp; welcome', rich_html('Hello & welcome'));
        $this->assertSame("Line 1<br>\nLine 2", rich_html("Line 1\nLine 2"));
    }

    public function test_html_markup_is_returned_as_stored(): void
    {
        $html = '<p>Hello <strong>world</strong></p>';

        $this->assertSame($html, rich_html($html));
    }

    public function test_executable_markup_is_removed_from_stored_rich_text(): void
    {
        $html = '<p>Safe copy</p>'
            .'<script>alert("xss")</script>'
            .'<img src="/photo.jpg" onerror="alert(1)">'
            .'<a href="jav&#x09;ascript:alert(1)">Link</a>';

        $rendered = rich_html($html);

        $this->assertStringContainsString('<p>Safe copy</p>', $rendered);
        $this->assertStringNotContainsString('<script', $rendered);
        $this->assertStringNotContainsString('onerror', $rendered);
        $this->assertStringNotContainsString('javascript:', strtolower($rendered));
    }

    public function test_editor_prose_helpers_use_the_same_sanitizer(): void
    {
        $html = '<p>Chapter</p><iframe src="https://example.com"></iframe>';

        $rendered = \App\Support\MlpProse::html($html);

        $this->assertStringContainsString('<p>Chapter</p>', $rendered);
        $this->assertStringNotContainsString('<iframe', $rendered);
    }

    public function test_rich_content_images_get_lazy_and_async_hints(): void
    {
        $html = '<p>Intro</p><img src="/one.jpg"><img src="/two.jpg" loading="eager" />';

        $optimized = lazy_load_rich_content_images($html);

        $this->assertStringContainsString('<img src="/one.jpg" loading="lazy" decoding="async">', $optimized);
        $this->assertStringContainsString('<img src="/two.jpg" loading="eager" decoding="async" />', $optimized);
    }

    public function test_quoted_attribute_boundary_cannot_hide_event_handlers(): void
    {
        $html = '<p>Safe copy</p><img src="/photo.jpg"onerror="alert(1)">'
            .'<a href="/safe"onclick="alert(2)">Link</a>';

        $rendered = rich_html($html);

        $this->assertStringContainsString('<p>Safe copy</p>', $rendered);
        $this->assertStringNotContainsString('onerror', $rendered);
        $this->assertStringNotContainsString('onclick', $rendered);
    }

    public function test_safe_editor_html_and_relative_urls_are_preserved_exactly(): void
    {
        $html = '<p class="lead" data-kind="intro" style="color: red">'
            .'<a href="/programs">Programs</a><img src="/photo.jpg" alt="Photo"></p>';

        $this->assertSame($html, rich_html($html));
    }

    public function test_quoted_greater_than_does_not_corrupt_image_helpers(): void
    {
        $html = '<p>Safe</p><img alt="1 > 0" src="/photo.jpg">';

        $rendered = lazy_load_rich_content_images($html);

        $this->assertStringContainsString('alt="1 &gt; 0"', $rendered);
        $this->assertStringContainsString('loading="lazy"', $rendered);
        $this->assertStringContainsString('decoding="async"', $rendered);
    }

    public function test_event_handler_fragment_in_unquoted_url_is_not_preserved(): void
    {
        $rendered = rich_html('<p>Safe</p><img src=x/onerror=alert(1)>');

        $this->assertStringNotContainsString('onerror', $rendered);
        $this->assertStringContainsString('<p>Safe</p>', $rendered);
    }

    public function test_media_helpers_sanitize_before_adding_image_hints(): void
    {
        $html = '<p>Safe copy</p><img src="/photo.jpg"onerror="alert(1)">';

        $rendered = lazy_load_rich_content_images($html);

        $this->assertStringNotContainsString('onerror', $rendered);
        $this->assertStringContainsString('loading="lazy"', $rendered);
        $this->assertStringContainsString('decoding="async"', $rendered);
    }

    public function test_form_association_ping_and_unknown_url_schemes_are_removed(): void
    {
        $rendered = rich_html(
            '<p>Safe</p><button form="contact" formaction="https://evil.example" formmethod="post">Send</button>'
            .'<a href="/safe" ping="https://evil.example">Safe link</a>'
            .'<a href="unknown:value">Unknown scheme</a>'
        );

        $this->assertStringContainsString('<p>Safe</p>', $rendered);
        $this->assertStringNotContainsString('form=', $rendered);
        $this->assertStringNotContainsString('formaction', $rendered);
        $this->assertStringNotContainsString('formmethod', $rendered);
        $this->assertStringNotContainsString('ping=', $rendered);
        $this->assertStringNotContainsString('unknown:value', $rendered);
    }

    public function test_malformed_attribute_quotes_do_not_leave_truncated_css(): void
    {
        $rendered = rich_html('<p style="background-image:image-set("javascript:alert(1)")">Safe</p>');

        $this->assertSame('<p>Safe</p>', $rendered);
        $this->assertStringNotContainsString('style=', $rendered);
        $this->assertStringNotContainsString('javascript:', strtolower($rendered));
    }

    public function test_media_attributes_do_not_inherit_link_url_schemes(): void
    {
        $rendered = rich_html('<p>Safe</p><img src="ftp:example.com/photo.jpg"><img src="mailto:user@example.com">');

        $this->assertStringContainsString('<p>Safe</p>', $rendered);
        $this->assertStringNotContainsString('ftp:', $rendered);
        $this->assertStringNotContainsString('mailto:', $rendered);

        $link = rich_html('<p>Safe</p><a href="mailto:user@example.com">Email</a>');
        $this->assertStringContainsString('href="mailto:user@example.com"', $link);
    }

    public function test_html_filled_treats_nbsp_as_empty_but_preserves_invalid_utf8_content(): void
    {
        $this->assertFalse(html_filled("\xC2\xA0"));
        $this->assertFalse(html_filled("<p>\xC2\xA0</p>"));
        $this->assertTrue(html_filled("\xFF"));
    }

    public function test_invalid_utf8_is_scrubbed_without_erasing_safe_markup(): void
    {
        $rendered = rich_html("<p>Safe</p>\xFF");

        $this->assertStringContainsString('<p>Safe</p>', $rendered);
        $this->assertStringNotContainsString("\xFF", $rendered);
        $this->assertSame(1, preg_match('//u', $rendered));
    }
}
