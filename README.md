# Kirby Consent

A consent banner for [Kirby](https://getkirby.com) 6. Analytics and other scripts load only after the visitor agrees.

- **Loads nothing before consent:** scripts are listed in the config and added to the page only after "Agree".
- **Edited in the Panel:** texts per language, privacy link (a page or an external URL) and position.
- **Fits the site:** inherits the site's font and colours; adapt it per site with CSS variables.
- **Visitors can change their mind:** a button, e.g. in the footer, reopens the banner. Declining after agreeing reloads the page without the scripts.
- **Consent check in the Panel:** lists every request to other domains before and after consent.
- **Works with static caching:** the banner is part of every page's HTML, and a small script decides whether to show it.

## Why

Under Art. 5(3) of the ePrivacy Directive (§ 25 TDDDG in Germany), reading information from a visitor's device needs consent unless it's strictly necessary. This includes scripts that make the browser send details such as screen size or language, even without cookies (EDPB Guidelines 2/2023). Server logs don't need consent: the server receives them with every request anyway.

## Installation

```bash
composer require slothiestudio/kirby-consent
```

The plugin is installed in `site/plugins/kirby-consent`.

## Setup

**1. Config** (`site/config/config.php`): list the scripts and turn the banner on. Each script is the list of attributes for one `<script>` tag.

```php
return [
    'slothiestudio.consent.scripts' => [
        [
            'src' => 'https://cloud.umami.is/script.js',
            'defer' => true,
            'data-website-id' => '…',
        ],
    ],
    'slothiestudio.consent.active' => true,
];
```

To turn it on for one domain only, set `active` in a [domain config](https://getkirby.com/docs/guide/configuration#multi-environment-setup) such as `config.example.com.php`.

**2. Panel tab** (`site/blueprints/site.yml`):

```yaml
tabs:
  # …
  consent: consent/tab
```

Fill in the tab: text, both buttons and the footer link are required. Until they are filled in there's no banner, and none of the scripts load.

**3. Snippets:** the banner goes right at the start of `<body>` (after a skip link, if you have one), so keyboard users reach it first. The settings button goes wherever it fits, e.g. in the footer:

```php
<!-- at the start of <body> -->
<?php snippet('consent/banner') ?>

<!-- e.g. in the footer: a button that reopens the banner -->
<?php snippet('consent/settings') ?>
```

Both snippets accept extra classes: `consent/banner` takes `class`, `titleClass` and `buttonClass`, and `consent/settings` takes `class`. Pass `'css' => false` to `consent/banner` to leave out the plugin's stylesheet and style it entirely yourself.

## Styling

By default the banner uses the browser's page colours (`Canvas` and `CanvasText`) and inherits the site's font. Set these variables in your own CSS to fit it into the site:

```css
.consent-banner {
  --consent-bg: #1f193d;
  --consent-color: #fffff7;
  --consent-radius: 20px;
}
```

| Variable                                                    | Default                  |                                     |
| ----------------------------------------------------------- | ------------------------ | ----------------------------------- |
| `--consent-bg`                                              | `Canvas`                 | Background                          |
| `--consent-color`                                           | `CanvasText`             | Text colour                         |
| `--consent-font`                                            | `inherit`                | Font shorthand                      |
| `--consent-padding`                                         | `1.5rem`                 |                                     |
| `--consent-radius`                                          | `0.5rem`                 | Corners, except in the bar position |
| `--consent-shadow`                                          | soft shadow              |                                     |
| `--consent-width`                                           | `28rem`                  | Width when floating                 |
| `--consent-offset`                                          | `1.5rem`                 | Distance from the screen edges      |
| `--consent-z`                                               | `1000`                   | z-index                             |
| `--consent-gap`                                             | `0.75rem`                | Below the title                     |
| `--consent-title-font`, `--consent-title-weight`            | `inherit`, `600`         | Title                               |
| `--consent-actions-gap`                                     | `1.5rem`                 | Above the buttons                   |
| `--consent-button-gap`                                      | `0.5rem`                 | Between the buttons                 |
| `--consent-button-padding`                                  | `0.5rem 1rem`            |                                     |
| `--consent-button-border`                                   | `1px solid currentColor` |                                     |
| `--consent-button-radius`                                   | `999px`                  |                                     |
| `--consent-button-bg`, `--consent-button-color`             | `transparent`, `inherit` |                                     |
| `--consent-button-hover-bg`, `--consent-button-hover-color` | same as above            |                                     |
| `--consent-button-font`                                     | `inherit`                |                                     |
| `--consent-bar-gap`, `--consent-bar-padding`                | `3rem`                   | Bar position                        |

### Accessibility

While the banner shows, the page reserves its height at the bottom (`scroll-padding-bottom`), and an element that gets keyboard focus behind the banner is scrolled clear of it. Fixed elements can't scroll: lift them with `--consent-space`, the banner's height, set on `<html>` while it shows:

```css
.my-fixed-button {
  bottom: calc(1rem + var(--consent-space, 0px));
}
```

The plugin's CSS sits in the `components` layer with `:where()` selectors, so any CSS of your own wins, Tailwind utilities included. For deeper changes, target the classes: `.consent-banner`, `.consent-banner__body`, `.consent-banner__title`, `.consent-banner__text`, `.consent-banner__actions`, `.consent-banner__button` and `.consent-settings`. The position is in `data-position` (`bottom-left`, `bottom-center`, `bottom-right`, `bar`). On screens narrower than 64rem the banner is always full width at the bottom.

Both buttons look the same on purpose: declining must be as easy as agreeing.

## JavaScript

`document` fires `consent:change` when a stored choice is applied on page load, and on every change:

```js
document.addEventListener("consent:change", (event) => {
  if (event.detail.granted) {
    // …
  }
});
```

## Consent check

**Consent check** in the Panel menu loads a page twice in a hidden frame: as a first-time visitor without a choice, and as one who agreed. It lists the requests that go to other domains. Before consent, that list should be empty.

It records what loads in the first few seconds. Anything that loads only on scroll or click is missed.

## Development

```bash
npm install
npm run dev        # Panel view with live reload
npm run build      # builds index.js (Panel) and assets/consent.js (site)
npm run typecheck
```

The built files are committed, so installing the plugin needs no build step.

## License

[MIT](LICENSE)
