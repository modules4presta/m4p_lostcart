{**
 * m4p_lostcart
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{if !empty($form_errors)}
  <div class="alert alert-danger">
    <ul class="list-unstyled">
      {foreach from=$form_errors item='message'}
        <li>{$message|escape:'htmlall':'UTF-8'}</li>
      {/foreach}
    </ul>
  </div>
{/if}
{if !empty($form_successes)}
  <div class="alert alert-success">
    <ul class="list-unstyled">
      {foreach from=$form_successes item='message'}
        <li>{$message|escape:'htmlall':'UTF-8'}</li>
      {/foreach}
    </ul>
  </div>
{/if}
