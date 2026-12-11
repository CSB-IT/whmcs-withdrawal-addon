<?php
/**
 * Withdrawal function: English texts.
 *
 * The two labels (function_label, confirm_label) are the wording of Article 11a(1) and (3) of
 * Directive 2011/83/EU as inserted by Directive (EU) 2023/2673 (English language version).
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

$_ADDONLANG['function_label'] = 'Withdraw from contract here';
$_ADDONLANG['confirm_label'] = 'Confirm withdrawal';
$_ADDONLANG['page_title'] = 'Withdrawal from contract';

$_ADDONLANG['intro_client'] = 'Here you can withdraw from the services you ordered within the 14-day withdrawal period. Tick what you are withdrawing from, check your name and e-mail address, then click "Confirm withdrawal". You do not have to give a reason.';
$_ADDONLANG['intro_guest'] = 'If you cannot log in to the Client Area, you can send your withdrawal statement here. Enter your name, your e-mail address and what you know about the contract (order number, proforma or invoice number, domain name), then click "Confirm withdrawal". You do not have to give a reason.';
$_ADDONLANG['login_hint'] = 'If you have an account, <a href="%s">log in</a> and simply select what you are withdrawing from.';
$_ADDONLANG['not_owner_notice'] = 'Only the account owner sees the list of items within the withdrawal period. You can still send the statement with the form below.';
$_ADDONLANG['what_happens'] = 'Sending the statement does not cancel anything automatically: our staff will process it, and we will refund the amount due within 14 days at the latest, to the original payment method. We e-mail you an acknowledgement of receipt straight away.';

$_ADDONLANG['section_items'] = 'What are you withdrawing from?';
$_ADDONLANG['section_identity'] = 'Your details';
$_ADDONLANG['section_contract'] = 'Identifying the contract';
$_ADDONLANG['no_items'] = 'You currently have no service within the 14-day withdrawal period counted from when it was started. If you still want to withdraw from a contract, describe it below.';
$_ADDONLANG['order_heading'] = 'Order #%s, %s';
$_ADDONLANG['whole_order'] = 'I withdraw from the whole order (all the items listed here)';
$_ADDONLANG['deadline'] = 'withdrawal deadline: %s';
$_ADDONLANG['deadline_pending'] = 'not started yet; the withdrawal deadline is 14 days after it starts';
$_ADDONLANG['other_contract'] = 'Other contract (optional)';
$_ADDONLANG['other_contract_short'] = 'Other contract';
$_ADDONLANG['other_contract_help'] = 'If you are withdrawing from a contract that is not listed, describe it here (for example the order number or the domain name).';

$_ADDONLANG['type_service'] = 'Service';
$_ADDONLANG['type_addon'] = 'Addon';

$_ADDONLANG['field_name'] = 'Name';
$_ADDONLANG['field_email'] = 'E-mail address for the acknowledgement';
$_ADDONLANG['field_email_help'] = 'We send the acknowledgement of receipt to this address.';
$_ADDONLANG['field_order'] = 'Order number';
$_ADDONLANG['field_invoice'] = 'Proforma or invoice number';
$_ADDONLANG['field_domain'] = 'Domain name';
$_ADDONLANG['field_details'] = 'Description of the contract';
$_ADDONLANG['field_details_help'] = 'Describe which service or domain it is and when you ordered it. One of the fields above, or this one, is enough.';
$_ADDONLANG['email_differs_notice'] = 'If you give an e-mail address other than the one in your account, we also send a confirmation request to the account\'s address. Your statement still counts as sent now.';

$_ADDONLANG['error_csrf'] = 'The form has expired. Please fill it in and send it again.';
$_ADDONLANG['error_rate'] = 'Too many statements were sent from this address. Please try again in an hour, or write to our support.';
$_ADDONLANG['error_captcha'] = 'The verification failed. Please try again.';
$_ADDONLANG['error_name'] = 'Please enter your name.';
$_ADDONLANG['error_email'] = 'Please enter a valid e-mail address.';
$_ADDONLANG['error_nothing_selected'] = 'Tick the item you are withdrawing from, or describe the contract in the "Other contract" field.';
$_ADDONLANG['error_items_changed'] = 'The list has changed since you opened the page: some of the items you ticked are no longer within the withdrawal period. Check the list and send the statement again. You can describe any other contract in the "Other contract" field.';
$_ADDONLANG['error_guest_contract'] = 'Give at least one detail of the contract: order number, proforma or invoice number, domain name or a description.';
$_ADDONLANG['error_too_long'] = 'One of the fields is too long.';
$_ADDONLANG['error_save'] = 'Your statement could not be recorded. Please try again, or send it to our support by e-mail.';
$_ADDONLANG['error_verify'] = 'Your confirmation could not be recorded. Please try again, or write to our support.';

$_ADDONLANG['done_title'] = 'We have received your withdrawal statement';
$_ADDONLANG['done_text'] = 'Reference of your statement: <strong>%s</strong>. Sent at: <strong>%s</strong>.';
$_ADDONLANG['done_receipt_sent'] = 'We have e-mailed the acknowledgement of receipt to the address you gave.';
$_ADDONLANG['done_next'] = 'Our staff will process your statement and contact you if needed. We will refund the amount due within 14 days at the latest, to the original payment method.';
$_ADDONLANG['done_guest'] = 'If we can identify the client account from the details you gave, we will send a confirmation request to the account\'s e-mail address.';
$_ADDONLANG['done_statement'] = 'Your statement';
$_ADDONLANG['done_receipt_failed'] = 'The acknowledgement of receipt could not be e-mailed just now. Your statement has been recorded all the same, and our staff will send the acknowledgement shortly. In the meantime, save or print this page.';
$_ADDONLANG['done_receipt_held'] = 'The security check (captcha) did not run in your browser, so we will e-mail the acknowledgement of receipt after a short check by our staff. Your statement has been recorded with the time shown above. In the meantime, save or print this page.';
$_ADDONLANG['done_print'] = 'You can also save or print this page.';

$_ADDONLANG['verify_title'] = 'Confirm a withdrawal statement';
$_ADDONLANG['verify_intro'] = 'The withdrawal statement below concerns your account, but it was sent without logging in or names another e-mail address. If you sent it, or it was sent on your behalf, please confirm it. The statement counts as sent at its original time.';
$_ADDONLANG['verify_consequence'] = 'Confirming means that you withdraw from the contract(s) listed: we will terminate them and refund the amount due.';
$_ADDONLANG['verify_details_hidden'] = 'The statement also contains a description of the contract written by the sender. It is not shown here; our staff will check it.';
$_ADDONLANG['verify_button'] = 'I confirm the statement';
$_ADDONLANG['verify_not_me'] = 'If you did not send it, do not click anything and let our support know. Without your confirmation we change nothing on the basis of this statement.';
$_ADDONLANG['verify_done'] = 'Thank you, you have confirmed the statement. Our staff will process it.';
$_ADDONLANG['verify_invalid'] = 'This confirmation link is invalid, has already been used or has expired. If you need a new link, write to our support.';

$_ADDONLANG['statement_intro'] = 'I, %s, hereby give notice that I withdraw from the following contract(s):';
$_ADDONLANG['statement_whole_order'] = 'The whole of order #%s, i.e. all of its items listed below';
$_ADDONLANG['statement_item'] = '%1$s: %2$s (order #%3$s)';
$_ADDONLANG['statement_guest_ids'] = 'Details given to identify the contract:';
$_ADDONLANG['statement_email'] = 'Please send the acknowledgement of receipt to: %s';
$_ADDONLANG['statement_submitted'] = 'Sent: %s';
$_ADDONLANG['statement_reference'] = 'Statement reference: %s';

$_ADDONLANG['nav_label'] = 'Withdraw from contract here';
$_ADDONLANG['button_item'] = 'Withdraw from contract here';
$_ADDONLANG['button_item_help'] = 'This service is still within the withdrawal period (deadline: %s).';
$_ADDONLANG['button_item_help_pending'] = 'You can still withdraw from this service: it has not started yet, and the deadline is 14 days after it starts.';
$_ADDONLANG['ticket_subject'] = 'Withdrawal from contract – %s';
$_ADDONLANG['checkout_notice'] = 'Within the 14-day withdrawal period you can withdraw from this order without giving a reason, also online, in the Client Area under "%1$sWithdraw from contract here%2$s".';
$_ADDONLANG['cart_ack_title'] = 'Right of withdrawal';
$_ADDONLANG['cart_excluded_notice'] = 'The right of withdrawal does not apply to the following items in your cart: %s. By placing your order, you expressly request that performance of these services begins immediately and acknowledge that you cannot withdraw from them.';
$_ADDONLANG['cart_excluded_ack'] = 'I acknowledge that the right of withdrawal does not apply to the items listed above, and I request that performance begins immediately.';
$_ADDONLANG['cart_excluded_error'] = 'To place your order, please confirm that you acknowledge that the right of withdrawal does not apply to the items listed.';
$_ADDONLANG['cart_domain_notice'] = 'Domain name registration is processed in real time, and the service is fully performed once the domain has been registered. By placing your order, you expressly request that performance begins immediately and acknowledge that you will lose your 14-day right of withdrawal once the registration is complete.';
$_ADDONLANG['cart_domain_ack'] = 'I request that the domain name is registered immediately, and I acknowledge that I will lose my 14-day right of withdrawal once it is registered.';
$_ADDONLANG['cart_domain_error'] = 'To place your order, please confirm that you request the immediate registration of the domain name and acknowledge that you will lose your right of withdrawal once it is registered.';

$_ADDONLANG['date_format'] = 'd/m/Y';
$_ADDONLANG['datetime_format'] = 'd/m/Y H:i:s';
