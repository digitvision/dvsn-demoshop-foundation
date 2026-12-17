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
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * public methods take and give structs, collections or flat lists of ids and numbers, never maps, shapes or lists of
 * objects: twig renders a missing array key as an empty string without a word, a struct cannot lose a field. left out
 * are signatures that shopware or symfony prescribe, entities (a JSON field of the DAL is an array), and the three
 * services of the seed scripts, whose signatures are a contract of their own (FixtureApiContractTest).
 */
class PublicTypesTest extends TestCase
{
    /**
     * the facades and their interfaces
     *
     * @var list<string>
     */
    private const CONTRACT = [
        'Dvsn\\DemoshopFoundation\\Service\\BaseService',
        'Dvsn\\DemoshopFoundation\\Service\\BaseServiceInterface',
        'Dvsn\\DemoshopFoundation\\Service\\OrderService',
        'Dvsn\\DemoshopFoundation\\Service\\OrderServiceInterface',
        'Dvsn\\DemoshopFoundation\\Service\\VariantService',
        'Dvsn\\DemoshopFoundation\\Service\\VariantServiceInterface',
    ];

    /**
     * methods at the border to the DAL: they take the write payload of a seed script, of a route of the admin API or of
     * an imported record
     *
     * @var list<string>
     */
    private const BORDER = [
        'AdministratorGuardService::changesAdministrator',
        'AdministratorGuardServiceInterface::changesAdministrator',
        'PayloadInspectorService::containsId',
        'PayloadInspectorService::containsNestedWrite',
        'PayloadInspectorServiceInterface::containsId',
        'PayloadInspectorServiceInterface::containsNestedWrite',
        'PlaceholderPatcherService::patchArray',
        'PlaceholderPatcherServiceInterface::patchArray',
    ];

    /**
     * methods that still take or give a loose array
     *
     * @var list<string>
     */
    private const LOOSE = [];

    public function testPublicMethodsTakeAndGiveNoLooseArrays(): void
    {
        $found = [];
        foreach ($this->classes() as $class) {
            if (\in_array($class, self::CONTRACT, true) || is_subclass_of($class, Entity::class) || $this->isSharedSetup($class)) {
                continue;
            }
            foreach ($this->looseArrays($class) as $method) {
                if (!\in_array($method, self::BORDER, true)) {
                    $found[] = $method;
                }
            }
        }
        sort($found);

        static::assertSame(self::LOOSE, $found, "public methods with loose arrays:\n" . implode("\n", $found));
    }

    public function testTheSearchFindsALooseArray(): void
    {
        $class = new class {
            /**
             * @param list<string> $ids
             *
             * @return list<int>
             */
            public function allowed(array $ids): array
            {
                return [\count($ids)];
            }

            /**
             * @param array<string, int> $map
             *
             * @return array<string, int>
             */
            public function map(array $map): array
            {
                return $map;
            }
        };

        $found = $this->looseArrays($class::class);

        static::assertCount(1, $found);
        static::assertStringEndsWith('::map', $found[0]);
    }

    /**
     * the methods of a class whose array parameters or return are not a flat list of strings, ints or floats
     *
     * @param class-string $class
     *
     * @return list<string>
     */
    private function looseArrays(string $class): array
    {
        $reflection = new \ReflectionClass($class);
        $found = [];
        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class || $this->isPrescribed($method)) {
                continue;
            }
            $doc = (string) $method->getDocComment() . $this->interfaceDoc($method);
            $loose = false;
            foreach ($method->getParameters() as $parameter) {
                if ($this->isArrayType($parameter->getType()) && preg_match('/@param\s+list<(?:string|int|float)>\|?(?:null)?\s+\$' . $parameter->getName() . '\b/', $doc) !== 1) {
                    $loose = true;
                }
            }
            if ($this->isArrayType($method->getReturnType()) && preg_match('/@return\s+list<(?:string|int|float)>/', $doc) !== 1) {
                $loose = true;
            }
            if ($loose) {
                $found[] = $reflection->getShortName() . '::' . $method->getName();
            }
        }

        return $found;
    }

    /**
     * the setup every plugin shares: its processors take the data its data holders give
     */
    private function isSharedSetup(string $class): bool
    {
        foreach (['Processor', 'Helper', 'DataHolder'] as $folder) {
            if (str_starts_with($class, 'Dvsn\\DemoshopFoundation\\Setup\\' . $folder . '\\')) {
                return true;
            }
        }

        return false;
    }

    /**
     * the docblock of the same method in an interface of the plugin, where the implementation repeats none
     */
    private function interfaceDoc(\ReflectionMethod $method): string
    {
        $doc = '';
        foreach ($method->getDeclaringClass()->getInterfaces() as $interface) {
            if ($interface->hasMethod($method->getName())) {
                $doc .= (string) $interface->getMethod($method->getName())->getDocComment();
            }
        }

        return $doc;
    }

    /**
     * a method whose signature comes from a parent or an interface outside the plugin
     */
    private function isPrescribed(\ReflectionMethod $method): bool
    {
        $class = $method->getDeclaringClass();
        $parents = array_merge($class->getInterfaceNames(), $class->getParentClass() !== false ? [$class->getParentClass()->getName()] : []);
        foreach ($parents as $parent) {
            if (!str_starts_with($parent, 'Dvsn\\') && method_exists($parent, $method->getName())) {
                return true;
            }
        }

        return false;
    }

    private function isArrayType(?\ReflectionType $type): bool
    {
        return $type instanceof \ReflectionNamedType && $type->getName() === 'array';
    }

    /**
     * every class and interface under src outside of migrations and resources
     *
     * @return list<class-string>
     */
    private function classes(): array
    {
        $source = \dirname(__DIR__, 2) . '/src';
        $classes = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $relative = substr($file->getPathname(), \strlen($source) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(?:Resources|Migration)/#', $relative) === 1 || str_ends_with($relative, 'Trait.php')) {
                continue;
            }
            $class = 'Dvsn\\DemoshopFoundation\\' . str_replace('/', '\\', substr($relative, 0, -4));
            if (class_exists($class) || interface_exists($class)) {
                $classes[] = $class;
            }
        }
        sort($classes);

        return $classes;
    }
}
