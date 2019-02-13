<?php
/**
 * Craft Vimeo plugin for Craft CMS 3.x
 *
 * Add vimeo field
 *
 * @link      https://apt.no/
 * @copyright Copyright (c) 2019 Thomas Sømoen
 */

namespace apt\craftvimeo\fields;

use apt\craftvimeo\CraftVimeo;
use apt\craftvimeo\assetbundles\vimeofield\VimeoFieldAsset;
use apt\craftvimeo\models\Film;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\helpers\Db;
use yii\db\Schema;
use craft\helpers\Json;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class Vimeo extends Field
{
    // Public Properties
    // =========================================================================

    /**
     * @var string
     */
     private $prev = '';


    // Static Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public static function displayName(): string
    {
        return Craft::t('craft-vimeo', 'Vimeo');
    }

    // Public Properties
    // =========================================================================

    /**
     * @var boolean
     */
    // public $title = true;

    /**
     * @var boolean
     */
    // public $description = true;


    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    // public function rules()
    // {
    //     $rules = parent::rules();
    //     $rules = array_merge($rules, [
    //         ['someAttribute', 'string'],
    //         ['someAttribute', 'default', 'value' => 'Some Default'],
    //     ]);
    //     return $rules;
    // }

    /**
     * @inheritdoc
     */
    public function getContentColumnType(): string
    {
        return Schema::TYPE_STRING;
    }

    /**
     * @inheritdoc
     */
    public function normalizeValue($value, ElementInterface $element = null)
    {
        $model = new Film();
        // $model->setRequired([
        //     'title' => $this->title,
        //     'description' => $this->description,
        // ]);

        if (empty($value)) {
            return $model;
        }

        if (is_array($value)) {
            if (empty($value['url'])) {
                return null;
            }
            if (isset($value['prev']) && $value['url'] === $value['prev']) {
                $model = CraftVimeo::getInstance()->vimeo->get($value, [
                    // 'title' => $this->title,
                    // 'description' => $this->description,
                ]);
            } else {
                $model = CraftVimeo::getInstance()->vimeo->get([
                    'prev' => $this->prev,
                    'url' => $value['url'],
                ], [
                    // 'title' => $this->title,
                    // 'description' => $this->description,
                ]);
            }
            $this->prev = $value['url'];
        } else {
            $json = json_decode($value, true);
            unset($json['__model__']);
            $model = new Film($json);
            $this->prev = $json['url'];
        }
        // $model->setRequired([
        //     'title' => $this->title,
        //     'description' => $this->description,
        // ]);

        return $model;
    }

    /**
     * @inheritdoc
     */
    public function serializeValue($value, ElementInterface $element = null)
    {
        return parent::serializeValue($value, $element);
    }

    /**
     * @inheritdoc
     */
    public function getSettingsHtml()
    {
        // Render the settings template
        return Craft::$app->getView()->renderTemplate(
            'craft-vimeo/_components/fields/Vimeo_settings',
            [
                'field' => $this,
            ]
        );
    }

    /**
     * @inheritdoc
     */
    public function getInputHtml($value, ElementInterface $element = null): string
    {
        // Register our asset bundle
        Craft::$app->getView()->registerAssetBundle(VimeoFieldAsset::class);

        // Get our id and namespace
        $id = Craft::$app->getView()->formatInputId($this->handle);
        $namespacedId = Craft::$app->getView()->namespaceInputId($id);

        // Variables to pass down to our field JavaScript to let it namespace properly
        $jsonVars = [
            'id' => $id,
            'name' => $this->handle,
            'namespace' => $namespacedId,
            'prefix' => Craft::$app->getView()->namespaceInputId(''),
            ];
        $jsonVars = Json::encode($jsonVars);
        Craft::$app->getView()->registerJs("$('#{$namespacedId}-field').CraftVimeoVimeo(" . $jsonVars . ");");

        // Render the input template
        return Craft::$app->getView()->renderTemplate(
            'craft-vimeo/_components/fields/Vimeo_input',
            [
                'name' => $this->handle,
                'value' => $value,
                'field' => $this,
                'id' => $id,
                'namespacedId' => $namespacedId,
            ]
        );
    }
}
