<?php

namespace apt\craftvimeo\controllers;

use Craft;
use craft\web\Controller;
use craft\web\Response;
use yii\web\NotFoundHttpException;

use apt\craftvimeo\CraftVimeo;

/**
 * @author    Thomas Sømoen
 * @package   AssetDownloadModule
 * @since     1.0.0
 */
class DefaultController extends Controller
{

    // Protected Properties
    // =========================================================================

    /**
     * @var    bool|array Allows anonymous access to this controller's actions.
     *         The actions must be in 'kebab-case'
     * @access protected
     */
    protected array|bool|int $allowAnonymous = ['track'];

    // Public Methods
    // =========================================================================

    /**
     * @return mixed
     */
    public function actionTrack($uri)
    {

        $track = CraftVimeo::getInstance()->vimeo->getTrack($uri);

        return $track;
    }
}
