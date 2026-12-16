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
 * the rules of the code that a reading of the source can check. a seed script of a demo shop has to stop at every fault
 * and has to build the same shop on every run with the same seed, so the plugin catches nothing and draws chance only
 * through mt_rand. each rule has a second test that shows its search finds what it looks for. the lists of exceptions
 * hold the files that do not follow a rule yet, and get shorter until they are empty.
 */
class CodeGuardTest extends TestCase
{
    /**
     * files that still catch or suppress errors
     *
     * @var list<string>
     */
    private const CATCHING = [];

    /**
     * files that still draw chance outside of mt_rand or ask for a time based value
     *
     * @var list<string>
     */
    private const UNSEEDED = [];

    /**
     * files that still take the service container
     *
     * @var list<string>
     */
    private const CONTAINER = [];

    /**
     * files that still build a default context
     *
     * @var list<string>
     */
    private const DEFAULT_CONTEXT = [];

    /**
     * files that still query without saying why it is not the DAL
     *
     * @var list<string>
     */
    private const QUERY_WITHOUT_REASON = [];

    /**
     * the classes a seed script calls: they keep the signatures of their first version and only forward
     *
     * @var list<string>
     */
    private const FACADES = [
        'src/Service/BaseService.php',
        'src/Service/OrderService.php',
        'src/Service/VariantService.php',
    ];

    /**
     * the setup every plugin shares, the same in each but for the namespace; it has rules and tests of its own and is not
     * changed per plugin: its processors pass over errors where they remove values, and query the tables they own
     *
     * @var list<string>
     */
    private const SHARED_SETUP = [
        'src/Setup/Helper/',
        'src/Setup/Processor/',
    ];

    /**
     * facades that still hold logic of their own
     *
     * @var list<string>
     */
    private const FACADES_WITH_LOGIC = [];

    public function testNothingIsCaughtOrSuppressed(): void
    {
        static::assertSame(self::CATCHING, $this->filesWhere(fn (string $code, string $file): bool => !$this->isSharedSetup($file) && $this->catches($code) !== []));
    }

    public function testTheCatchSearchFindsWhatItLooksFor(): void
    {
        static::assertSame([3], $this->catches("<?php\n\$a = 1;\ntry { \$a(); } catch (\\Exception) {}\n"));
        static::assertSame([2], $this->catches("<?php\n\$value = @file_get_contents('x');\n"));
        static::assertSame([], $this->catches("<?php\n// try this\n\$mail = 'a@b.de';\n"));
    }

    public function testChanceComesOnlyFromMtRand(): void
    {
        static::assertSame(self::UNSEEDED, $this->filesWhere(fn (string $code): bool => $this->unseeded($code) !== []));
    }

    public function testTheChanceSearchFindsWhatItLooksFor(): void
    {
        static::assertSame(['srand(', 'rand(', 'microtime('], $this->unseeded("<?php\nsrand();\n\$a = rand(1, 2) . md5(microtime());\n"));
        static::assertSame(['ORDER BY RAND()', 'array_rand(', 'random_int('], $this->unseeded("<?php\n\$q = 'SELECT 1 ORDER BY RAND()';\n\$b = array_rand(\$c);\n\$d = random_int(1, 2);\n"));
        static::assertSame([], $this->unseeded("<?php\n\$a = mt_rand(1, 2);\n\$b = \$this->brand(\$c);\n"));
    }

    /**
     * one service draws chance, so a seed script can see in one place what it gets
     */
    public function testOnlyTheSelectorDrawsChance(): void
    {
        static::assertSame([], $this->filesWhere(
            static fn (string $code, string $file): bool => $file !== 'src/Service/Random/RandomSelectorService.php' && str_contains($code, 'mt_rand('),
        ));
    }

    public function testNoClassTakesTheServiceContainer(): void
    {
        static::assertSame(self::CONTAINER, $this->filesWhere(
            static fn (string $code, string $file): bool => $file !== 'src/DvsnDemoshopFoundation.php' && str_contains($code, 'ContainerInterface'),
        ));
    }

    public function testNoClassBuildsADefaultContext(): void
    {
        static::assertSame(self::DEFAULT_CONTEXT, $this->filesWhere(
            static fn (string $code): bool => str_contains($code, 'Context::createDefaultContext()'),
        ));
    }

    /**
     * a facade has no context of its caller, so it is the one place that builds one, the context of a console run
     */
    public function testOnlyTheFacadesBuildAContext(): void
    {
        $found = $this->filesWhere(
            static fn (string $code, string $file): bool => str_contains($code, 'Context::createCLIContext()') && !\in_array($file, self::FACADES, true),
        );

        static::assertSame([], $found);
    }

    public function testEveryQuerySaysWhyItIsNotTheDal(): void
    {
        static::assertSame(self::QUERY_WITHOUT_REASON, $this->filesWhere(
            fn (string $code, string $file): bool => !str_starts_with($file, 'src/Migration/') && !$this->isSharedSetup($file) && $this->queriesWithoutReason($code) !== [],
        ));
    }

    public function testTheQuerySearchFindsWhatItLooksFor(): void
    {
        $without = "<?php\n\$rows = \$this->connection->fetchAllAssociative('SELECT 1');\n";
        $with = "<?php\n// sql: one statement for all rows\n\$this->connection->executeStatement(\n    'UPDATE x SET y = 1'\n);\n";

        static::assertSame([2], $this->queriesWithoutReason($without));
        static::assertSame([], $this->queriesWithoutReason($with));
    }

    public function testFacadesOnlyForward(): void
    {
        $found = [];
        foreach (self::FACADES as $file) {
            if ($this->logicOf((string) file_get_contents($this->root() . '/' . $file)) !== []) {
                $found[] = $file;
            }
        }

        static::assertSame(self::FACADES_WITH_LOGIC, $found);
    }

    public function testTheLogicSearchFindsWhatItLooksFor(): void
    {
        $code = "<?php\nclass A {\n    private function b(): void {}\n    public function c(): void { \$x = new Criteria(); }\n}\n";

        static::assertSame(['private function', 'new Criteria'], $this->logicOf($code));
        static::assertSame([], $this->logicOf("<?php\nclass A {\n    public function c(): int { return \$this->d->e(); }\n}\n"));
    }

    private function isSharedSetup(string $file): bool
    {
        foreach (self::SHARED_SETUP as $folder) {
            if (str_starts_with($file, $folder)) {
                return true;
            }
        }

        return false;
    }

    /**
     * the lines with a try or an error suppression
     *
     * @return list<int>
     */
    private function catches(string $code): array
    {
        $lines = [];
        foreach (\PhpToken::tokenize($code) as $token) {
            if ($token->id === \T_TRY || $token->text === '@') {
                $lines[] = $token->line;
            }
        }

        return $lines;
    }

    /**
     * the forbidden calls and statements in the order they appear, comments and strings of other kinds left out
     *
     * @return list<string>
     */
    private function unseeded(string $code): array
    {
        $found = [];
        $tokens = \PhpToken::tokenize($code);
        foreach ($tokens as $index => $token) {
            if ($token->id === \T_CONSTANT_ENCAPSED_STRING && stripos($token->text, 'ORDER BY RAND()') !== false) {
                $found[] = 'ORDER BY RAND()';

                continue;
            }
            $next = $tokens[$index + 1] ?? null;
            $previous = $tokens[$index - 1] ?? null;
            $isCall = $token->id === \T_STRING && $next !== null && $next->text === '(';
            $isMethod = $previous !== null && \in_array($previous->id, [\T_OBJECT_OPERATOR, \T_NULLSAFE_OBJECT_OPERATOR, \T_DOUBLE_COLON, \T_FUNCTION], true);
            $name = strtolower($token->text);
            if ($isCall && !$isMethod && \in_array($name, ['srand', 'mt_srand', 'rand', 'random_int', 'array_rand', 'shuffle', 'str_shuffle', 'microtime', 'uniqid'], true)) {
                $found[] = $name . '(';
            }
        }

        return $found;
    }

    /**
     * the lines that call the database connection with no comment "sql:" in the lines above the statement
     *
     * @return list<int>
     */
    private function queriesWithoutReason(string $code): array
    {
        $lines = explode("\n", $code);
        $found = [];
        foreach ($lines as $number => $line) {
            if (preg_match('/connection->(?:fetch\w*|execute\w*|insert|update|delete|createQueryBuilder)\(/', $line) !== 1) {
                continue;
            }
            $above = \array_slice($lines, max(0, $number - 25), min(25, $number));
            if (preg_grep('#^\s*// sql: #', $above) === []) {
                $found[] = $number + 1;
            }
        }

        return $found;
    }

    /**
     * what a class that only forwards does not have
     *
     * @return list<string>
     */
    private function logicOf(string $code): array
    {
        $found = [];
        foreach (['private function', 'new Criteria', 'Connection', 'EntityRepository', 'foreach'] as $needle) {
            if (str_contains($code, $needle)) {
                $found[] = $needle;
            }
        }

        return $found;
    }

    /**
     * the PHP files under src for which the check holds, relative to the plugin
     *
     * @param callable(string, string): bool $check
     *
     * @return list<string>
     */
    private function filesWhere(callable $check): array
    {
        $root = $this->root();
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/src', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr($file->getPathname(), \strlen($root) + 1);
            if ($check((string) file_get_contents($file->getPathname()), $relative)) {
                $found[] = $relative;
            }
        }
        sort($found);

        return $found;
    }

    private function root(): string
    {
        return \dirname(__DIR__, 2);
    }
}
