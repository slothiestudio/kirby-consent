<?php
/**
 * Button that reopens the consent banner, e.g. for the footer. Unstyled by
 * default (looks like the links around it); pass the site's classes.
 *
 * @var Kirby\Cms\Site $site
 * @var string|null $class Extra classes
 */
if (! $site->consentReady()) {
    return;
}
?>
<button type="button" data-consent-open class="<?= esc(trim('consent-settings ' . ($class ?? ''))) ?>"><?= $site->consent_settings()->esc() ?></button>
