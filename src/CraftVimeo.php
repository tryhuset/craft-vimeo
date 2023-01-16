<?php
/**
 * Craft Vimeo plugin for Craft CMS 3.x
 *
 * Add vimeo field
 *
 * @link      https://apt.no/
 * @copyright Copyright (c) 2019 Thomas Sømoen
 */

namespace apt\craftvimeo;

use apt\craftvimeo\services\Vimeo as VimeoService;
use apt\craftvimeo\variables\CraftVimeoVariable;
use apt\craftvimeo\twigextensions\CraftVimeoTwigExtension;
use apt\craftvimeo\models\Settings;
use apt\craftvimeo\fields\Vimeo as VimeoField;

use Craft;
use craft\base\Plugin;
use craft\services\Plugins;
use craft\events\PluginEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterCacheOptionsEvent;
use craft\services\Fields;
use craft\web\UrlManager;
use craft\web\twig\variables\CraftVariable;
use craft\events\RegisterComponentTypesEvent;
use craft\utilities\ClearCaches;

use yii\base\Event;

/**
 * Class CraftVimeo
 *
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 *
 * @property  VimeoService $vimeo
 */
class CraftVimeo extends Plugin
{
    public bool $hasCpSettings = true;

    /**
     * Static property that is an instance of this plugin class so that it can be accessed via
     * Twig::$plugin
     *
     * @var Imgixer
     */
    public static $plugin;

    // Public Properties
    // =========================================================================

    /**
     * To execute your plugin’s migrations, you’ll need to increase its schema version.
     *
     * @var string
     */
    public string $schemaVersion = '1.0.0';

    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();
        self::$plugin = $this;

        Craft::$app->view->registerTwigExtension(new CraftVimeoTwigExtension());

        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            function (RegisterComponentTypesEvent $event) {
                $event->types[] = VimeoField::class;
            }
        );

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            function (Event $event) {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('craftVimeo', CraftVimeoVariable::class);
            }
        );

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_SITE_URL_RULES,
            function (RegisterUrlRulesEvent $event) {
                $event->rules['craft-vimeo/track'] = 'craft-vimeo/default/track';
            }
        );

        if (Craft::$app->getRequest()->getIsCpRequest()) {
            Event::on(
                ClearCaches::class,
                ClearCaches::EVENT_REGISTER_CACHE_OPTIONS,
                function (RegisterCacheOptionsEvent $event) {
                    $event->options[] = [
                        'key' => 'craft-vimeo',
                        'label' => Craft::t('craft-vimeo', 'Vimeo cache'),
                        'action' => [CraftVimeo::$plugin->vimeo, 'clearAllCache'],
                    ];
                }
            );
        }


        Event::on(
            Plugins::class,
            Plugins::EVENT_AFTER_INSTALL_PLUGIN,
            function (PluginEvent $event) {
                if ($event->plugin === $this) {
                }
            }
        );

        Craft::info(
            Craft::t(
                'craft-vimeo',
                '{name} plugin loaded',
                ['name' => $this->name]
            ),
            __METHOD__
        );
    }

    // Protected Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    protected function createSettingsModel(): ?Settings
    {
        return new Settings();
    }

    /**
     * @inheritdoc
     */
    protected function settingsHtml(): string
    {
        return Craft::$app->view->renderTemplate(
            'craft-vimeo/settings',
            [
                'settings' => $this->getSettings()
            ]
        );
    }
}
