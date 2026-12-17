<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Lock;

use Shopware\Core\Framework\Uuid\Uuid;

class ContentLockTest extends AdminApiTestCase
{
    public function testNoVisitorWritesTheStartPage(): void
    {
        $element = (string) $this->value('SELECT LOWER(HEX(id)) FROM dvsn_demoshop_foundation_home_element ORDER BY position LIMIT 1');
        $payload = ['translatablePayload' => ['content' => '<script>window.probe = 1</script>']];

        static::assertNotSame('', $element);
        static::assertSame(403, $this->api('PATCH', '/api/dvsn-demoshop-foundation-home-element/' . $element, $payload)->getStatusCode());
        static::assertSame(403, $this->api('POST', '/api/dvsn-demoshop-foundation-home-element', ['position' => 99, 'type' => 'content', 'payload' => []] + $payload)->getStatusCode());
        static::assertSame(403, $this->api('POST', '/api/_action/sync', [[
            'action' => 'upsert',
            'entity' => 'dvsn_demoshop_foundation_home_element',
            'payload' => [['id' => $element] + $payload],
        ]])->getStatusCode());
        static::assertSame(403, $this->api('DELETE', '/api/dvsn-demoshop-foundation-home-element/' . $element)->getStatusCode());

        static::assertSame('0', (string) $this->value("SELECT COUNT(*) FROM dvsn_demoshop_foundation_home_element_translation WHERE translatable_payload LIKE '%window.probe%'"));
    }

    public function testTheSeedScriptsStillWriteTheStartPage(): void
    {
        $this->connection()->beginTransaction();

        $this->baseService()->createHomeElementAlert('Probe', 'Probe', 99, 'info');

        static::assertSame('1', (string) $this->value('SELECT COUNT(*) FROM dvsn_demoshop_foundation_home_element WHERE position = 99'));
        $this->connection()->rollBack();
    }

    public function testTheServerFetchesNoAddressOfItsOwnNetwork(): void
    {
        $media = Uuid::randomHex();
        $this->assertDone($this->api('POST', '/api/media', ['id' => $media]));

        foreach (['http://127.0.0.1:8000/admin', 'http://localhost:8000/', 'http://169.254.169.254/latest/meta-data/'] as $url) {
            $response = $this->api('POST', '/api/_action/media/' . $media . '/upload?extension=jpg&fileName=probe-' . Uuid::randomHex(), ['url' => $url]);

            static::assertSame(400, $response->getStatusCode(), $url);
            static::assertStringContainsString('CONTENT__MEDIA_ILLEGAL_URL', (string) $response->getBody(), $url);
        }
        static::assertTrue($this->container()->getParameter('shopware.media.enable_url_validation'));

        $this->assertDone($this->api('DELETE', '/api/media/' . $media));
    }
}
