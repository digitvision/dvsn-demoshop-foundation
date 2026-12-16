<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * a comment says how the code is. who wanted something, when it was decided or measured, which point of a paper it
 * answers and where that paper lies are not part of the code: the package ships without those papers, and such a
 * remark goes stale where it stands. this reads the comments of PHP, JavaScript, SCSS and XML in src and tests; the
 * file header is left out.
 */
class CommentHistoryTest extends TestCase
{
    private const PERSON = '/\b(?:Eike|Eikes|Betreiber|Betreibers|Inhaber)\b|\boperator\s*:/i';

    private const SOURCE = '#docs/|KONZEPT|ANALYSE-|OFFENE-PUNKTE|AGENTS(?:-DECISIONS)?\.md|WORKLOG|WORTWAHL|Pflichtenheft|\bP-\d+\.\d+|\(\s*[A-Z]-\d+[a-z]?\s*\)|\bchapter\s+\d|\bKapitel\s+\d|\bPaket\s+\d|\bEntwurf\s+\d|\b(?:taken over from|as in|like in|pattern from|the way)\s+(?:the\s+)?Dvsn\w+#';

    private const DATE = '/\b(?:\d{1,2}\.\d{1,2}\.(?:20\d{2})?(?=[\s,;:)\]"“”]|$)|20\d{2}-\d{2}-\d{2})/';

    /**
     * files whose comments carry a date that is a value - a format example, a fixture - and how many
     *
     * @var array<string, int>
     */
    private const DATES_THAT_ARE_VALUES = [];

    public function testNoCommentNamesWhoWantedSomething(): void
    {
        $found = [];
        foreach ($this->comments() as $where => $text) {
            if (preg_match_all(self::PERSON, $text, $matches) > 0) {
                $found[] = $where . ' - ' . implode(', ', array_unique($matches[0]));
            }
        }

        static::assertSame([], $found, "these comments say who wanted or said something:\n" . implode("\n", $found));
    }

    public function testNoCommentPointsAtAPaperOrItsPoints(): void
    {
        $found = [];
        foreach ($this->comments() as $where => $text) {
            if (preg_match_all(self::SOURCE, $text, $matches) > 0) {
                $found[] = $where . ' - ' . implode(', ', array_unique($matches[0]));
            }
        }

        static::assertSame([], $found, "these comments point at documents or points the package does not ship:\n" . implode("\n", $found));
    }

    /**
     * a date that says when something happened belongs in the history of the repository. a date that is a value stays,
     * and no pattern tells the two apart, so the list above is the measured state: one more date anywhere turns this
     * red and prints the new list to paste, once the date is known to be a value.
     */
    public function testNoCommentCarriesAWorkingDate(): void
    {
        $actual = [];
        foreach ($this->comments() as $where => $text) {
            $found = preg_match_all(self::DATE, $text);
            if ($found > 0) {
                $file = explode(':', $where)[0];
                $actual[$file] = ($actual[$file] ?? 0) + $found;
            }
        }
        ksort($actual);

        $list = '';
        foreach ($actual as $file => $count) {
            $list .= "        '{$file}' => {$count},\n";
        }

        static::assertSame(self::DATES_THAT_ARE_VALUES, $actual, "dates in comments have changed; if every one of them is a value, this is the new list:\n" . $list);
    }

    public function testThePatternsFindWhatTheyLookFor(): void
    {
        static::assertSame(1, preg_match(self::PERSON, '// as Eike wanted'));
        static::assertSame(1, preg_match(self::SOURCE, '// see docs/konzepte'));
        static::assertSame(1, preg_match(self::DATE, '// changed on 16.12.2026 '));
        static::assertSame(0, preg_match(self::PERSON, '// the operator of the shop'));
    }

    /**
     * every comment of src and tests, keyed by file and line
     *
     * @return array<string, string>
     */
    private function comments(): array
    {
        $root = \dirname(__DIR__, 2);
        $out = [];
        foreach (['src', 'tests'] as $directory) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $directory, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $path = $file->getPathname();
                if (preg_match('#/(?:public|node_modules|dist)/#', $path) === 1) {
                    continue;
                }
                $relative = substr($path, \strlen($root) + 1);
                $code = (string) file_get_contents($path);
                $comments = match ($file->getExtension()) {
                    'php' => $this->phpComments($code),
                    'js', 'mjs', 'scss' => $this->scriptComments($code),
                    'xml' => $this->xmlComments($code),
                    default => [],
                };
                foreach ($comments as $line => $text) {
                    $out[$relative . ':' . $line] = $text;
                }
            }
        }
        ksort($out);

        return $out;
    }

    /**
     * the comment tokens of a PHP file without the file header
     *
     * @return array<int, string>
     */
    private function phpComments(string $code): array
    {
        $out = [];
        foreach (\PhpToken::tokenize($code) as $token) {
            if ($token->id !== \T_COMMENT && $token->id !== \T_DOC_COMMENT) {
                continue;
            }
            if (str_contains($token->text, '@copyright')) {
                continue;
            }
            $out[$token->line] = $token->text;
        }

        return $out;
    }

    /**
     * the comments of JavaScript or SCSS without the file header. strings and template literals are skipped, so a
     * `//` inside a URL or a string does not count
     *
     * @return array<int, string>
     */
    private function scriptComments(string $code): array
    {
        $out = [];
        $length = \strlen($code);
        $line = 1;
        for ($i = 0; $i < $length; ++$i) {
            $char = $code[$i];
            if ($char === "\n") {
                ++$line;

                continue;
            }
            if ($char === '"' || $char === "'" || $char === '`') {
                for ($j = $i + 1; $j < $length; ++$j) {
                    if ($code[$j] === '\\') {
                        ++$j;

                        continue;
                    }
                    if ($code[$j] === "\n") {
                        ++$line;
                        if ($char !== '`') {
                            break;
                        }
                    }
                    if ($code[$j] === $char) {
                        break;
                    }
                }
                $i = $j;

                continue;
            }
            $next = $code[$i + 1] ?? '';
            if ($char === '/' && $next === '/' && ($i === 0 || $code[$i - 1] !== ':')) {
                $end = strpos($code, "\n", $i);
                $end = $end === false ? $length : $end;
                $out[$line] = substr($code, $i, $end - $i);
                $i = $end - 1;

                continue;
            }
            if ($char === '/' && $next === '*') {
                $end = strpos($code, '*/', $i + 2);
                $end = $end === false ? $length : $end + 2;
                $text = substr($code, $i, $end - $i);
                if (!str_contains($text, '@copyright')) {
                    $out[$line] = $text;
                }
                $line += substr_count($text, "\n");
                $i = $end - 1;
            }
        }

        return $out;
    }

    /**
     * @return array<int, string>
     */
    private function xmlComments(string $code): array
    {
        $out = [];
        preg_match_all('/<!--(.*?)-->/s', $code, $matches, \PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$text, $offset]) {
            $out[substr_count($code, "\n", 0, $offset) + 1] = $text;
        }

        return $out;
    }
}
