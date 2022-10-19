<?php
/**
 * Craft Vimeo plugin for Craft CMS 3.x
 *
 * Add vimeo field
 *
 * @link      https://apt.no/
 * @copyright Copyright (c) 2019 Thomas Sømoen
 */

namespace apt\craftvimeo\twigextensions;

use apt\craftvimeo\CraftVimeo;
use apt\craftvimeo\models\Film;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigTest;

use Craft;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class CraftVimeoTwigExtension extends AbstractExtension
{
    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return 'CraftVimeo';
    }

    /**
     * @inheritdoc
     */
    public function getFilters()
    {
        return [
            new TwigFilter('vimeo_duration', [$this, 'formatDuration']),
            new TwigFilter('vimeoThumb', [$this, 'thumb'], ['is_safe' => ['html']]),
            new TwigFilter('vimeoPosterSrcSet', [$this, 'srcSet']),
            new TwigFilter('vimeoPosterSrc', [$this, 'src']),
        ];
    }

    /**
     * @inheritdoc
     */
    public function getFunctions()
    {
        return [
            // new \Twig_SimpleFunction('someFunction', [$this, 'someInternalFunction']),
        ];
    }

    /**
     * @param null $text
     *
     * @return string
     */
    public function formatDuration($duration)
    {
        return CraftVimeo::getInstance()->vimeo->formatDuration($duration);
    }

    /**
     * @param null $text
     *
     * @return string
     */
    public function src(Film $vimeo = null)
    {
        if (!$vimeo instanceof Film) {
            return '';
        }


        if (count($vimeo->images) === 0) {
            return false;
        }

        usort($vimeo->images, function ($a, $b) {
            if ($a['width'] == $b['width']) {
                return 0;
            }
            return ($a['width'] < $b['width']) ? -1 : 1;
        });

        $firstImage = array_shift($vimeo->images);

        if (!$firstImage) {
            return null;
        }

        return $firstImage['url'];
    }

    /**
     * @param null $text
     *
     * @return string
     */
    public function srcSet(Film $vimeo = null)
    {
        if (!$vimeo instanceof Film) {
            return '';
        }

        if (count($vimeo->images) === 0) {
            return false;
        }

        usort($vimeo->images, function($a, $b) {
            if ($a['width'] == $b['width']) {
                return 0;
            }
            return ($a['width'] < $b['width']) ? -1 : 1;
        });

        $srcSet = array_map(function($image) {
            return "{$image['url']} {$image['width']}w";
        }, $vimeo->images);

        return implode(', ', $srcSet);
    }

    /**
     * @param null $text
     *
     * @return string
     */
    public function thumb(Film $vimeo = null, $options = [])
    {
        if (!$vimeo instanceof Film) {
            return '';
        }

        if (count($vimeo->images) === 0) {
            return '';
        }

        $settings = array_merge([
            'alt' => '',
        ], $options);

        $props = array_map(function($key, $value) {
            return "{$key}=\"{$value}\"";
        }, array_keys($settings), $settings);

        $props = implode(' ', $props);

        return '<img src="'.$this->src($vimeo).'" srcset="'.$this->srcSet($vimeo).'" '. $props.' />';
    }
}
