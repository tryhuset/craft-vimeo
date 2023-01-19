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
use craft\helpers\App;
use craft\base\Model;

/**
 * @author    Thomas Sømoen
 * @package   CraftVimeo
 * @since     1.0.0
 */
class Settings extends Model
{
    // Public Properties
    // =========================================================================

    public $useApi = false;

    /**
     * @var string
     */
    public $clientId = '';

    /**
     * @var string
     */
    public $clientSecret = '';

    /**
     * @var string
     */
    public $accessToken = '';

    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function rules() : array
    {
        if ($this->useApi) {
            return [
                [['useApi'], 'boolean'],
                [['clientId', 'clientSecret', 'accessToken'], 'string'],
                [['clientId', 'clientSecret', 'accessToken'], 'required'],
                [['clientId', 'clientSecret', 'accessToken'], 'default', 'value' => ''],
                [['useApi'], 'default', 'value' => false],
            ];
        }
        return [
            [['useApi'], 'boolean'],
            [['clientId', 'clientSecret', 'accessToken'], 'string'],
            [['clientId', 'clientSecret', 'accessToken'], 'default', 'value' => ''],
            [['useApi'], 'default', 'value' => false],
        ];
    }

    /**
     * Checks if the plugin is set to use the Vimeo api.
     *
     * @return bool
     */
    public function getUseApi(): bool
    {
        $value = App::parseEnv($this->useApi);
        return boolval($value);
    }

    /**
     * @return string the parsed client id (e.g. 'XXXXXXXXXXX')
     */
    public function getClientId(): string
    {
        return App::parseEnv($this->clientId);
    }

    /**
     * @return string the parsed client secret (e.g. 'XXXXXXXXXXX')
     */
    public function getClientSecret(): string
    {
        return App::parseEnv($this->clientSecret);
    }

    /**
     * @return string the parsed access token (e.g. 'XXXXXXXXXXX')
     */
    public function getAccessToken(): string
    {
        return App::parseEnv($this->accessToken);
    }
}
