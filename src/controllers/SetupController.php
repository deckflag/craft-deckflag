<?php

namespace deckflag\chat\controllers;

use Craft;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use deckflag\chat\Plugin;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * Takes the admin to the setup and back: they return with the key of their site, and the chat is on.
 *
 * @property Plugin $module
 */
class SetupController extends Controller
{
    private const PURPOSE = 'deckflag-setup';
    /** A team is not always gathered in a day. */
    private const TIME_LIMIT = 7 * 86400;

    /**
     * Returns whether the setup can bring the admin back with a key.
     *
     * A development copy doesn't know the address of the live site, and Deckflag returns people only to the address they set up.
     */
    public static function canReturn(): bool
    {
        $config = Craft::$app->getConfig()->getGeneral();

        return $config->allowAdminChanges && !$config->devMode && self::_host(self::_siteUrl()) === self::_host(UrlHelper::cpUrl());
    }

    /**
     * Returns the address where the setup starts.
     */
    public static function startUrl(): string
    {
        // Tells Deckflag which plugin people come from.
        $params = ['ref' => 'craft'];

        if (!Craft::$app->getConfig()->getGeneral()->devMode) {
            $params['url'] = self::_siteUrl();
        }

        if (self::canReturn()) {
            // Signed, so that nobody can switch the site to their own key with a crafted link.
            $state = implode('|', [self::PURPOSE, Craft::$app->getUser()->getId(), time() + self::TIME_LIMIT]);
            $params['return'] = UrlHelper::actionUrl('deckflag/setup/finish', [
                'state' => Craft::$app->getSecurity()->hashData($state),
            ]);
        }

        return Plugin::ORIGIN . '/start?' . http_build_query($params);
    }

    private static function _siteUrl(): string
    {
        return (string)Craft::$app->getSites()->getPrimarySite()->getBaseUrl();
    }

    private static function _host(string $url): string
    {
        $parts = parse_url($url) ?: [];

        return preg_replace('/^www\./', '', $parts['host'] ?? '') . ':' . ($parts['port'] ?? '');
    }

    /**
     * Saves the key and turns the chat on.
     */
    public function actionFinish(): Response
    {
        $this->requireCpRequest();
        $this->requireAdmin();

        $state = Craft::$app->getSecurity()->validateData($this->request->getRequiredQueryParam('state'));
        [$purpose, $userId, $expires] = array_pad(explode('|', (string)$state), 3, '');

        if ($purpose !== self::PURPOSE || (int)$userId !== Craft::$app->getUser()->getId() || (int)$expires < time()) {
            throw new BadRequestHttpException(Craft::t('deckflag', 'This link has expired. Copy the site key from your Deckflag dashboard and paste it into the plugin settings.'));
        }

        $page = UrlHelper::cpUrl('settings/plugins/deckflag');
        $settings = $this->module->getSettings()->toArray();

        // The way back only connects a site. It never replaces a key that is already there, so a used link changes nothing.
        if ($settings['siteKey'] !== '') {
            $this->setFailFlash(Craft::t('deckflag', 'This site already has a key, so nothing was changed.'));

            return $this->redirect($page);
        }

        $settings['enabled'] = true;
        $settings['siteKey'] = $this->request->getRequiredQueryParam('site_key');

        if (Craft::$app->getPlugins()->savePluginSettings($this->module, $settings)) {
            $this->setSuccessFlash(Craft::t('deckflag', 'The chat code is on your site.'));
        } else {
            $this->setFailFlash(Craft::t('deckflag', 'The key wasn’t saved. Copy it from your Deckflag dashboard and paste it here.'));
        }

        return $this->redirect($page);
    }
}
