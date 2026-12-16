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
 * what a random customer is made of: common german names, cities, streets and mail providers
 */
class CustomerNames
{
    /**
     * the keys of the salutations of shopware
     */
    public const SALUTATIONS = ['mr', 'mrs'];

    /**
     * first names by salutation
     */
    public const FIRST_NAMES = [
        'mr' => ['Wolfgang', 'Michael', 'Werner', 'Klaus', 'Thomas', 'Jürgen', 'Andreas', 'Dieter', 'Frank', 'Bernd', 'Uwe'],
        'mrs' => ['Maria', 'Monika', 'Petra', 'Helga', 'Brigitte', 'Andrea', 'Claudia', 'Anna', 'Heike', 'Ulrike', 'Kerstin'],
    ];

    public const LAST_NAMES = ['Müller', 'Schmidt', 'Schneider', 'Fischer', 'Weber', 'Meyer', 'Wagner', 'Becker', 'Schulz', 'Hoffmann'];

    public const CITIES = ['Berlin', 'Hamburg', 'München', 'Köln', 'Frankfurt', 'Stuttgart', 'Düsseldorf', 'Leipzig', 'Dortmund', 'Essen', 'Bremen', 'Hannover'];

    public const STREETS = ['Hauptstraße', 'Schulstraße', 'Gartenstraße', 'Dorfstraße', 'Bahnhofstraße', 'Bergstraße', 'Birkenweg', 'Lindenstraße', 'Kirchstraße', 'Waldstraße'];

    public const EMAIL_PROVIDERS = ['gmx.de', 'gmail.com', 'mail.de', 'web.de', 'telekom.de', 'freenet.de', 'yahoo.com', 'outlook.com'];

    /**
     * how the letters of german names are written in an email address
     */
    public const EMAIL_LETTERS = ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'];

    /**
     * the iso code of the country of every address
     */
    public const COUNTRY = 'DE';
}
