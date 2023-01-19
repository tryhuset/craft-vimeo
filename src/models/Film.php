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
     * @var array
     */
    public $files = [];

    /**
     * @var array
     */
    public $textTracks = [];

    /**
     * @var string
     */
    public $defaultLocale = null;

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

    /**
     * @inheritdoc
     */
    public function __toString(): string
    {
        return $this->title;
    }

    /**
     * validateArray
     *
     * @param  mixed $attribute
     * @return void
     */
    public function validateArray($attribute): void
    {
        if (!is_array($this->$attribute)) {
            $this->addError($attribute, Craft::t('craft-vimeo', '{attribute} must be an array', ['attribute' => Craft::t('craft-vimeo', $attribute)]));
        }
    }

    /**
     * setRequired
     *
     * @param  mixed $fields
     * @return void
     */
    public function setRequired($fields): void
    {
        $this->required = array_merge($this->required, $fields);
    }

    /**
     * Checks if film has a direct file of a given quality.
     *
     * @param  mixed $quality one of the quality keys used by Vimeo
     * @param  mixed $order deterimines the sort order of the files
     * @return bool
     */
    public function hasDirectFile($quality, $order = 'small'): bool
    {
        $file = $this->getDirectFile($quality, $order);
        return !empty($file);
    }

    /**
     * Return a direct file of a given quality if it exists.
     *
     * @param  string $quality one of the quality keys used by Vimeo
     * @param  string $order deterimines the sort order of the files
     * @return string
     */
    public function getDirectFile(string $quality, string $order = 'small'): ?string
    {
        $result = null;

        usort($this->files, function($a, $b) use ($order) {
            if ($a['size'] === $b['size']) {
                return 0;
            }

            if ($order === 'small') {
                return ($a['size'] < $b['size']) ? -1 : 1;
            }

            return ($a['size'] > $b['size']) ? -1 : 1;
        });

        foreach ($this->files as $file) {
            if ($file['quality'] === $quality) {
                $result = $file;
                break;
            }
        }
        if (isset($result['link'])) {
            return $result['link'];
        }

        return null;
    }

    /**
     * Return the aspect ratio of the film.
     *
     * @return float
     */
    public function getRatio(): float
    {
        if ($this->width > 0) {
            return ($this->height / $this->width);
        }
        return 9 / 16;
    }

    /**
     * Returns a list of text tracks
     *
     * @return array
     */
    public function getTextTracks(): array
    {
        if (!count($this->textTracks)) {
            return [];
        }

        $defaultLocale = $this->defaultLocale;

        $activeTracks = array_filter($this->textTracks, function ($track) {
            return $track['active'];
        });

        $tracks = array_map(function ($track) use ($defaultLocale) {
            $label = $track['display_language'];
            $label = str_replace('Norwegian Nynorsk', 'Nynorsk', $label);
            $label = str_replace('Norwegian Bokmål', 'Bokmål', $label);
            $language = $track['language'];

            if (($pos = strpos($language, '-')) !== false) {
                $language = substr($language, 0, $pos);
            }

            return [
                'label' => $label,
                'kind' => $track['type'],
                'srcLang' => $language,
                'src' => '/craft-vimeo/track?uri=' . $track['uri'],
                'default' => ($language === $defaultLocale),
            ];
        }, $activeTracks);

        return array_values($tracks);
    }


    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        $rules = [
            [['title', 'url', 'title'], 'string'],
            [['width', 'height', 'duration'], 'number'],
            ['code', 'string', 'min' => 8, 'max' => 9],
            [['images', 'user', 'files', 'textTracks'], 'validateArray'],
        ];

        if ($this->required['title'] && !empty($this->url)) {
            $rules = array_merge($rules, [
                ['title', 'required', 'message' => Craft::t('craft-vimeo', 'Title cannot be blank.')],
            ]);
        }
        if ($this->required['description'] && !empty($this->url)) {
            $rules = array_merge($rules, [
                ['description', 'required', 'message' => Craft::t('craft-vimeo', 'Description cannot be blank.')],
            ]);
        }
        return $rules;
    }
}
