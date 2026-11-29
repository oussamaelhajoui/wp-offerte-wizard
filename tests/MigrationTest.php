<?php
// Settings::get() leest uit WordPress; hier een minimale vervanger van get_option() voor de test.
if (!function_exists('get_option')) {
    function get_option($name, $default = false)
    {
        return $GLOBALS['__test_options'][$name] ?? $default;
    }
}

use OfferteWizard\Settings;
use PHPUnit\Framework\TestCase;

final class MigrationTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['__test_options']);
    }

    public function testFreshInstallDefaultsToTrackingOff(): void
    {
        $s = Settings::get();
        $this->assertSame('uit', $s['tracking']);
        $this->assertSame(1, $s['tracking_pii']);
    }

    public function testSettingsSavedByVersion180KeepSendingNoPersonalData(): void
    {
        // 1.8.0 bewaarde "tracking" maar kende de persoonsgegevens-schakelaar nog niet (en stuurde er nooit mee).
        $GLOBALS['__test_options']['ow_settings'] = ['tracking' => 'datalayer', 'tracking_event' => 'generate_lead'];
        $s = Settings::get();
        $this->assertSame('datalayer', $s['tracking']);
        $this->assertSame('generate_lead', $s['tracking_event']);
        $this->assertSame(0, $s['tracking_pii']);
    }

    public function testExplicitChoiceIsKept(): void
    {
        $GLOBALS['__test_options']['ow_settings'] = ['tracking' => 'datalayer', 'tracking_pii' => 1];
        $this->assertSame(1, Settings::get()['tracking_pii']);
    }

    public function testOlderInstallsWithoutTrackingStayOff(): void
    {
        $GLOBALS['__test_options']['ow_settings'] = ['recipient' => 'a@b.nl', 'show_price' => 1];
        $s = Settings::get();
        $this->assertSame('uit', $s['tracking']);
        $this->assertSame('a@b.nl', $s['recipient']);
    }
}
