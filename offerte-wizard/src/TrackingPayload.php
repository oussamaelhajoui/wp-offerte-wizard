<?php
namespace OfferteWizard;

/**
 * Bepaalt welke parameters het meet-event meekrijgt.
 *  - gforms: dezelfde namen als de Gravity Forms-feed (customer_*)
 *  - ga4:    een standaard GA4-lead (value/currency), nooit met persoonsgegevens
 *  - custom: eigen parameters, één regel per parameter: naam = bron   of   naam = "vaste tekst"
 */
final class TrackingPayload
{
    const PRESETS = ['gforms', 'ga4', 'custom'];
    const MAX_LINES = 20;

    /** bron => [omschrijving, persoonsgegeven?] */
    const SOURCES = [
        'name' => ['Volledige naam', true],
        'first_name' => ['Voornaam', true],
        'last_name' => ['Achternaam', true],
        'email' => ['E-mailadres', true],
        'phone' => ['Telefoonnummer', true],
        'city' => ['Plaats van de klus', true],
        'postcode' => ['Postcode van de klus', true],
        'id' => ['Aanvraagnummer', false],
        'value' => ['Berekende waarde (midden van de prijsrange)', false],
        'currency' => ['Valuta (alleen als er een waarde is)', false],
        'type_woning' => ['Nieuwbouw of renovatie', false],
        'onderdelen' => ['Wanden, plafonds of beide', false],
        'm2_keuze' => ['Weet de klant de m²? (ja, nee, bouwplan)', false],
        'm2_wand' => ['m² wanden', false],
        'm2_plafond' => ['m² plafonds', false],
        'm2_totaal' => ['Totaal m²', false],
        'daktype' => ['Daktype', false],
        'schilderen' => ['Schilderen (ja of nee)', false],
        'periode' => ['Gewenste periode', false],
    ];

    /** Startpunt voor "Aangepast". */
    const DEFAULT_MAPPING = "form_name = \"Offerte aanvraag\"\nrequest_id = id\nvalue = value\ncurrency = currency\ntype_woning = type_woning\nm2_totaal = m2_totaal";

    /**
     * Leest de regels; ongeldige regels worden overgeslagen.
     * @return array<int,array{key:string,literal:bool,value:string}>
     */
    public static function parseMapping(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '' || !preg_match('/^([A-Za-z_][A-Za-z0-9_]{0,39})\s*=\s*(.+)$/', $line, $m)) {
                continue;
            }
            $rhs = trim($m[2]);
            if (preg_match('/^"([^"<>\\\\]{1,80})"$/', $rhs, $q)) {
                $out[] = ['key' => $m[1], 'literal' => true, 'value' => $q[1]];
            } elseif (isset(self::SOURCES[$rhs])) {
                $out[] = ['key' => $m[1], 'literal' => false, 'value' => $rhs];
            }
            if (count($out) >= self::MAX_LINES) {
                break;
            }
        }
        return $out;
    }

    /** Schoon opgemaakte tekst van de geldige regels (wat in de instellingen wordt bewaard). */
    public static function normalizeMapping(string $text): string
    {
        $lines = [];
        foreach (self::parseMapping($text) as $r) {
            $lines[] = $r['key'] . ' = ' . ($r['literal'] ? '"' . $r['value'] . '"' : $r['value']);
        }
        return implode("\n", $lines);
    }

    /**
     * @param array $s instellingen (tracking_payload, tracking_mapping, tracking_pii, tracking_currency)
     * @return array<string,mixed> alleen parameters met een waarde
     */
    public static function build(array $d, int $requestId, array $s): array
    {
        $pii = !empty($s['tracking_pii']);
        $currency = (string) ($s['tracking_currency'] ?? 'EUR');
        $preset = (string) ($s['tracking_payload'] ?? 'gforms');

        if ($preset === 'gforms') {
            return SubmissionBuilder::tracking($d, $requestId, $pii, $currency);
        }

        $v = self::values($d, $requestId, $currency);
        if ($preset === 'ga4') {
            // Standaard GA4-lead. Google staat geen persoonsgegevens toe, dus hier nooit, welke schakelaar ook.
            $p = ['form_id' => 'offerte-wizard', 'form_name' => 'Offerte aanvraag'];
            foreach (['id' => 'request_id', 'value' => 'value', 'currency' => 'currency'] as $src => $key) {
                if ($v[$src] !== null) {
                    $p[$key] = $v[$src];
                }
            }
            return $p;
        }

        $p = [];
        foreach (self::parseMapping((string) ($s['tracking_mapping'] ?? '')) as $r) {
            if ($r['literal']) {
                $p[$r['key']] = $r['value'];
                continue;
            }
            if (self::SOURCES[$r['value']][1] && !$pii) {
                continue; // persoonsgegevens alleen met de schakelaar aan
            }
            if ($v[$r['value']] !== null) {
                $p[$r['key']] = $v[$r['value']];
            }
        }
        return $p;
    }

    /** @return array<string,mixed|null> elke bron => waarde of null als die er niet is */
    private static function values(array $d, int $requestId, string $currency): array
    {
        $value = SubmissionBuilder::leadValue($d);
        $wand = $d['wand'] ?? null;
        $plafond = $d['plafond'] ?? null;
        $total = (float) $wand + (float) $plafond;
        $nonEmpty = static function ($x) {
            return ($x === '' || $x === null) ? null : $x;
        };
        return [
            'name' => $nonEmpty(trim($d['first_name'] . ' ' . $d['last_name'])),
            'first_name' => $nonEmpty($d['first_name']),
            'last_name' => $nonEmpty($d['last_name']),
            'email' => $nonEmpty($d['email']),
            'phone' => $nonEmpty($d['phone_number']),
            'city' => $nonEmpty($d['locality']),
            'postcode' => $nonEmpty($d['post_code']),
            'id' => $requestId > 0 ? (string) $requestId : null,
            'value' => $value > 0 ? round($value, 2) : null,
            'currency' => ($value > 0 && $currency !== '') ? $currency : null,
            'type_woning' => $nonEmpty($d['type_woning']),
            'onderdelen' => $nonEmpty($d['onderdelen']),
            'm2_keuze' => $nonEmpty($d['m2_keuze']),
            'm2_wand' => $wand !== null ? (float) $wand : null,
            'm2_plafond' => $plafond !== null ? (float) $plafond : null,
            'm2_totaal' => $total > 0 ? round($total, 1) : null,
            'daktype' => $nonEmpty($d['daktype']),
            'schilderen' => $d['schilderen'] ? 'ja' : 'nee',
            'periode' => $nonEmpty($d['periode_keuze']),
        ];
    }
}
