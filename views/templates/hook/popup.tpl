{**
 * Flaveo Popup
 *
 * @author    Loris Pinna <https://lorispinna.com>
 * @copyright Loris Pinna
 *}
{foreach from=$flaveo_popups item=popup}
  <dialog
    class="flaveo-popup flaveo-popup--{$popup.layout|escape:'html':'UTF-8'}{if !$popup.image} flaveo-popup--no-image{/if}"
    id="flaveo-popup-{$popup.id|intval}"
    {if $popup.title}aria-labelledby="flaveo-popup-{$popup.id|intval}-title"{else}aria-label="{l s='Information' d='Modules.Flaveopopup.Shop'}"{/if}
    style="--fpp-width: {$popup.max_width|intval}px; --fpp-bg: {$popup.bg_color|escape:'html':'UTF-8'}; --fpp-color: {$popup.text_color|escape:'html':'UTF-8'}; --fpp-btn-bg: {$popup.button_bg|escape:'html':'UTF-8'}; --fpp-btn-color: {$popup.button_color|escape:'html':'UTF-8'};"
    data-trigger="{$popup.trigger|escape:'html':'UTF-8'}"
    data-trigger-value="{$popup.trigger_value|intval}"
    data-devices="{$popup.devices|escape:'html':'UTF-8'}"
    data-cookie="{$popup.cookie|escape:'html':'UTF-8'}"
    data-cookie-days="{$popup.cookie_days|intval}"
  >
    <div class="flaveo-popup__inner">
      <button type="button" class="flaveo-popup__close" aria-label="{l s='Fermer' d='Modules.Flaveopopup.Shop'}">&times;</button>

      {if $popup.image}
        <div class="flaveo-popup__media">
          {if $popup.link}<a href="{$popup.link|escape:'html':'UTF-8'}" class="flaveo-popup__cta" tabindex="-1">{/if}
            <img data-src="{$popup.image|escape:'html':'UTF-8'}" alt="{$popup.title|escape:'html':'UTF-8'}" decoding="async">
          {if $popup.link}</a>{/if}
        </div>
      {/if}

      {if $popup.title || $popup.content || ($popup.button_label && $popup.link)}
        <div class="flaveo-popup__body">
          {if $popup.title}
            <h2 class="flaveo-popup__title" id="flaveo-popup-{$popup.id|intval}-title">{$popup.title|escape:'html':'UTF-8'}</h2>
          {/if}
          {if $popup.content}
            <div class="flaveo-popup__content">{$popup.content nofilter}</div>
          {/if}
          {if $popup.button_label && $popup.link}
            <a href="{$popup.link|escape:'html':'UTF-8'}" class="flaveo-popup__button flaveo-popup__cta">{$popup.button_label|escape:'html':'UTF-8'}</a>
          {/if}
        </div>
      {/if}
    </div>
  </dialog>
{/foreach}
