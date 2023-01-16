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
use yii\db\Schema;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class Vimeo extends Field
{
    // Public Properties
    // =========================================================================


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
    public $title = true;

    /**
     * @var boolean
     */
    public $description = true;

    /**
     * @var boolean
     */
    public $defaultLocale = null;


    // Public Methods
    // =========================================================================

    public function __construct($config = [])
    {
        $useApi = CraftVimeo::getInstance()->settings->getUseApi();
        if ($useApi) {
            if (isset($config['title'])) {
                $config['title'] = (bool) $config['title'];
            }
            if (isset($config['description'])) {
                $config['description'] = (bool) $config['description'];
            }
        } else {
            $config['title'] = false;
            $config['description'] = false;
        }


        parent::__construct($config);
    }


    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            ['title', 'boolean'],
            ['description', 'boolean'],
            [['title', 'description'], 'default', 'value' => false],
            ['defaultLocale', 'string'],
            [['defaultLocale'], 'default', 'value' => null],
        ];
    }

    public function getElementValidationRules(): array
    {
        return ['validateVimeoData'];
    }

    /**
     * Validates the Vimeo data.
     *
     * @param ElementInterface $element
     */
    public function validateVimeoData(ElementInterface $element)
    {
        /** @var Element $element */
        $model = $element->getFieldValue($this->handle);
        $errors = $model->getErrors();
        $model->validate();
        foreach ($errors as $attribute => $error) {
            foreach ($error as $message) {
                $model->addError($attribute, Craft::t('craft-vimeo', $message));
            }
        }

        if ($model->hasErrors()) {
            $element->addModelErrors($model, 'vimeo');
        }
    }



    /**
     * @inheritdoc
     */
    public function getContentColumnType(): string
    {
        return Schema::TYPE_TEXT;
    }

    /**
     * @inheritdoc
     */
    public function normalizeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        if ($value instanceof Film) {
            return $value;
        }

        $model = new Film();
        $model->defaultLocale = $this->defaultLocale;
        $model->setRequired([
            'title' => $this->title,
            'description' => $this->description,
        ]);

        if (empty($value)) {
            return $model;
        }

        if (is_array($value)) {
            if (empty($value['url'])) {
                return $model;
            }

            $refresh = $value['refresh'] ?? '';

            if (isset($value['prev']) && $value['url'] === $value['prev'] && $refresh !== '1') {
                $model = CraftVimeo::getInstance()->vimeo->get($value, [
                    'title' => $this->title,
                    'description' => $this->description,
                    'defaultLocale' => $this->defaultLocale,
                ]);
            } else {
                $model = CraftVimeo::getInstance()->vimeo->get([
                    'prev' => $value['prev'] ?? '',
                    'refresh' => $refresh,
                    'url' => $value['url'] ?? '',
                ], [
                    'title' => $this->title,
                    'description' => $this->description,
                    'defaultLocale' => $this->defaultLocale,
                ]);
            }
        } else {
            $json = json_decode($value, true);
            unset($json['__model__']);
            $model = new Film($json);
        }
        $model->setRequired([
            'title' => $this->title,
            'description' => $this->description,
        ]);

        $model->defaultLocale = $this->defaultLocale;

        return $model;
    }

    /**
     * @inheritdoc
     */
    public function serializeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        if ($value instanceof Film) {
            $value = $value->toArray();
        }
        return parent::serializeValue($value, $element);
    }

    /**
     * @inheritdoc
     */
    public function getSettingsHtml(): null|string
    {
        $cpLanguage = Craft::$app->language;

        $locales = array_map(function ($locale) use ($cpLanguage) {
            $label = $locale->getDisplayName($cpLanguage);

            return [
                'label' => ucfirst($label),
                'value' => $locale->getLanguageID(),
            ];
        }, Craft::$app->i18n->getAllLocales());

        // Render the settings template
        return Craft::$app->getView()->renderTemplate(
            'craft-vimeo/_components/fields/Vimeo_settings',
            [
                'useApi' => CraftVimeo::getInstance()->settings->getUseApi(),
                'locales' => $locales,
                'field' => $this,
            ]
        );
    }

    /**
     * @inheritdoc
     */
    public function getInputHtml(mixed $value, ?ElementInterface $element = null): string
    {
        // Register our asset bundle
        Craft::$app->getView()->registerAssetBundle(VimeoFieldAsset::class);

        // Get our id and namespace
        $id = Craft::$app->getView()->formatInputId($this->handle);
        $namespacedId = Craft::$app->getView()->namespaceInputId($id);
        $useApi = CraftVimeo::getInstance()->settings->getUseApi();

        // Render the input template
        return Craft::$app->getView()->renderTemplate(
            'craft-vimeo/_components/fields/Vimeo_input',
            [
                // 'prev' => $this->prev,
                'name' => $this->handle,
                'value' => $value,
                'field' => $this,
                'id' => $id,
                'useApi' => $useApi,
                'namespacedId' => $namespacedId,
                'required' => [
                    'title' => $this->title,
                    'description' => $this->description,
                ],
            ]
        );
    }
}
