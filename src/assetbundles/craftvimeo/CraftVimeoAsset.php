<?php
/**
 * Craft Vimeo plugin for Craft CMS 3.x
 *
 * Add vimeo field
 *
 * @link      https://apt.no/
 * @copyright Copyright (c) 2019 Thomas Sømoen
 */

namespace apt\craftvimeo\assetbundles\craftvimeo;

use Craft;
use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class CraftVimeoAsset extends AssetBundle
{
    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->sourcePath = "@apt/craftvimeo/assetbundles/craftvimeo/dist";

        $this->depends = [
            CpAsset::class,
        ];

        $this->js = [
            'js/CraftVimeo.js',
        ];

        $this->css = [
            'css/CraftVimeo.css',
        ];

        parent::init();
    }
}
