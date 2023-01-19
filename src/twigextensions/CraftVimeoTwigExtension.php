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
            new TwigFilter('vimeoThumb', [$this, 'thumb'], ['is_safe' => ['html'], 'deprecated' => true, 'alternative' => 'vimeo_thumb']),
            new TwigFilter('vimeoPosterSrcSet', [$this, 'srcSet'], ['deprecated' => true, 'alternative' => 'vimeo_poster_srcset']),
            new TwigFilter('vimeoPosterSrc', [$this, 'src'], ['deprecated' => true, 'alternative' => 'vimeo_poster_src']),
            new TwigFilter('vimeo_duration', [$this, 'formatDuration']),
            new TwigFilter('vimeo_thumb', [$this, 'thumb'], ['is_safe' => ['html']]),
            new TwigFilter('vimeo_poster_srcset', [$this, 'srcSet']),
            new TwigFilter('vimeo_poster_src', [$this, 'src']),
            new TwigFilter('vimeo_source', [$this, 'vimeoSource']),
            new TwigFilter('vimeo_sources', [$this, 'vimeoSources']),
            new TwigFilter('vimeo_text_tracks', [$this, 'textTracks']),
            new TwigFilter('vimeo_ratio', [$this, 'ratio']),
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
     * Return vimeo film duration as string HH:MM:SS
     *
     * @param  mixed $input
     * @return string HH:MM:SS
     */
    public function formatDuration(Film|string $input): string
    {
        $duration = $input;
        if ($input instanceof Film) {
            $duration = $input->duration;
        }
        return CraftVimeo::getInstance()->vimeo->formatDuration($duration);
    }


    /**
     * Return html image src
     *
     * @param  Film $vimeo
     * @return string
     */
    public function src(Film $vimeo = null): string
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
     * Return html image srcset
     *
     * @param  Film $vimeo
     * @return string
     */
    public function srcSet(Film $vimeo = null): string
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
     * Return image tag with poster from Vimeo
     *
     * @param  Film $vimeo
     * @param  array $options
     * @return string
     */
    public function thumb(Film $vimeo = null, array $options = []): string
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

    /**
     * Return a direct file of a given quality if it exists.
     *
     * @param  Film $vimeo
     * @param  string $quality one of the quality keys used by Vimeo
     * @param  string $order deterimines the sort order of the files
     * @return string
     */
    public function vimeoSource(Film $vimeo, string $quality, string $order = 'small'): string
    {
        return  $vimeo->getDirectFile($quality, $order);
    }

    /**
     * Return array for video sources with size.
     *
     * @param  Film $vimeo
     * @return array
     */
    public function vimeoSources(Film $vimeo): array
    {
        $sources = array_filter($vimeo->files, function ($file) {
            if (!isset($file['width'])) {
                return false;
            }

            return $file['type'] === 'video/mp4';
        });

        $sources = array_map(function ($file) {
            return [
                'src' => $file['link'],
                'width' => $file['width'] ?? null,
                'height' => $file['height'] ?? null,
            ];
        }, $sources);

        usort($sources, function($a, $b) {
            if ($a['width'] == $b['width']) {
                return 0;
            }
            return ($a['width'] < $b['width']) ? -1 : 1;
        });

        return $sources;
    }

    /**
     * Returns a list of text tracks
     *
     * @param  Film $vimeo
     * @return array
     */
    public function textTracks(Film $vimeo) : array
    {
        return $vimeo->getTextTracks();
    }


    /**
     * Return the aspect ratio of the film.
     *
     * @param  Film $vimeo
     * @return float
     */
    public function ratio(Film $vimeo): float
    {
        return $vimeo->getRatio();
    }
}
