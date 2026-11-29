<?php
use OfferteWizard\ReadmeParser;
use PHPUnit\Framework\TestCase;

final class ReadmeParserTest extends TestCase
{
    private const README = <<<'TXT'
=== Offerte Wizard ===
Contributors: oussamaelhajoui
Tags: quote, divi
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.10.0
License: GPLv2 or later

A short description of the plugin.

== Description ==
First paragraph with **bold**, `code` and a [link](https://example.com/page).

* One
* Two

Second paragraph.

== Installation ==
1. Upload the zip.
2. Activate.

== Frequently Asked Questions ==
= Does it work with Divi? =
Yes.

== Screenshots ==
1. The first step.
2. The summary.

== Changelog ==
= 1.10.0 =
* New things.
= 1.9.0 =
* Older things.
TXT;

    public function testHeaderAndShortDescription(): void
    {
        $r = ReadmeParser::parse(self::README);
        $this->assertSame('oussamaelhajoui', $r['header']['Contributors']);
        $this->assertSame('6.8', $r['header']['Tested up to']);
        $this->assertSame('7.4', $r['header']['Requires PHP']);
        $this->assertSame('1.10.0', $r['header']['Stable tag']);
        $this->assertSame('A short description of the plugin.', $r['short']);
    }

    public function testSections(): void
    {
        $r = ReadmeParser::parse(self::README);
        $this->assertSame(['description', 'installation', 'frequently asked questions', 'changelog'], array_keys($r['sections']));
        $d = $r['sections']['description'];
        $this->assertStringContainsString('<strong>bold</strong>', $d);
        $this->assertStringContainsString('<code>code</code>', $d);
        $this->assertStringContainsString('<a href="https://example.com/page" target="_blank" rel="noopener">link</a>', $d);
        $this->assertStringContainsString("<ul>\n<li>One</li>\n<li>Two</li>\n</ul>", $d);
        $this->assertStringContainsString('<p>Second paragraph.</p>', $d);
        $this->assertStringContainsString("<ol>\n<li>Upload the zip.</li>\n<li>Activate.</li>\n</ol>", $r['sections']['installation']);
        $this->assertStringContainsString('<h4>Does it work with Divi?</h4>', $r['sections']['frequently asked questions']);
        $this->assertStringContainsString('<h4>1.10.0</h4>', $r['sections']['changelog']);
        $this->assertStringContainsString('<h4>1.9.0</h4>', $r['sections']['changelog']);
    }

    public function testScreenshots(): void
    {
        $r = ReadmeParser::parse(self::README);
        $this->assertSame([1 => 'The first step.', 2 => 'The summary.'], $r['screenshots']);
        $this->assertArrayNotHasKey('screenshots', $r['sections']);
    }

    public function testOutputIsEscaped(): void
    {
        $html = ReadmeParser::html("<script>alert(1)</script> and [x](javascript:alert(1)) and [ok](https://a.com/\"onmouseover=\"x)\n* <b>item</b>");
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        // Een aanhalingsteken in een url kan het attribuut niet openbreken.
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*"onmouseover/', $html);
    }

    public function testRealReadmeIsParsable(): void
    {
        $file = __DIR__ . '/../offerte-wizard/readme.txt';
        $r = ReadmeParser::parse((string) file_get_contents($file));
        $this->assertNotEmpty($r['header']['Stable tag'] ?? '');
        $this->assertNotEmpty($r['short']);
        foreach (['description', 'installation', 'changelog'] as $k) {
            $this->assertArrayHasKey($k, $r['sections'], "readme.txt mist de sectie $k");
        }
    }
}
