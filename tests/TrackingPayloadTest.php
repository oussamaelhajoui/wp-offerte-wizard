<?php
use OfferteWizard\Settings;
use OfferteWizard\SubmissionBuilder;
use OfferteWizard\TrackingPayload;
use PHPUnit\Framework\TestCase;

final class TrackingPayloadTest extends TestCase
{
    private function data(array $override = []): array
    {
        $a = array_merge([
            'type_woning' => 'nieuwbouw', 'onderdelen' => 'beide', 'm2' => 'ja', 'm2_wand' => '200', 'm2_plafond' => '200', 'daktype' => 'plat',
            'schilderen' => 'ja', 'periode_keuze' => 'weet', 'periode_start' => '2026-11-27', 'periode_eind' => '2026-12-05',
            'first_name' => 'Jan', 'last_name' => 'Alleman', 'email' => 'jan@example.nl', 'phone_number' => '0612548798',
            'address_line' => 'Straat 1', 'locality' => 'Eindhoven', 'post_code' => '5611AB',
        ], $override);
        $r = SubmissionBuilder::build($a, '2026-11-26', Settings::defaults());
        $this->assertSame([], $r['errors']);
        return $r['data'];
    }

    private function settings(array $o = []): array
    {
        return array_merge(Settings::defaults(), $o);
    }

    public function testGformsPresetIsUnchanged(): void
    {
        $p = TrackingPayload::build($this->data(), 42, $this->settings(['tracking_payload' => 'gforms']));
        $this->assertSame(['customer_name', 'customer_mail', 'customer_tel', 'customer_id', 'customer_value', 'customer_valuta'], array_keys($p));
        $this->assertSame($p, SubmissionBuilder::tracking($this->data(), 42, true, 'EUR'));
        $off = TrackingPayload::build($this->data(), 42, $this->settings(['tracking_pii' => 0]));
        $this->assertSame(['customer_id', 'customer_value', 'customer_valuta'], array_keys($off));
    }

    public function testGa4PresetNeverContainsPersonalData(): void
    {
        foreach ([1, 0] as $pii) {
            $p = TrackingPayload::build($this->data(), 7, $this->settings(['tracking_payload' => 'ga4', 'tracking_pii' => $pii]));
            $this->assertSame(['form_id', 'form_name', 'request_id', 'value', 'currency'], array_keys($p));
            $this->assertSame('7', $p['request_id']);
            $this->assertSame(14814.0, $p['value']);
            $this->assertSame('EUR', $p['currency']);
            $json = json_encode($p);
            foreach (['Jan', 'Alleman', 'jan@example.nl', '0612548798', 'Eindhoven', '5611AB'] as $x) {
                $this->assertStringNotContainsString($x, $json);
            }
        }
        // Zonder prijs en zonder id: alleen de vaste velden.
        $nee = $this->data(['m2' => 'nee', 'ondergrond' => ['beton']]);
        unset($nee['pricing']);
        $nee['pricing'] = null;
        $p = TrackingPayload::build($nee, 0, $this->settings(['tracking_payload' => 'ga4']));
        $this->assertSame(['form_id', 'form_name'], array_keys($p));
    }

    public function testCustomPresetUsesTheMapping(): void
    {
        $map = "naam = name\nmail = email\nplaats = city\nstad_id = id\nform = \"Offerte aanvraag\"\nbedrag = value\nm2 = m2_totaal\nperiode = periode";
        $s = $this->settings(['tracking_payload' => 'custom', 'tracking_mapping' => $map]);
        $p = TrackingPayload::build($this->data(), 5, $s);
        $this->assertSame('Jan Alleman', $p['naam']);
        $this->assertSame('jan@example.nl', $p['mail']);
        $this->assertSame('Eindhoven', $p['plaats']);
        $this->assertSame('5', $p['stad_id']);
        $this->assertSame('Offerte aanvraag', $p['form']);
        $this->assertSame(14814.0, $p['bedrag']);
        $this->assertSame(400.0, $p['m2']);
        $this->assertSame('weet', $p['periode']);
        // Persoonsgegevens-schakelaar uit: die bronnen vallen weg, de rest blijft.
        $off = TrackingPayload::build($this->data(), 5, $this->settings(['tracking_payload' => 'custom', 'tracking_mapping' => $map, 'tracking_pii' => 0]));
        $this->assertSame(['stad_id', 'form', 'bedrag', 'm2', 'periode'], array_keys($off));
    }

    public function testCustomOmitsParametersWithoutValue(): void
    {
        $d = $this->data(['m2' => 'nee', 'ondergrond' => ['beton']]);
        $s = $this->settings(['tracking_payload' => 'custom', 'tracking_mapping' => "bedrag = value\nvaluta = currency\nwand = m2_wand\nid = id\ndak = daktype"]);
        $this->assertSame([], TrackingPayload::build($d, 0, $s));
        $this->assertSame(['id' => '3'], TrackingPayload::build($d, 3, $s));
    }

    public function testParseMappingValidatesLines(): void
    {
        $text = "ok = id\nonbekend = bestaat_niet\n1slecht = id\nmet spatie = id\nliteral = \"vast\"\nscript = \"<b>x</b>\"\nleeg =\n# commentaar\nlang = \"" . str_repeat('x', 81) . "\"\n  net = email  ";
        $rows = TrackingPayload::parseMapping($text);
        $this->assertSame(['ok', 'literal', 'net'], array_column($rows, 'key'));
        $this->assertSame("ok = id\nliteral = \"vast\"\nnet = email", TrackingPayload::normalizeMapping($text));
        // Maximaal 20 regels.
        $many = implode("\n", array_map(static function ($i) { return 'p' . $i . ' = id'; }, range(1, 30)));
        $this->assertCount(TrackingPayload::MAX_LINES, TrackingPayload::parseMapping($many));
        $this->assertSame('', TrackingPayload::normalizeMapping("niets geldigs\n=\n"));
    }

    public function testSettings(): void
    {
        $old = Settings::defaults();
        $this->assertSame('gforms', $old['tracking_payload']);
        $this->assertSame(TrackingPayload::DEFAULT_MAPPING, $old['tracking_mapping']);
        $this->assertSame('ga4', Settings::sanitize(['tracking_payload' => 'ga4'], $old)['tracking_payload']);
        $this->assertSame('custom', Settings::sanitize(['tracking_payload' => 'custom'], $old)['tracking_payload']);
        $this->assertSame('gforms', Settings::sanitize(['tracking_payload' => 'raar'], $old)['tracking_payload']);
        $s = Settings::sanitize(['tracking_mapping' => "a = id\nkapot\nb = \"<script>\""], $old);
        $this->assertSame('a = id', $s['tracking_mapping']);
        $this->assertSame(TrackingPayload::DEFAULT_MAPPING, Settings::sanitize(['tracking_mapping' => "alles ongeldig"], $old)['tracking_mapping']);
        // Elke bron in de standaardtekst bestaat echt.
        foreach (TrackingPayload::parseMapping(TrackingPayload::DEFAULT_MAPPING) as $row) {
            $this->assertTrue($row['literal'] || isset(TrackingPayload::SOURCES[$row['value']]));
        }
    }
}
