{**
 * m4p_lostcart
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="panel" id="m4p-lostcart-panel"
  data-cron-url="{$cron_link|escape:'html':'UTF-8'}"
  data-test-url="{$test_link|escape:'html':'UTF-8'}"
  data-token="{$token|escape:'html':'UTF-8'}"
  data-msg-test-sent="{l s='Test messages were sent.' d='Modules.M4plostcart.Admin'}"
  data-msg-no-email="{l s='Enter at least one e-mail address.' d='Modules.M4plostcart.Admin'}"
  data-msg-failed="{l s='The request failed.' d='Modules.M4plostcart.Admin'}">
  <h3><i class="icon-info-circle"></i> {l s='Sending' d='Modules.M4plostcart.Admin'}</h3>
  <div class="alert alert-warning">
    {l s='Reminders are sent by a cron job. Without cron, use the Send reminders now button at least once a day.' d='Modules.M4plostcart.Admin'}
  </div>
  <p>{l s='Reminders, every 10 minutes:' d='Modules.M4plostcart.Admin'}</p>
  <pre>*/10 * * * * curl -s "{$cron_link|escape:'html':'UTF-8'}"</pre>
  <p>{l s='Removal of the discount codes this module created more than 7 days ago, once a day:' d='Modules.M4plostcart.Admin'}</p>
  <pre>0 0 * * * curl -s "{$cron_link_delete|escape:'html':'UTF-8'}"</pre>

  <div id="m4p-lostcart-run" class="text-center" style="padding: 20px 0;">
    <button type="button" id="m4p-lostcart-run-btn" class="btn btn-primary">{l s='Send reminders now' d='Modules.M4plostcart.Admin'}</button>
  </div>

  <div id="m4p-lostcart-test">
    <div class="form-group row">
      <label class="control-label col-lg-3" for="m4p-lostcart-emails">{l s='Test e-mail addresses' d='Modules.M4plostcart.Admin'}</label>
      <div class="col-lg-4">
        <textarea id="m4p-lostcart-emails" class="form-control" rows="3">{$test_email|escape:'html':'UTF-8'}</textarea>
        <p class="help-block">{l s='One address per line. Every enabled rule sends one test message to each address.' d='Modules.M4plostcart.Admin'}</p>
      </div>
    </div>
    <div class="text-center" style="padding: 10px 0;">
      <button type="button" id="m4p-lostcart-test-btn" class="btn btn-default">{l s='Save and send test messages' d='Modules.M4plostcart.Admin'}</button>
    </div>
  </div>
  <div id="m4p-lostcart-result"></div>

  <ul>
    <li><a href="{$url_report|escape:'html':'UTF-8'}">{l s='Sent e-mails' d='Modules.M4plostcart.Admin'}</a></li>
    <li><a href="{$url_report_cron|escape:'html':'UTF-8'}">{l s='Cron runs' d='Modules.M4plostcart.Admin'}</a></li>
  </ul>
</div>

<form method="post" class="form-horizontal">
  <div class="panel">
    <div class="panel-heading"><i class="icon-cog"></i> {l s='Settings' d='Modules.M4plostcart.Admin'}</div>
    <div class="form-group">
      <label class="control-label col-lg-3" for="m4p-lostcart-install-time">{l s='Remind carts created since' d='Modules.M4plostcart.Admin'}</label>
      <div class="col-lg-4">
        <input type="date" id="m4p-lostcart-install-time" name="M4P_LOSTCART_INSTALL_TIME" class="form-control" value="{$install_time|escape:'html':'UTF-8'}">
      </div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Only customers with marketing consent' d='Modules.M4plostcart.Admin'}</label>
      <div class="col-lg-4">
        <span class="switch prestashop-switch fixed-width-lg">
          <input id="m4p_lc_consent_on" name="M4P_LOSTCART_CONSENT" value="1" type="radio"{if $consent == 1} checked="checked"{/if}>
          <label for="m4p_lc_consent_on">{l s='Yes' d='Modules.M4plostcart.Admin'}</label>
          <input id="m4p_lc_consent_off" name="M4P_LOSTCART_CONSENT" value="0" type="radio"{if $consent == 0} checked="checked"{/if}>
          <label for="m4p_lc_consent_off">{l s='No' d='Modules.M4plostcart.Admin'}</label>
          <a class="slide-button btn"></a>
        </span>
        <p class="help-block">{l s='Reminders go only to customers subscribed to the newsletter or opted in to partner offers.' d='Modules.M4plostcart.Admin'}</p>
      </div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Allow combining with other discounts' d='Modules.M4plostcart.Admin'}</label>
      <div class="col-lg-4">
        <span class="switch prestashop-switch fixed-width-lg">
          <input id="m4p_lc_combine_on" name="M4P_LOSTCART_CONNECT_SALES" value="1" type="radio"{if $connect_sales == 1} checked="checked"{/if}>
          <label for="m4p_lc_combine_on">{l s='Yes' d='Modules.M4plostcart.Admin'}</label>
          <input id="m4p_lc_combine_off" name="M4P_LOSTCART_CONNECT_SALES" value="0" type="radio"{if $connect_sales == 0} checked="checked"{/if}>
          <label for="m4p_lc_combine_off">{l s='No' d='Modules.M4plostcart.Admin'}</label>
          <a class="slide-button btn"></a>
        </span>
      </div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Limit the discount to one category' d='Modules.M4plostcart.Admin'}</label>
      <div class="col-lg-4">
        <span class="switch prestashop-switch fixed-width-lg">
          <input id="m4p_lc_category_on" name="PHLOSTCART_CATEGORY_ACTIVE" value="1" type="radio"{if $category_active == 1} checked="checked"{/if}>
          <label for="m4p_lc_category_on">{l s='Yes' d='Modules.M4plostcart.Admin'}</label>
          <input id="m4p_lc_category_off" name="PHLOSTCART_CATEGORY_ACTIVE" value="0" type="radio"{if $category_active == 0} checked="checked"{/if}>
          <label for="m4p_lc_category_off">{l s='No' d='Modules.M4plostcart.Admin'}</label>
          <a class="slide-button btn"></a>
        </span>
      </div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Category' d='Modules.M4plostcart.Admin'}</label>
      <div class="col-lg-4">{$helper_category nofilter}</div>
    </div>
    <div class="panel-footer">
      <button class="btn btn-default pull-right" type="submit" value="1" name="submitSaveSettings"><i class="process-icon-save"></i> {l s='Save' d='Modules.M4plostcart.Admin'}</button>
    </div>
  </div>
</form>

<div class="panel">
  <h3>{l s='Customers who received a reminder' d='Modules.M4plostcart.Admin'}</h3>
  <table class="table">
    <thead>
      <tr>
        <th>{l s='First name' d='Modules.M4plostcart.Admin'}</th>
        <th>{l s='Last name' d='Modules.M4plostcart.Admin'}</th>
        <th>{l s='E-mail' d='Modules.M4plostcart.Admin'}</th>
      </tr>
    </thead>
    <tbody>
      {foreach from=$customers item=customer}
        <tr>
          <td>{$customer.firstname|default:'-'|escape:'html':'UTF-8'}</td>
          <td>{$customer.lastname|default:'-'|escape:'html':'UTF-8'}</td>
          <td>{$customer.email|default:'-'|escape:'html':'UTF-8'}</td>
        </tr>
      {foreachelse}
        <tr><td colspan="3" class="text-center">{l s='No data' d='Modules.M4plostcart.Admin'}</td></tr>
      {/foreach}
    </tbody>
  </table>
</div>

<div class="panel">
  <h3>{l s='Products in reminded carts' d='Modules.M4plostcart.Admin'}</h3>
  <table class="table">
    <thead>
      <tr>
        <th>{l s='Name' d='Modules.M4plostcart.Admin'}</th>
        <th>{l s='Average quantity' d='Modules.M4plostcart.Admin'}</th>
        <th>{l s='Last left in a cart' d='Modules.M4plostcart.Admin'}</th>
      </tr>
    </thead>
    <tbody>
      {foreach from=$products item=product}
        <tr>
          <td>{$product.name|default:'-'|escape:'html':'UTF-8'}</td>
          <td>{$product.avg_count|default:'-'|escape:'html':'UTF-8'}</td>
          <td>{$product.last_drop|default:'-'|escape:'html':'UTF-8'}</td>
        </tr>
      {foreachelse}
        <tr><td colspan="3" class="text-center">{l s='No data' d='Modules.M4plostcart.Admin'}</td></tr>
      {/foreach}
    </tbody>
  </table>
</div>
