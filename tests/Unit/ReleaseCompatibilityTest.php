<?php

declare(strict_types=1);

namespace R0bdiabl0\Thumbor\Tests\Unit;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use R0bdiabl0\Thumbor\Thumbor;

class ReleaseCompatibilityTest extends TestCase
{
    private const SERVER = 'https://thumbor.example.com';

    public function test_legacy_signed_url_matches_independent_hmac_fixture(): void
    {
        $thumbor = new Thumbor(self::SERVER . '///', 'MY_SECURE_KEY', 'webp');
        $url = $thumbor->url('https://images.example.com/a b.jpg')->fitIn(320, 200)->smartCrop(true)->quality(80);

        $this->assertSame(
            self::SERVER . '/mcCQgk9d6RuSOXm3LE9k5RKDgLU=/fit-in/320x200/smart/filters:quality(80):format(webp)/https://images.example.com/a b.jpg',
            (string) $url
        );
    }

    public function test_legacy_unsafe_url_and_watermark_remain_unchanged(): void
    {
        $url = (new Thumbor(self::SERVER))->url('albums/a b%20c.jpg')
            ->resize('orig', 0)
            ->watermark(imageUrl: 'mark.png', x: 10, y: -5, alpha: 30);

        $this->assertSame(
            self::SERVER . '/unsafe/origx0/filters:watermark(mark.png,10,-5,30)/albums/a b%20c.jpg',
            (string) $url
        );
    }

    #[DataProvider('defaultFormats')]
    public function test_normalizes_default_format(string $format, string $filter): void
    {
        $url = Thumbor::construct(self::SERVER, defaultFormat: $format)->url('photo.jpg');

        $this->assertSame(self::SERVER . '/unsafe/' . $filter . 'photo.jpg', (string) $url);
    }

    public static function defaultFormats(): array
    {
        return [
            'empty' => ['', ''],
            'whitespace' => [" \t\n ", ''],
            'mixed case' => [' WebP ', 'filters:format(webp)/'],
        ];
    }

    #[DataProvider('flipCases')]
    public function test_flip_prefixes_the_selected_dimension(
        ?array $resize,
        bool $horizontal,
        bool $vertical,
        string $dimensions,
    ): void {
        $url = (new Thumbor(self::SERVER))->url('photo.jpg');
        if ($resize !== null) {
            $url->{$resize[0]}($resize[1], $resize[2]);
        }
        $url->flipHorizontal($horizontal)->flipVertical($vertical);

        $this->assertSame(self::SERVER . '/unsafe/' . $dimensions . '/photo.jpg', (string) $url);
    }

    public static function flipCases(): array
    {
        return [
            'horizontal without resize' => [null, true, false, '-0x0'],
            'vertical without resize' => [null, false, true, '0x-0'],
            'both without resize' => [null, true, true, '-0x-0'],
            'horizontal at zero' => [['resize', 0, 300], true, false, '-0x300'],
            'vertical at zero' => [['fitIn', 300, 0], false, true, 'fit-in/300x-0'],
            'original width' => [['resize', 'orig', 300], true, false, '-origx300'],
            'original height' => [['resize', 300, 'orig'], false, true, '300x-orig'],
            'existing negative width' => [['resize', -100, 50], true, false, '-100x50'],
            'unflipped width and height' => [['resize', 'orig', 0], false, false, 'origx0'],
        ];
    }

    public function test_source_encoding_preserves_slashes_and_existing_escapes(): void
    {
        $url = (new Thumbor(self::SERVER))->url('albums//café/a%20b%2f%.jpg')->encodeSource();

        $this->assertSame(self::SERVER . '/unsafe/albums//caf%C3%A9/a%20b%2f%25.jpg', (string) $url);
    }

    public function test_absolute_source_path_is_encoded_before_signing(): void
    {
        $thumbor = Thumbor::construct(self::SERVER, 'MY_SECURE_KEY', encodeSource: true);
        $url = $thumbor->url('https://Images.example.com:8443/café/a b%2f%.jpg?v=a%20b#crop')->resize(320, 0);
        $expected = '/l3ne3zIR4RUFDQGFX4f3ncjZQm4=/320x0/https://Images.example.com:8443/caf%C3%A9/a%20b%2f%25.jpg?v=a%20b#crop';

        $this->assertSame(self::SERVER . $expected, (string) $url);
        $this->assertSame($expected, $url->path());
    }

    public function test_builder_can_disable_configured_source_encoding(): void
    {
        $url = (new Thumbor(self::SERVER, encodeSource: true))->url('a b.jpg')->encodeSource(false);

        $this->assertSame(self::SERVER . '/unsafe/a b.jpg', (string) $url);
    }

    #[DataProvider('missingKeys')]
    public function test_disallowing_unsafe_urls_requires_a_key(?string $secret): void
    {
        $url = (new Thumbor(self::SERVER, $secret, allowUnsafe: false))->url('photo.jpg');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('signing key');
        $url->build();
    }

    public static function missingKeys(): array
    {
        return ['null' => [null], 'empty' => ['']];
    }

    public function test_disallowing_unsafe_urls_still_allows_signed_urls(): void
    {
        $url = (new Thumbor(self::SERVER, 'MY_SECURE_KEY', 'webp', allowUnsafe: false))
            ->url('https://images.example.com/a b.jpg')->fitIn(320, 200)->smartCrop(true)->quality(80);

        $this->assertSame(
            self::SERVER . '/mcCQgk9d6RuSOXm3LE9k5RKDgLU=/fit-in/320x200/smart/filters:quality(80):format(webp)/https://images.example.com/a b.jpg',
            (string) $url
        );
    }

    public function test_without_default_format_applies_only_to_the_current_builder(): void
    {
        $base = (new Thumbor(self::SERVER, defaultFormat: 'webp'))->url('photo.jpg');
        $variant = (clone $base)->withoutDefaultFormat();

        $this->assertSame(self::SERVER . '/unsafe/photo.jpg', (string) $variant);
        $this->assertSame(self::SERVER . '/unsafe/filters:format(jpeg)/photo.jpg', (string) $variant->format('jpeg'));
        $this->assertSame(self::SERVER . '/unsafe/filters:format(webp)/photo.jpg', (string) $base);
    }

    public function test_watermark_accepts_relative_positions_and_optional_ratios(): void
    {
        $url = (new Thumbor(self::SERVER))->url('photo.jpg')
            ->watermark('mark.png', '-2p', 'center', 25, 30)
            ->watermark('mark.png', 'repeat', 'center', hRatio: '15');

        $this->assertSame(
            self::SERVER . '/unsafe/filters:watermark(mark.png,-2p,center,25,30):watermark(mark.png,repeat,center,0,none,15)/photo.jpg',
            (string) $url
        );
    }

    public function test_path_returns_unsafe_url_path_without_server(): void
    {
        $url = (new Thumbor(self::SERVER . '/thumbor/'))->url('photo.jpg')->resize(320, 0);

        $this->assertSame('/unsafe/320x0/photo.jpg', $url->path());
    }
}
