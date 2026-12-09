{* Withdrawal function (HU: elállás a szerződéstől). Variables: see lib/ClientController.php.
   Not $captcha: the theme's header uses that name for WHMCS's own captcha object. *}

{if $errors}
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            {foreach $errors as $error}
                <li>{$error|escape:'html'}</li>
            {/foreach}
        </ul>
    </div>
{/if}

{if $mode == 'client' || $mode == 'guest'}

    <div class="card">
        <div class="card-body">
            <h2 class="card-title h4">{$L.function_label|escape:'html'}</h2>
            <p>{if $mode == 'client'}{$L.intro_client|escape:'html'}{else}{$L.intro_guest|escape:'html'}{/if}</p>
            {if $mode == 'guest'}
                {if $notOwner}
                    <div class="alert alert-info">{$L.not_owner_notice|escape:'html'}</div>
                {else}
                    <p>{$loginHint}</p>
                {/if}
            {/if}
            <p class="text-muted small mb-0">{$L.what_happens|escape:'html'}</p>
        </div>
    </div>

    <form method="post" action="{$formAction|escape:'html'}" id="withdrawalForm" novalidate{if $mode == 'guest' && $withdrawalCaptcha} data-captcha="{$withdrawalCaptchaJson|escape:'html'}"{/if}>
        <input type="hidden" name="{$csrfField|escape:'html'}" value="{$csrf|escape:'html'}">
        <input type="hidden" name="token" value="{$token|escape:'html'}">

        {if $mode == 'client'}
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title h5">{$L.section_items|escape:'html'}</h3>

                    {if !$orders}
                        <p>{$L.no_items|escape:'html'}</p>
                    {/if}

                    {foreach $orders as $order}
                        <fieldset class="border rounded p-3 mb-3 withdrawal-order" data-order="{$order.id|escape:'html'}">
                            <legend class="h6 w-auto px-2 mb-1">{$order.heading|escape:'html'}</legend>

                            <div class="form-check mb-2">
                                <input class="form-check-input withdrawal-whole" type="checkbox" name="whole[]" value="{$order.id|escape:'html'}" id="whole{$order.id|escape:'html'}"{if in_array($order.id, $values.whole)} checked{/if}>
                                <label class="form-check-label font-weight-bold" for="whole{$order.id|escape:'html'}">{$L.whole_order|escape:'html'}</label>
                            </div>

                            {foreach $order.items as $item}
                                <div class="form-check ml-3">
                                    <input class="form-check-input withdrawal-item" type="checkbox" name="items[]" value="{$item.key|escape:'html'}" id="item{$item.key|replace:':':'_'|escape:'html'}"{if in_array($item.key, $values.items)} checked{/if}>
                                    <label class="form-check-label" for="item{$item.key|replace:':':'_'|escape:'html'}">
                                        <span class="text-muted">{$item.type|escape:'html'}:</span> {$item.label|escape:'html'}
                                        <span class="small text-muted">({$item.deadline|escape:'html'})</span>
                                    </label>
                                </div>
                            {/foreach}
                        </fieldset>
                    {/foreach}

                    <div class="form-group mb-0">
                        <label for="withdrawalOther">{$L.other_contract|escape:'html'}</label>
                        <textarea class="form-control" id="withdrawalOther" name="other" rows="3" maxlength="2000" aria-describedby="withdrawalOtherHelp">{$values.other|escape:'html'}</textarea>
                        <small id="withdrawalOtherHelp" class="form-text text-muted">{$L.other_contract_help|escape:'html'}</small>
                    </div>
                </div>
            </div>
        {/if}

        <div class="card">
            <div class="card-body">
                <h3 class="card-title h5">{$L.section_identity|escape:'html'}</h3>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="withdrawalName">{$L.field_name|escape:'html'}</label>
                        <input type="text" class="form-control" id="withdrawalName" name="name" value="{$values.name|escape:'html'}" maxlength="200" autocomplete="name" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="withdrawalEmail">{$L.field_email|escape:'html'}</label>
                        <input type="email" class="form-control" id="withdrawalEmail" name="email" value="{$values.email|escape:'html'}" maxlength="254" autocomplete="email" required aria-describedby="withdrawalEmailHelp">
                        <small id="withdrawalEmailHelp" class="form-text text-muted">{$L.field_email_help|escape:'html'}</small>
                    </div>
                </div>
                {if $mode == 'client'}
                    <p class="small text-muted mb-0 withdrawal-email-differs" data-account="{$accountEmail|escape:'html'}"{if $values.email|lower == $accountEmail|lower} style="display:none"{/if}>{$L.email_differs_notice|escape:'html'}</p>
                {/if}
            </div>
        </div>

        {if $mode == 'guest'}
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title h5">{$L.section_contract|escape:'html'}</h3>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="withdrawalOrder">{$L.field_order|escape:'html'}</label>
                            <input type="text" class="form-control" id="withdrawalOrder" name="order" value="{$values.order|escape:'html'}" maxlength="100">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="withdrawalInvoice">{$L.field_invoice|escape:'html'}</label>
                            <input type="text" class="form-control" id="withdrawalInvoice" name="invoice" value="{$values.invoice|escape:'html'}" maxlength="100">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="withdrawalDomain">{$L.field_domain|escape:'html'}</label>
                            <input type="text" class="form-control" id="withdrawalDomain" name="domain" value="{$values.domain|escape:'html'}" maxlength="100" autocapitalize="off" spellcheck="false">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="withdrawalDetails">{$L.field_details|escape:'html'}</label>
                        <textarea class="form-control" id="withdrawalDetails" name="details" rows="4" maxlength="2000" aria-describedby="withdrawalDetailsHelp">{$values.details|escape:'html'}</textarea>
                        <small id="withdrawalDetailsHelp" class="form-text text-muted">{$L.field_details_help|escape:'html'}</small>
                    </div>
                    {* honeypot: hidden from people (and from autofill), bots fill it in *}
                    <div style="display:none" aria-hidden="true">
                        <input type="text" name="{$honeypot|escape:'html'}" value="" tabindex="-1" autocomplete="off">
                    </div>
                    {if $withdrawalCaptcha && $withdrawalCaptcha.mode == 'checkbox'}
                        <div class="mt-3 d-flex justify-content-center"><div id="withdrawalCaptchaWidget"></div></div>
                    {elseif $withdrawalCaptcha}
                        <div id="withdrawalCaptchaWidget"></div>
                    {/if}
                </div>
            </div>
        {/if}

        <div class="text-center mb-4">
            <button type="submit" class="btn btn-primary btn-lg" id="withdrawalSubmit">{$L.confirm_label|escape:'html'}</button>
        </div>
    </form>

    <script>
    {literal}
    (function () {
        var form = document.getElementById('withdrawalForm');
        if (!form) { return; }

        // "whole order" ticks every item of the order
        Array.prototype.forEach.call(form.querySelectorAll('.withdrawal-whole'), function (whole) {
            var fieldset = whole.closest('.withdrawal-order');
            var sync = function () {
                Array.prototype.forEach.call(fieldset.querySelectorAll('.withdrawal-item'), function (item) {
                    if (whole.checked) { item.checked = true; }
                    item.disabled = whole.checked;
                });
            };
            whole.addEventListener('change', sync);
            sync();
        });

        // notice when the receipt goes to another address than the account's
        var differs = form.querySelector('.withdrawal-email-differs');
        var email = document.getElementById('withdrawalEmail');
        if (differs && email) {
            email.addEventListener('input', function () {
                differs.style.display = email.value.trim().toLowerCase() === differs.getAttribute('data-account').toLowerCase() ? 'none' : '';
            });
        }

        // the portal's captcha (guest form only): provider, mode, siteKey, hl, action, message.
        // If the provider's script cannot load, the form is sent without an answer: the server
        // accepts it and staff check it before the receipt goes out.
        var cfg = null;
        try { cfg = JSON.parse(form.getAttribute('data-captcha') || 'null'); } catch (e) { cfg = null; }
        if (!cfg) { return; }

        var api = cfg.provider === 'hcaptcha' ? 'hcaptcha' : 'grecaptcha';
        var field = cfg.provider === 'hcaptcha' ? 'h-captcha-response' : 'g-recaptcha-response';
        var widgetId = null, passed = false;

        var submitForm = function () { passed = true; HTMLFormElement.prototype.submit.call(form); };

        var render = function () {
            var lib = window[api];
            if (cfg.mode === 'v3' || !lib || typeof lib.render !== 'function' || widgetId !== null) { return; }
            widgetId = lib.render('withdrawalCaptchaWidget', {
                sitekey: cfg.siteKey,
                size: cfg.mode === 'invisible' ? 'invisible' : 'normal',
                callback: cfg.mode === 'invisible' ? submitForm : function () { return true; }
            });
        };

        var base, src;
        if (cfg.provider === 'hcaptcha') {
            base = 'https://js.hcaptcha.com/1/api.js';
            src = base + '?render=explicit&hl=' + encodeURIComponent(cfg.hl);
        } else {
            base = 'https://www.google.com/recaptcha/api.js';
            src = base + '?render=' + (cfg.mode === 'v3' ? encodeURIComponent(cfg.siteKey) : 'explicit') + '&hl=' + encodeURIComponent(cfg.hl);
        }
        if (!document.querySelector('script[src^="' + base + '"]')) {
            var script = document.createElement('script');
            script.src = src;
            script.async = true;
            document.head.appendChild(script);
        }
        // wait for the library (the page may have loaded it already)
        var tries = 0, timer = setInterval(function () {
            var lib = window[api];
            var ready = lib && (cfg.mode === 'v3' ? typeof lib.execute === 'function' : typeof lib.render === 'function');
            if (ready || ++tries > 100) {
                clearInterval(timer);
                if (ready) { render(); }
            }
        }, 200);

        form.addEventListener('submit', function (event) {
            if (passed) { return; }
            var lib = window[api];
            if (!lib) { return; } // the provider is unreachable: sent without an answer
            if (cfg.mode === 'v3') {
                event.preventDefault();
                lib.ready(function () {
                    lib.execute(cfg.siteKey, { action: cfg.action }).then(function (token) {
                        var input = form.querySelector('input[name="' + field + '"]');
                        if (!input) {
                            input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = field;
                            form.appendChild(input);
                        }
                        input.value = token;
                        submitForm();
                    });
                });
            } else if (cfg.mode === 'invisible' && widgetId !== null) {
                event.preventDefault();
                lib.execute(widgetId);
            } else if (cfg.mode === 'checkbox' && widgetId !== null && !lib.getResponse(widgetId)) {
                event.preventDefault();
                window.alert(cfg.message);
            }
        });
    })();
    {/literal}
    </script>

{elseif $mode == 'done'}

    <div class="card">
        <div class="card-body">
            <h2 class="card-title h4">{$L.done_title|escape:'html'}</h2>
            <p>{$doneText}</p>
            {if $receipt == 'sent'}
                <p>{$L.done_receipt_sent|escape:'html'}</p>
            {elseif $receipt == 'held'}
                <div class="alert alert-warning">{$L.done_receipt_held|escape:'html'}</div>
            {else}
                <div class="alert alert-warning">{$L.done_receipt_failed|escape:'html'}</div>
            {/if}
            <p>{$L.done_next|escape:'html'}</p>
            {if $isGuest}
                <p>{$L.done_guest|escape:'html'}</p>
            {/if}
            <h3 class="h6 mt-4">{$L.done_statement|escape:'html'}</h3>
            <div class="border rounded p-3 bg-light">{$statementHtml}</div>
            <p class="small text-muted mt-3 mb-0">{$L.done_print|escape:'html'}</p>
        </div>
    </div>

{elseif $mode == 'verify'}

    <div class="card">
        <div class="card-body">
            <h2 class="card-title h4">{$L.verify_title|escape:'html'}</h2>
            <p>{$L.verify_intro|escape:'html'}</p>
            <div class="border rounded p-3 bg-light mb-3">
                <ul class="mb-0">
                    {foreach $summary as $line}
                        <li>{$line|escape:'html'}</li>
                    {/foreach}
                </ul>
                {if $detailsHidden}
                    <p class="small text-muted mt-2 mb-0">{$L.verify_details_hidden|escape:'html'}</p>
                {/if}
            </div>
            <p><strong>{$L.verify_consequence|escape:'html'}</strong></p>
            <form method="post" action="{$verifyAction|escape:'html'}">
                <input type="hidden" name="{$csrfField|escape:'html'}" value="{$csrf|escape:'html'}">
                <input type="hidden" name="token" value="{$token|escape:'html'}">
                <button type="submit" class="btn btn-primary">{$L.verify_button|escape:'html'}</button>
            </form>
            <p class="small text-muted mt-3 mb-0">{$L.verify_not_me|escape:'html'}</p>
        </div>
    </div>

{elseif $mode == 'verify_done'}

    <div class="alert alert-success">{$L.verify_done|escape:'html'}</div>

{elseif $mode == 'verify_invalid'}

    <div class="alert alert-warning">{if $message}{$message|escape:'html'}{else}{$L.verify_invalid|escape:'html'}{/if}</div>

{else}

    <div class="alert alert-danger">{$message|escape:'html'}</div>
    <p><a href="{$formAction|escape:'html'}" class="btn btn-default">{$L.function_label|escape:'html'}</a></p>

{/if}
