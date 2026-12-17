/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// the configuration of a locked extension stays empty, also when called by its address
import { LOCKED_EXTENSIONS } from '../../../../locked-extensions';
import template from './sw-extension-config.html.twig';

const { Component } = Shopware;

Component.override('sw-extension-config', {
    template,

    computed: {
        dvsnLocked() {
            return LOCKED_EXTENSIONS.includes(this.namespace);
        },
    },
});
