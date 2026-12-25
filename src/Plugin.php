<?php

namespace deckflag\chat;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\TemplateEvent;
use craft\helpers\FileHelper;
use craft\helpers\StringHelper;
use craft\web\Request;
use craft\web\View;
use deckflag\chat\controllers\SetupController;
use deckflag\chat\models\Settings;
use yii\base\Event;

/**
 * Adds the Deckflag live chat to every page of the site.
 *
 * @method Settings getSettings()
 */
class Plugin extends BasePlugin
{
    public const ORIGIN = 'https://deckflag.com';

    /** @inheritdoc */
    public bool $hasCpSettings = true;

    /** @inheritdoc */
    public function init(): void
    {
        parent::init();

        Event::on(View::class, View::EVENT_BEFORE_RENDER_PAGE_TEMPLATE, function(TemplateEvent $event) {
            // Craft picks the content type the same way. A feed can have a <body> too, and a script would break it.
            $type = FileHelper::getMimeTypeByExtension(StringHelper::removeRight($event->template, '.twig'));

            if ($event->templateMode === View::TEMPLATE_MODE_SITE && str_contains($type ?? 'text/html', 'html')) {
                $this->_addChat();
            }
        });
    }

    private function _addChat(): void
    {
        $key = $this->getSettings()->getKeyFor(Craft::$app->getSites()->getCurrentSite());
        $request = Craft::$app->getRequest();

        // Authors don't need the chat while they preview an entry.
        if ($key === null || ($request instanceof Request && $request->getIsPreview())) {
            return;
        }

        Craft::$app->getView()->registerJsFile(self::ORIGIN . '/embed.js', ['data-site' => $key, 'async' => true]);
    }

    /** @inheritdoc */
    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    /** @inheritdoc */
    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('deckflag/settings', [
            'settings' => $this->getSettings(),
            'origin' => self::ORIGIN,
            'setupUrl' => SetupController::startUrl(),
            'canReturn' => SetupController::canReturn(),
            'canChange' => Craft::$app->getConfig()->getGeneral()->allowAdminChanges,
        ]);
    }
}
