<?php
/**
 * Craft Vimeo plugin for Craft CMS 3.x
 *
 * Add vimeo field
 *
 * @link      https://apt.no/
 * @copyright Copyright (c) 2019 Thomas Sømoen
 */

namespace apt\craftvimeo\models;

use apt\craftvimeo\CraftVimeo;

use Craft;
use craft\base\Model;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class Film extends Model
{
    private $required = [
        'title' => true,
        'description' => true,
    ];

    // Public Properties
    // =========================================================================

    /**
     * @var string
     */
    public $url = '';

    /**
     * @var string
     */
    public $code = '';

    /**
     * @var integer
     */
    public $width = 0;

    /**
     * @var integer
     */
    public $height = 0;

    /**
     * @var array
     */
    public $images = [];

    /**
     * @var string
     */
    public $title = '';

    /**
     * @var string
     */
    public $description = '';

    /**
     * @var string
     */
    public $duration = 0;

    /**
     * @var array
     */
    public $user = [];


    // Public Methods
    // =========================================================================

    public function __toString()
    {
        return $this->title;
    }

    public function validateArray($attribute)
    {
        if (!is_array($this->$attribute)) {
            $this->addError($attribute, Craft::t('craft-vimeo', '{attribute} must be an array', ['attribute' => Craft::t('craft-vimeo', $attribute)]));
        }
    }

    public function setRequired($fields)
    {
        $this->required = array_merge($this->required, $fields);
    }


    /**
     * @inheritdoc
     */
    public function rules()
    {
        $rules = [
            [['title', 'url', 'title'], 'string'],
            [['width', 'height', 'duration'], 'number'],
            ['code', 'string', 'min' => 9, 'max' => 9],
            [['images', 'user'], 'validateArray'],
        ];
        if ($this->required['title']) {
            $rules = array_merge($rules, [
                ['title', 'required', 'message' => Craft::t('craft-vimeo', 'Title cannot be blank.')],
            ]);
        }
        if ($this->required['description']) {
            $rules = array_merge($rules, [
                ['description', 'required', 'message' => Craft::t('craft-vimeo', 'Description cannot be blank.')],
            ]);
        }
        return $rules;
    }
}
