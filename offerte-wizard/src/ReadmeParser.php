<?php
namespace OfferteWizard;

/**
 * Leest readme.txt (WordPress-formaat) en maakt er veilige HTML-secties van voor het venster
 * "Details bekijken". Zo blijven beschrijving, installatie, FAQ en changelog op één plek.
 */
final class ReadmeParser
{
    /**
     * @return array{header:array<string,string>,short:string,sections:array<string,string>,screenshots:array<int,string>}
     */
    public static function parse(string $readme): array
    {
        $readme = str_replace(["\r\n", "\r"], "\n", $readme);
        // Alleen "== Sectie ==" (twee tekens); de kop "=== Naam ===" van de plugin hoort bij de header.
        $parts = preg_split('/^==(?!=)\s*([^=\n]+?)\s*==\s*$/m', $readme, -1, PREG_SPLIT_DELIM_CAPTURE);
        $top = (string) array_shift($parts);

        $header = [];
        $shortLines = [];
        $afterHeader = false;
        foreach (explode("\n", $top) as $line) {
            if (preg_match('/^===\s*.+?\s*===\s*$/', $line)) {
                continue;
            }
            if (!$afterHeader && preg_match('/^([A-Za-z][A-Za-z ]+):\s*(.*)$/', $line, $m)) {
                $header[trim($m[1])] = trim($m[2]);
                continue;
            }
            if (trim($line) === '' && !$shortLines) {
                $afterHeader = true;
                continue;
            }
            $afterHeader = true;
            $shortLines[] = $line;
        }

        $sections = [];
        $screenshots = [];
        for ($i = 0; $i + 1 < count($parts); $i += 2) {
            $key = strtolower(trim($parts[$i]));
            $body = trim($parts[$i + 1]);
            if ($key === 'screenshots') {
                foreach (preg_split('/\n/', $body) as $l) {
                    if (preg_match('/^(\d+)\.\s+(.+)$/', trim($l), $m)) {
                        $screenshots[(int) $m[1]] = trim($m[2]);
                    }
                }
                continue;
            }
            $sections[$key] = self::html($body);
        }
        return ['header' => $header, 'short' => trim(implode(' ', array_filter(array_map('trim', $shortLines)))), 'sections' => $sections, 'screenshots' => $screenshots];
    }

    /** Minimale markdown naar HTML: alinea's, lijsten, ## kopjes (= x =), **vet**, `code` en [links](https://…). Alles geëscaped. */
    public static function html(string $text): string
    {
        $out = [];
        $list = null; // 'ul' of 'ol'
        $close = static function () use (&$out, &$list) {
            if ($list !== null) {
                $out[] = '</' . $list . '>';
                $list = null;
            }
        };
        $para = [];
        $flush = static function () use (&$out, &$para) {
            if ($para) {
                $out[] = '<p>' . self::inline(implode(' ', $para)) . '</p>';
                $para = [];
            }
        };
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $text)) as $line) {
            $t = trim($line);
            if ($t === '') {
                $flush();
                $close();
                continue;
            }
            if (preg_match('/^=\s*(.+?)\s*=$/', $t, $m)) {
                $flush();
                $close();
                $out[] = '<h4>' . self::inline($m[1]) . '</h4>';
            } elseif (preg_match('/^[\*\-]\s+(.+)$/', $t, $m)) {
                $flush();
                if ($list !== 'ul') {
                    $close();
                    $out[] = '<ul>';
                    $list = 'ul';
                }
                $out[] = '<li>' . self::inline($m[1]) . '</li>';
            } elseif (preg_match('/^\d+\.\s+(.+)$/', $t, $m)) {
                $flush();
                if ($list !== 'ol') {
                    $close();
                    $out[] = '<ol>';
                    $list = 'ol';
                }
                $out[] = '<li>' . self::inline($m[1]) . '</li>';
            } else {
                $close();
                $para[] = $t;
            }
        }
        $flush();
        $close();
        return implode("\n", $out);
    }

    private static function inline(string $s): string
    {
        $s = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
        $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
        // Alleen http(s)-links; de tekst en url zijn al geëscaped.
        $s = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)"\'<>]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $s);
        return $s;
    }
}
