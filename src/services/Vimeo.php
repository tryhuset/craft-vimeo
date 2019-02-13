<?php
/**
 * Craft Vimeo plugin for Craft CMS 3.x
 *
 * Add vimeo field
 *
 * @link      https://apt.no/
 * @copyright Copyright (c) 2019 Thomas Sømoen
 */

namespace apt\craftvimeo\services;

use apt\craftvimeo\CraftVimeo;
use apt\craftvimeo\models\Film;
use GuzzleHttp\Client;

use Craft;
use craft\base\Component;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class Vimeo extends Component
{
    // Private Methods
    // =========================================================================
    private static function cleanIt($value=null)
    {
        return str_replace(["."], '', trim($value));
    }


    // Public Methods
    // =========================================================================

    public static function parseUrl($param='')
    {
        $param = trim($param);
        if (empty($param)) {
            return;
        }

        // ren videokode
        if(strlen($param) == 9) {
            return self::cleanIt($param);
        }

        $param = str_replace(['http://','https://', 'www.', '//'], '', $param);


        // normal vimeo url: vimeo.com/299818113
        if (strpos($param, 'vimeo.com/')===0) {
            if (preg_match('/vimeo\.com\/(?:clip:)?(\d+)/', $param, $match)) {
                return $match[1];
            }
        }
        return null;
    }


    /*
     * @return mixed
     */
    public function get($post, $required = [])
    {
        $prev = $post['prev'];
        unset($post['prev']);

        if (array_key_exists('title', $post) && empty($post['title'])) {
            unset($post['title']);
        }

        if (array_key_exists('description', $post) && empty($post['description'])) {
            unset($post['description']);
        }

        if (array_key_exists('thumbnails', $post) && !empty($post['thumbnails'])) {
            $post['thumbnails'] = json_decode($post['thumbnails'], true);
        }

        if (!array_key_exists('url', $post)) {
            $film = new Film();
            // $film->setRequired($required);
            $film->validate();
            return $film;
        }

        if (array_key_exists('url', $post) && empty($post['url'])) {
            return null;
        }

        if (!empty($prev) && $prev == $post['url']) {

            // if (array_key_exists('title', $post)) {
            //     $post['title'] = $this->cleanTitle($post['title']);
            // }
            //
            // if (array_key_exists('description', $post)) {
            //     $post['description'] = $this->cleanDescription($post['description']);
            // }

            $film = new Film($post);
            // $youtube->setRequired($required);
            return $film;
        }

        $code = $this->parseUrl($post['url']);

        $film = new Film($post);
        // $film->setRequired($required);

        if (strlen($code) !== 9) {
            $film->addError('url', Craft::t('craft-youtube', 'Invalid Youtube url.'));
            return $film;
        }

        $film->code = $code;
        $settings = CraftVimeo::getInstance()->settings;
        dd($settings);
        exit;
    }
}
