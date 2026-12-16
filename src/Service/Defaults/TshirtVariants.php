<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Defaults;

/**
 * the t-shirt of the demo data of shopware gets two more colours, each with a picture, and every variant the picture
 * of its colour
 */
class TshirtVariants
{
    public const PARENT_NUMBER = 'SWDEMO10005';

    /**
     * the demo data bring six variants; with more the colours are there already
     */
    public const DEMO_VARIANT_COUNT = 6;

    /**
     * the pictures under Resources/product-images by colour
     */
    public const PICTURES = [
        'blue' => 't-shirt-blue-600x600.jpg',
        'green' => 't-shirt-green-600x600.jpg',
        'red' => 't-shirt-red-600x600.jpg',
        'white' => 't-shirt-white-600x600.jpg',
        'yellow' => 't-shirt-yellow-600x600.jpg',
    ];

    /**
     * the new options of the colour group
     */
    public const NEW_COLOURS = [
        'yellow' => ['hex' => '#ffbd5d', 'de-DE' => 'Gelb', 'en-GB' => 'Yellow'],
        'green' => ['hex' => '#3cc263', 'de-DE' => 'Grün', 'en-GB' => 'Green'],
    ];

    /**
     * colour values of the demo data and the ones the pictures match
     */
    public const COLOUR_VALUES = [
        '#0000ffff' => '#29b6d1',
        '#ff0000ff' => '#e32527',
        '#ffffffff' => '#ffffff',
    ];

    /**
     * the new variants with their colour and size, none in stock
     */
    public const NEW_VARIANTS = [
        'SWDEMO10005.7' => ['colour' => 'yellow', 'size' => 'XL'],
        'SWDEMO10005.8' => ['colour' => 'yellow', 'size' => 'M'],
        'SWDEMO10005.9' => ['colour' => 'green', 'size' => 'XL'],
        'SWDEMO10005.10' => ['colour' => 'green', 'size' => 'M'],
    ];

    /**
     * the colour of the cover of every variant
     */
    public const COVERS = [
        'SWDEMO10005.1' => 'blue',
        'SWDEMO10005.2' => 'blue',
        'SWDEMO10005.3' => 'red',
        'SWDEMO10005.4' => 'red',
        'SWDEMO10005.5' => 'white',
        'SWDEMO10005.6' => 'white',
        'SWDEMO10005.7' => 'yellow',
        'SWDEMO10005.8' => 'yellow',
        'SWDEMO10005.9' => 'green',
        'SWDEMO10005.10' => 'green',
    ];
}
