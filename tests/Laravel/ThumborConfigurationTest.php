<?php

declare(strict_types=1);

namespace R0bdiabl0\Thumbor\Tests\Laravel;

use LogicException;
use R0bdiabl0\Thumbor\Thumbor;

class ThumborConfigurationTest extends TestCase
{
    public function test_source_encoding_and_blank_default_format_reach_the_builder(): void
    {
        config([
            'thumbor.key' => null,
            'thumbor.default_format' => '  ',
            'thumbor.encode_source' => true,
        ]);

        $builder = $this->app->make(Thumbor::class)->url('albums/a b.jpg');

        $this->assertSame('http://thumbor.example.com/unsafe/albums/a%20b.jpg', (string) $builder);
    }

    public function test_disallowing_unsafe_urls_reaches_the_builder(): void
    {
        config(['thumbor.key' => null, 'thumbor.allow_unsafe' => false]);
        $builder = $this->app->make(Thumbor::class)->url('https://example.com/images/test.jpg');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('signing key');
        $builder->build();
    }
}
