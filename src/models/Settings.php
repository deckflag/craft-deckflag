<?php

namespace deckflag\chat\models;

use Craft;
use craft\base\Model;
use craft\helpers\App;
use craft\models\Site;

/**
 * Plugin settings. They live in the project config, and `config/deckflag.php` can override any of them.
 */
class Settings extends Model
{
    private const KEY = 'st_[a-z0-9]{20}';

    /** @var bool Whether visitors see the chat */
    public bool $enabled = true;

    /** @var string Site key, or the name of an environment variable that holds it */
    public string $siteKey = '';

    /** @var array<string,string> Keys of the sites that have an address of their own, indexed by site UIDs */
    public array $siteKeys = [];

    /**
     * Returns the key to show on the given site, or `null` if there should be no chat.
     */
    public function getKeyFor(Site $site): ?string
    {
        $key = self::_resolve(($this->siteKeys[$site->uid] ?? '') ?: $this->siteKey);

        return $this->enabled && $key !== null && self::_isKey($key) ? $key : null;
    }

    /**
     * Returns whether the key comes from an environment variable that isn't set here.
     */
    public function getIsWaitingForEnv(): bool
    {
        return $this->siteKey !== '' && self::_resolve($this->siteKey) === null;
    }

    /**
     * @inheritdoc
     * @return array<array<mixed>>
     */
    protected function defineRules(): array
    {
        return [
            ['siteKey', 'filter', 'filter' => self::_clean(...)],
            ['siteKeys', 'filter', 'filter' => fn(array $keys) => array_filter(array_map(self::_clean(...), $keys))],
            ['siteKey', fn() => $this->_check('siteKey', $this->siteKey)],
            ['siteKeys', function() {
                foreach ($this->siteKeys as $uid => $key) {
                    $this->_check("siteKeys.$uid", $key);
                }
            }],
        ];
    }

    private function _check(string $attribute, string $value): void
    {
        $key = self::_resolve($value);

        // An environment variable may be set only on the live site, so an empty one is fine.
        if ($key !== null && !self::_isKey($key)) {
            $this->addError($attribute, Craft::t('deckflag', 'This isn’t a site key. It’s st_ and 20 lowercase letters or digits.'));
        }
    }

    /**
     * Returns the value itself or, if it names an environment variable, the value of that variable.
     */
    private static function _resolve(string $value): ?string
    {
        $key = (string)App::parseEnv($value);

        return $key === '' ? null : $key;
    }

    private static function _isKey(string $value): bool
    {
        return preg_match('/^' . self::KEY . '$/D', $value) === 1;
    }

    /**
     * People often paste the whole line of code instead of the key.
     */
    private static function _clean(string $value): string
    {
        return preg_match('/\b' . self::KEY . '\b/', $value, $match) ? $match[0] : trim($value);
    }
}
