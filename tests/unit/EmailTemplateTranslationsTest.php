<?php

use App\Database\Seeds\MainSeeder;
use CodeIgniter\Test\CIUnitTestCase;

final class EmailTemplateTranslationsTest extends CIUnitTestCase
{
    public function testEveryLocaleContainsEveryTemplateWithTheSamePlaceholders(): void
    {
        $reflection = new ReflectionClass(MainSeeder::class);
        $seeder = $reflection->newInstanceWithoutConstructor();
        $templates = $reflection->getMethod('emailTemplateDefinitions')->invoke($seeder);
        $portuguese = [];
        foreach ($templates as $template) {
            if ($template['locale'] === 'pt') {
                $portuguese[$template['slug']] = $template;
            }
        }
        $this->assertCount(19, $portuguese);
        $this->assertCount(19 * count(config(\Config\App::class)->supportedLocales), $templates);
        $keys = [];
        foreach ($templates as $template) {
            $key = $template['locale'] . '/' . $template['slug'];
            $this->assertArrayNotHasKey($key, $keys);
            $keys[$key] = true;
            preg_match_all('/\{\{(\w+)\}\}/', $portuguese[$template['slug']]['body_html'], $expected);
            preg_match_all('/\{\{(\w+)\}\}/', $template['body_html'], $actual);
            $this->assertEqualsCanonicalizing($expected[1], $actual[1], $key);
            $this->assertSame($portuguese[$template['slug']]['variables'], $template['variables']);
            $this->assertNotEmpty($template['subject']);
        }
    }
}
