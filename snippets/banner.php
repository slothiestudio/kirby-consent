<?php
/**
 * Consent banner. Pages may be cached as static HTML, so the banner is always
 * in the markup and assets/consent.js decides whether to show it.
 *
 * Texts and position come from the site's Panel tab (consent/tab). The look
 * comes from assets/consent.css: adapt it per site with its CSS variables, or
 * pass extra classes.
 *
 * @var Kirby\Cms\App $kirby
 * @var Kirby\Cms\Site $site
 * @var string|null $class Extra classes for the banner
 * @var string|null $titleClass Extra classes for the title
 * @var string|null $buttonClass Extra classes for both buttons, which look the same on purpose
 * @var bool|null $css Load the plugin's stylesheet (default true)
 */
if (! $site->consentReady()) {
    return;
}

$extra = fn (string $base, ?string $classes) => trim($base . ' ' . ($classes ?? ''));
$label = fn (string $key) => $site->content()->get('consent_' . $key)->esc();

$position = $site->consent_position()->or('bottom-left')->value();
$privacyUrl = $site->consent_privacy()->toUrl();
$privacyExternal = $privacyUrl && ! $site->consent_privacy()->toPage();
$plugin = $kirby->plugin('slothiestudio/consent');
?>

<?php if ($css ?? true): ?>
<link rel="stylesheet" href="<?= $plugin->asset('consent.css')->url() ?>">
<?php endif ?>
<aside id="consent-banner" class="<?= esc($extra('consent-banner', $class ?? null)) ?>" data-position="<?= esc($position) ?>" hidden<?= $site->consent_title()->isNotEmpty() ? ' aria-labelledby="consent-title"' : '' ?>>
  <div class="consent-banner__body">
    <?php if ($site->consent_title()->isNotEmpty()): ?>
      <p id="consent-title" class="<?= esc($extra('consent-banner__title', $titleClass ?? null)) ?>"><?= $label('title') ?></p>
    <?php endif ?>
    <p class="consent-banner__text">
      <?= $site->consent_text()->kirbytextinline() ?>
      <?php if ($privacyUrl && $site->consent_more()->isNotEmpty()): ?>
        <a href="<?= esc($privacyUrl) ?>"<?= $privacyExternal ? ' target="_blank" rel="noopener"' : '' ?>><?= $label('more') ?></a>
      <?php endif ?>
    </p>
  </div>
  <div class="consent-banner__actions">
    <button type="button" data-consent="denied" class="<?= esc($extra('consent-banner__button', $buttonClass ?? null)) ?>"><?= $label('deny') ?></button>
    <button type="button" data-consent="granted" class="<?= esc($extra('consent-banner__button', $buttonClass ?? null)) ?>"><?= $label('grant') ?></button>
  </div>
</aside>
<script type="application/json" id="consent-scripts"><?= json_encode(option('slothiestudio.consent.scripts'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>
<script type="module" src="<?= $plugin->asset('consent.js')->url() ?>"></script>
