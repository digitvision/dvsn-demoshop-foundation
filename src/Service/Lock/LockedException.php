<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lock;

use Dvsn\DemoshopFoundation\Service\Defaults\DemoAdministrator;
use Shopware\Core\Framework\HttpException;
use Symfony\Component\HttpFoundation\Response;

/**
 * the answer of the admin API when a visitor of a demo shop tries what the demo shop keeps
 */
class LockedException extends HttpException
{
    public const ROUTE = 'DVSN_DEMOSHOP_FOUNDATION__LOCKED_ROUTE';

    public const SETTINGS = 'DVSN_DEMOSHOP_FOUNDATION__LOCKED_SETTINGS';

    public const ADMINISTRATOR = 'DVSN_DEMOSHOP_FOUNDATION__LOCKED_ADMINISTRATOR';

    public const NESTED_WRITE = 'DVSN_DEMOSHOP_FOUNDATION__LOCKED_NESTED_WRITE';

    public static function route(): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::ROUTE,
            'This action is not available in a demo shop.',
        );
    }

    /**
     * @param list<string> $keys
     */
    public static function settings(array $keys): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::SETTINGS,
            'These settings stay as they are in a demo shop: {{ keys }}',
            ['keys' => implode(', ', $keys)],
        );
    }

    public static function administrator(): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::ADMINISTRATOR,
            'The login name, password, email address and access of the user "{{ username }}" stay as they are in a '
                . 'demo shop, and the user stays.',
            ['username' => DemoAdministrator::USERNAME],
        );
    }

    public static function nestedWrite(): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::NESTED_WRITE,
            'In a demo shop this route saves no nested data, only the fields of the record itself.',
        );
    }
}
