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

use Craft;
use craft\base\Component;
use Vimeo\Vimeo as VimeoClient;
use LitEmoji\LitEmoji;
use yii\caching\TagDependency;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class Vimeo extends Component
{
    static protected $cacheKey = 'apt_vimeo';
    static protected $cacheTag = 'apt_vimeo_tag';

    // Private Methods
    // =========================================================================
    private static function cleanIt($value=null): string
    {
        return str_replace(["."], '', trim($value));
    }

    protected function cleanTitle($title) : string
    {
        $title = LitEmoji::encodeShortcode($title);
        $title = strip_tags($title);

        return $title;
    }

    protected function cleanDescription($description) : string
    {
        $description = strip_tags($description);
        $description = LitEmoji::encodeShortcode($description);

        return $description;
    }


    // Public Methods
    // =========================================================================

    public static function parseUrl($param=''): ?string
    {
        $param = trim($param);
        if (empty($param)) {
            return null;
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

        // direct vimeo url: player.vimeo.com/video/299818113
        if (strpos($param, 'player.vimeo.com/video/')===0) {
            if (preg_match('/vimeo\.com\/video\/(?:clip:)?(\d+)/', $param, $match)) {
                return $match[1];
            }
        }

        // direct vimeo url external: player.vimeo.com/external/299818113
        if (strpos($param, 'player.vimeo.com/external/')===0) {
            if (preg_match('/vimeo\.com\/external\/(?:clip:)?(\d+)/', $param, $match)) {
                return $match[1];
            }
        }

        return null;
    }

    /**
     * Clear all caches
     */
    public function clearAllCache(): void
    {
        TagDependency::invalidate(Craft::$app->cache, [self::$cacheTag]);
    }

    protected function getFilmFromBody($props, $body): Film
    {
        if ($body) {
            foreach ($body as $key => $value) {
                if (in_array($key, ['description', 'duration', 'width', 'height'])) {
                    $props[$key] = $value;
                } else {
                    if ($key === 'name') {
                        $props['title'] = $value;
                    }
                    if ($key === 'description') {
                        $props['description'] = $value;
                    }
                    if ($key === 'pictures') {
                        $props['images'] = [];
                        if (isset($value['sizes'])) {
                            $props['images'] = array_map(function($size) {
                                return [
                                    'url' => $size['link'],
                                    'width' => $size['width'],
                                    'height' => $size['height'],
                                ];
                            }, $value['sizes']);
                        }
                    }

                    if ($key === 'files') {
                        $props['files'] = $value;
                    }

                    if ($key === 'user') {
                        $props['user'] = [
                            'url' => $value['link'],
                            'location' => $value['location'],
                            'name' => $value['name'],
                        ];
                    }
                }
            }
        }
        return new Film($props);
    }

    protected function getFilmFromMatch($props, $match): Film
    {
        $props['images'] = [];
        foreach ($match as $key => $value) {
            if (in_array($key, ['title', 'description', 'duration', 'width', 'height'])) {
                $props[$key] = $value;
            } else if(in_array($key, ['thumbnail_small', 'thumbnail_medium', 'thumbnail_large'])){
                if (preg_match('/_(\d+)x(\d+)\.(\D{3})$/', $value, $matches)) {
                    $props['images'][] = [
                        'url' => $value,
                        'width' => intval($matches[1]),
                        'height' => intval($matches[2]),
                    ];
                } else if(preg_match('/_(\d+)\.(\D{3})$/', $value, $matches)) {
                    $props['images'][] = [
                        'url' => $value,
                        'width' => intval($matches[1]),
                    ];
                }
            }
        }
        return new Film($props);
    }

    public function getVimeoClient(): VimeoClient
    {
        $clientId = CraftVimeo::getInstance()->settings->getClientId();
        $clientSecret = CraftVimeo::getInstance()->settings->getClientSecret();
        $accessToken = CraftVimeo::getInstance()->settings->getAccessToken();
        return new VimeoClient($clientId, $clientSecret, $accessToken);
    }


    /*
     * @return mixed
     */
    public function get($post, $required = []): Film
    {
        $prev = $post['prev'];
        unset($post['prev']);

        $refresh = $post['refresh'] == '1';
        unset($post['refresh']);

        if (array_key_exists('title', $post) && empty($post['title'])) {
            unset($post['title']);
        }

        if (array_key_exists('description', $post) && empty($post['description'])) {
            unset($post['description']);
        }

        if (array_key_exists('images', $post) && !empty($post['images'])) {
            $post['images'] = json_decode($post['images'], true);
        }

        if (array_key_exists('user', $post) && !empty($post['user'])) {
            $post['user'] = json_decode($post['user'], true);
        }

        if (array_key_exists('files', $post) && !empty($post['files'])) {
            $post['files'] = json_decode($post['files'], true);
        }

        if (!array_key_exists('url', $post)) {
            $film = new Film();
            $film->setRequired($required);
            $film->validate();
            return $film;
        }

        if (array_key_exists('url', $post) && empty($post['url'])) {
            $film = new Film();
            $film->setRequired($required);
            $film->validate();
            return $film;
        }

        if (!empty($prev) && $prev == $post['url'] && !empty($post['code'])) {
            if (array_key_exists('title', $post)) {
                $post['title'] = $this->cleanTitle($post['title']);
            }

            if (array_key_exists('description', $post)) {
                $post['description'] = $this->cleanDescription($post['description']);
            }

            $film = new Film($post);
            $film->setRequired($required);
            return $film;
        }

        $code = $this->parseUrl($post['url']);

        $film = new Film($post);

        $film->setRequired($required);

        if (strlen($code) !== 9 && strlen($code) !== 8) {
            $film->addError('url', Craft::t('craft-vimeo', 'Invalid Vimeo url.'));
            return $film;
        }

        $cacheKey = self::$cacheKey."{$code}";

        if ($refresh) {
            TagDependency::invalidate(Craft::$app->cache, [$cacheKey]);
        }

        $body = Craft::$app->cache->get($cacheKey);
        if ($body) {
            $film = $this->getFilmFromBody([
                'url' => $post['url'],
                'code' =>  $code,
            ], $body['body']);

            $film->textTracks = $body['textTracks'];
            return $film;
        }


        try {
            $film->code = $code;
            $useApi = CraftVimeo::getInstance()->settings->getUseApi();

            $props = [
                'url' => $post['url'],
                'code' =>  $code,
            ];

            if ($useApi) {
                $client = $this->getVimeoClient();

                $response = $client->request("/videos/{$code}", [], 'GET');


                if ($response['status'] !== 200) {
                    if (isset($response['body']) && isset($response['body']['error']) && !empty($response['body']['error'])) {
                        $film->addError('url', Craft::t('craft-vimeo', $response['body']['error']));
                    } else {
                        $film->addError('url', Craft::t('craft-vimeo', 'Vimeo movie "{code}" doesn\'t exist', [ 'code' => $code ]));
                    }
                    return $film;
                }

                if (isset($response['body'])) {
                    $film = $this->getFilmFromBody($props, $response['body']);

                    $film->textTracks = $this->getTexttracks($code);

                    // invalidate all cached tracks
                    foreach ($film->textTracks as $track) {
                        $cacheKeyUri = self::$cacheKey . "getTrack{$track['uri']}";
                        TagDependency::invalidate(Craft::$app->cache, [$cacheKeyUri]);
                    }

                    $cacheValues = [
                        'body' => $response['body'],
                        'textTracks' => $film->textTracks,
                    ];

                    Craft::$app->cache->set($cacheKey, $cacheValues, 600, new TagDependency(['tags' => [self::$cacheTag, $cacheKey]]));

                    return $film;
                }
            } else {
                try {
                    $content = file_get_contents("https://vimeo.com/api/v2/video/$code.php");
                    $matches = unserialize($content);
                    $match = array_shift($matches);
                    if ($match) {
                        return $this->getFilmFromMatch($props, $match);
                    }
                } catch (\Exception $e) {
                }
            }

            return new Film($props);
        } catch (\Exception $e) {
            $film->addError('url', Craft::t('craft-vimeo', 'An error occurred fetching the vimeo movie'));
        }
        return $film;
    }

    public function getTexttracks($code): array
    {
        $tracks = [];

        try {
            $client = $this->getVimeoClient();
            $response = $client->request("/videos/{$code}/texttracks", [], 'GET');

            if ($response['status'] !== 200) {
                return [];
            }

            if (isset($response['body'])) {
                if (isset($response['body']['data'])) {
                    $tracks = $response['body']['data'];
                }
            }
        } catch (\Throwable $th) {
        }

        return $tracks;
    }

    public function getTrack($uri): string
    {
        $cacheKey = self::$cacheKey . "getTrack{$uri}";
        $useApi = CraftVimeo::getInstance()->settings->getUseApi();

        $content = Craft::$app->cache->get($cacheKey);

        if ($content) {
            return $content;
        }

        if ($useApi) {
            $useApi = CraftVimeo::getInstance()->settings->getUseApi();
            $client = $this->getVimeoClient();

            $response = $client->request($uri, [], 'GET');

            if (isset($response['body']) ?? isset($response['body']['link'])) {
                $expires = $response['body']['link_expires_time'];
                $cacheDuration = $expires - time() - 20;

                $content = @file_get_contents($response['body']['link']);

                Craft::$app->cache->set($cacheKey, $content, $cacheDuration, new TagDependency(['tags' => [self::$cacheTag, $cacheKey]]));
                return $content;
            }

            return '';
        }

        return '';
    }


    /*
     * @return STRING
     */
     public function formatDuration($seconds): string
     {
         try {
             $dtF = new \DateTime('@0');
             $dtT = new \DateTime("@$seconds");
             $interval = $dtF->diff($dtT);

             $duration = str_pad($interval->i, 2, '0', STR_PAD_LEFT).':'.str_pad($interval->s, 2, '0', STR_PAD_LEFT);
             if ($interval->h > 0) {
                 $duration = str_pad($interval->h, 2, '0', STR_PAD_LEFT).':'.$duration;
             }
             if ($interval->d > 0) {
                 $duration = str_pad($interval->d, 2, '0', STR_PAD_LEFT).':'.$duration;
             }
             if ($interval->m > 0) {
                 $duration = str_pad($interval->m, 2, '0', STR_PAD_LEFT).':'.$duration;
             }
             if ($interval->y > 0) {
                 $duration = str_pad($interval->y, 2, '0', STR_PAD_LEFT).':'.$duration;
             }
             return $duration;
         } catch (\Exception $e) {
         }
         return $seconds;
     }

}
