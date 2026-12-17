/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// a demo shop gets its extensions with the deployment: no card offers to install, switch off, remove or update one
import './sw-extension-card-base.scss';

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
