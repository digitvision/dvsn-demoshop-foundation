/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

const { Component } = Shopware;

Component.override('sw-extension-card-base', {
    computed: {
        allowDisable() {
            return false;
        },

        isRemovable() {
            return false;
        },

        isUninstallable() {
            return false;
        },

        isUpdateable() {
            return false;
        },
    }
});
