# Deckflag for Craft CMS

Adds the [Deckflag](https://deckflag.com) live chat to your site. Visitors write in the chat, and people on your team answer from a Telegram group. Every answer comes from a person.

The plugin is free. The chat is a paid service: $12 a month, or $120 if you pay by the year. One plan covers up to 10 sites and any number of people. The first month is free: you add a card at the end of the setup, and the first payment is taken when the month ends, unless you cancel before it. We don't sell in the United States and its territories yet.

Not affiliated with Craft CMS or Telegram.

## Requirements

Craft CMS 5.4 or later and PHP 8.2 or later.

## Install

Open the **Plugin Store** in the control panel, find **Deckflag** and click **Install**. Or use Composer:

```sh
composer require deckflag/craft-deckflag
php craft plugin/install deckflag
```

## Turn the chat on

Go to **Settings → Plugins → Deckflag** and click **Set up the chat**. Setup takes a few short steps.

- **On a live site** you come back to the plugin at the end, and the chat is on.
- **On a development copy** enter the address of the live site, then copy the site key and paste it into the plugin settings. The key goes to the live site with the rest of your project config.
- **If the control panel has a different address than the site,** you copy and paste the key as well.

The chat is added to every page whose template has a closing `</body>` tag. It appears at the website address from your Deckflag settings and on its subdomains. A copy on your own computer shows it too, on `localhost` or at an address like `….ddev.site`, and what you write there comes to your team's group as a test. It stays out of entry previews.

If you use a static page cache such as Blitz, clear it after you change the settings.

## Different keys

**For environments.** The site key can be an environment variable, for example `$CHAT_SITE_KEY`. Where the variable isn't set, there's no chat. You can also override the settings from `config/deckflag.php`:

```php
<?php

return [
    '*' => ['siteKey' => 'st_YOUR_SITE_KEY'],
    'staging' => ['enabled' => false],
];
```

**For sites.** One key works at one address and on its subdomains. If your Craft install runs sites at different addresses, set up the chat for each address and paste the keys under **Sites with another address**.

## Turn it off or remove it

Switch off **Show the chat** to take the chat off the site and keep the key. To remove the plugin, uninstall it under **Settings → Plugins**. It creates no database tables, and its settings leave the project config with it.

## Privacy

The plugin runs on your server and doesn't contact ours. The link behind **Set up the chat** carries your site's address and the way back to the plugin: [what exactly](https://deckflag.com/privacy#if-you-use-our-plugin-for-craft-cms).

The chat sets no cookies and saves nothing in the browser until a visitor opens it. Then it keeps a random code that finds the conversation again, what has been read and the chat's settings. Your team sees which page a visitor writes from, the site that brought them, their language and whether they're on a phone. The full list is in the [privacy policy](https://deckflag.com/privacy).

If your site sends a Content Security Policy, [allow the chat in it](https://deckflag.com/docs/code#security-policy).

## Help

[Documentation](https://deckflag.com/docs/craft-cms) · [hello@deckflag.com](mailto:hello@deckflag.com)
