<?php
/**
 * Widerrufsfunktion: deutsche Texte (Sie-Form).
 *
 * Die beiden Beschriftungen (function_label, confirm_label) sind der Wortlaut von Artikel 11a
 * Absatz 1 und 3 der Richtlinie 2011/83/EU in der Fassung der Richtlinie (EU) 2023/2673
 * (deutsche Sprachfassung).
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

$_ADDONLANG['function_label'] = 'Vertrag widerrufen';
$_ADDONLANG['confirm_label'] = 'Widerruf bestätigen';
$_ADDONLANG['page_title'] = 'Vertrag widerrufen';

$_ADDONLANG['intro_client'] = 'Hier können Sie innerhalb der 14-tägigen Widerrufsfrist die bestellten Dienste widerrufen. Kreuzen Sie an, was Sie widerrufen, prüfen Sie Namen und E-Mail-Adresse und klicken Sie dann auf „Widerruf bestätigen“. Eine Begründung ist nicht erforderlich.';
$_ADDONLANG['intro_guest'] = 'Wenn Sie sich nicht im Kundenbereich anmelden können, können Sie Ihre Widerrufserklärung auch hier senden. Geben Sie Ihren Namen, Ihre E-Mail-Adresse und Ihre Angaben zum Vertrag an (Bestellnummer, Proforma- oder Rechnungsnummer, Domainname) und klicken Sie dann auf „Widerruf bestätigen“. Eine Begründung ist nicht erforderlich.';
$_ADDONLANG['login_hint'] = 'Wenn Sie ein Kundenkonto haben, <a href="%s">melden Sie sich an</a> – dann wählen Sie nur noch aus, was Sie widerrufen.';
$_ADDONLANG['not_owner_notice'] = 'Die Liste der Posten in der Widerrufsfrist sieht nur der Inhaber des Kontos. Sie können die Erklärung trotzdem mit dem folgenden Formular senden.';
$_ADDONLANG['what_happens'] = 'Mit dem Absenden wird nichts automatisch gekündigt: Unsere Mitarbeiter bearbeiten die Erklärung, und wir erstatten den fälligen Betrag spätestens innerhalb von 14 Tagen über das ursprüngliche Zahlungsmittel. Eine Eingangsbestätigung erhalten Sie sofort per E-Mail.';

$_ADDONLANG['section_items'] = 'Was möchten Sie widerrufen?';
$_ADDONLANG['section_identity'] = 'Ihre Angaben';
$_ADDONLANG['section_contract'] = 'Angaben zum Vertrag';
$_ADDONLANG['no_items'] = 'Sie haben derzeit keinen Dienst in der 14-tägigen Widerrufsfrist ab Bereitstellung. Wenn Sie dennoch einen Vertrag widerrufen möchten, beschreiben Sie ihn unten.';
$_ADDONLANG['order_heading'] = 'Bestellung #%s, %s';
$_ADDONLANG['whole_order'] = 'Ich widerrufe die gesamte Bestellung (alle hier aufgeführten Posten)';
$_ADDONLANG['deadline'] = 'Widerrufsfrist bis: %s';
$_ADDONLANG['deadline_pending'] = 'noch nicht bereitgestellt; die Widerrufsfrist endet 14 Tage nach der Bereitstellung';
$_ADDONLANG['other_contract'] = 'Anderer Vertrag (optional)';
$_ADDONLANG['other_contract_short'] = 'Anderer Vertrag';
$_ADDONLANG['other_contract_help'] = 'Wenn Sie einen Vertrag widerrufen, der nicht aufgeführt ist, beschreiben Sie ihn hier (zum Beispiel mit Bestellnummer oder Domainname).';

$_ADDONLANG['type_service'] = 'Dienst';
$_ADDONLANG['type_addon'] = 'Zusatzleistung';

$_ADDONLANG['field_name'] = 'Name';
$_ADDONLANG['field_email'] = 'E-Mail-Adresse für die Eingangsbestätigung';
$_ADDONLANG['field_email_help'] = 'An diese Adresse senden wir die Eingangsbestätigung.';
$_ADDONLANG['field_order'] = 'Bestellnummer';
$_ADDONLANG['field_invoice'] = 'Proforma- oder Rechnungsnummer';
$_ADDONLANG['field_domain'] = 'Domainname';
$_ADDONLANG['field_details'] = 'Beschreibung des Vertrags';
$_ADDONLANG['field_details_help'] = 'Beschreiben Sie, um welchen Dienst oder welche Domain es geht und wann Sie bestellt haben. Eines der Felder oben oder dieses genügt.';
$_ADDONLANG['email_differs_notice'] = 'Wenn Sie eine andere E-Mail-Adresse als die Ihres Kontos angeben, senden wir zusätzlich eine Bestätigungsanfrage an die Adresse des Kontos. Ihre Erklärung gilt trotzdem als jetzt abgegeben.';

$_ADDONLANG['error_csrf'] = 'Das Formular ist abgelaufen. Bitte füllen Sie es erneut aus und senden Sie es noch einmal.';
$_ADDONLANG['error_rate'] = 'Von dieser Adresse wurden zu viele Erklärungen gesendet. Bitte versuchen Sie es in einer Stunde erneut oder schreiben Sie unserem Support.';
$_ADDONLANG['error_captcha'] = 'Die Prüfung ist fehlgeschlagen. Bitte versuchen Sie es erneut.';
$_ADDONLANG['error_name'] = 'Bitte geben Sie Ihren Namen an.';
$_ADDONLANG['error_email'] = 'Bitte geben Sie eine gültige E-Mail-Adresse an.';
$_ADDONLANG['error_nothing_selected'] = 'Kreuzen Sie an, was Sie widerrufen, oder beschreiben Sie den Vertrag im Feld „Anderer Vertrag“.';
$_ADDONLANG['error_items_changed'] = 'Die Liste hat sich geändert, seit Sie die Seite geöffnet haben: Einige der angekreuzten Posten sind nicht mehr innerhalb der Widerrufsfrist. Prüfen Sie die Liste und senden Sie die Erklärung erneut. Einen anderen Vertrag können Sie im Feld „Anderer Vertrag“ beschreiben.';
$_ADDONLANG['error_guest_contract'] = 'Geben Sie mindestens eine Angabe zum Vertrag an: Bestellnummer, Proforma- oder Rechnungsnummer, Domainname oder eine Beschreibung.';
$_ADDONLANG['error_too_long'] = 'Eines der Felder ist zu lang.';
$_ADDONLANG['error_save'] = 'Ihre Erklärung konnte nicht gespeichert werden. Bitte versuchen Sie es erneut oder senden Sie sie per E-Mail an unseren Support.';
$_ADDONLANG['error_verify'] = 'Ihre Bestätigung konnte nicht gespeichert werden. Bitte versuchen Sie es erneut oder schreiben Sie unserem Support.';

$_ADDONLANG['done_title'] = 'Wir haben Ihre Widerrufserklärung erhalten';
$_ADDONLANG['done_text'] = 'Kennung Ihrer Erklärung: <strong>%s</strong>. Abgesendet am: <strong>%s</strong>.';
$_ADDONLANG['done_receipt_sent'] = 'Die Eingangsbestätigung haben wir an die angegebene E-Mail-Adresse gesendet.';
$_ADDONLANG['done_next'] = 'Unsere Mitarbeiter bearbeiten Ihre Erklärung und melden sich bei Bedarf bei Ihnen. Den fälligen Betrag erstatten wir spätestens innerhalb von 14 Tagen über das ursprüngliche Zahlungsmittel.';
$_ADDONLANG['done_guest'] = 'Wenn wir anhand Ihrer Angaben das Kundenkonto ermitteln können, senden wir eine Bestätigungsanfrage an die E-Mail-Adresse des Kontos.';
$_ADDONLANG['done_statement'] = 'Ihre Erklärung';
$_ADDONLANG['done_receipt_failed'] = 'Die Eingangsbestätigung konnte gerade nicht per E-Mail gesendet werden. Ihre Erklärung ist trotzdem gespeichert, und unsere Mitarbeiter senden die Bestätigung in Kürze. Bitte speichern oder drucken Sie diese Seite bis dahin.';
$_ADDONLANG['done_receipt_held'] = 'Die Sicherheitsprüfung (Captcha) wurde in Ihrem Browser nicht ausgeführt. Daher senden wir Ihnen die Eingangsbestätigung nach einer kurzen Prüfung durch unsere Mitarbeiter per E-Mail. Ihre Erklärung ist mit dem oben angegebenen Zeitpunkt gespeichert. Bitte speichern oder drucken Sie diese Seite bis dahin.';
$_ADDONLANG['done_print'] = 'Sie können diese Seite auch speichern oder drucken.';

$_ADDONLANG['verify_title'] = 'Widerrufserklärung bestätigen';
$_ADDONLANG['verify_intro'] = 'Die folgende Widerrufserklärung betrifft Ihr Konto, wurde aber ohne Anmeldung gesendet oder nennt eine andere E-Mail-Adresse. Wenn Sie sie gesendet haben oder sie in Ihrem Namen gesendet wurde, bestätigen Sie sie bitte. Die Erklärung gilt zum ursprünglichen Zeitpunkt als abgegeben.';
$_ADDONLANG['verify_consequence'] = 'Mit der Bestätigung widerrufen Sie den/die aufgeführten Vertrag/Verträge: Wir beenden sie und erstatten den fälligen Betrag.';
$_ADDONLANG['verify_details_hidden'] = 'Die Erklärung enthält außerdem eine vom Absender verfasste Beschreibung des Vertrags. Sie wird hier nicht angezeigt; unsere Mitarbeiter prüfen sie.';
$_ADDONLANG['verify_button'] = 'Ich bestätige die Erklärung';
$_ADDONLANG['verify_not_me'] = 'Wenn Sie sie nicht gesendet haben, klicken Sie auf nichts und informieren Sie unseren Support. Ohne Ihre Bestätigung ändern wir aufgrund dieser Erklärung nichts.';
$_ADDONLANG['verify_done'] = 'Vielen Dank, Sie haben die Erklärung bestätigt. Unsere Mitarbeiter bearbeiten sie.';
$_ADDONLANG['verify_invalid'] = 'Dieser Bestätigungslink ist ungültig, wurde bereits verwendet oder ist abgelaufen. Wenn Sie einen neuen Link benötigen, schreiben Sie unserem Support.';

$_ADDONLANG['statement_intro'] = 'Hiermit widerrufe ich, %s, den/die folgenden Vertrag/Verträge:';
$_ADDONLANG['statement_whole_order'] = 'Die gesamte Bestellung #%s, d. h. alle unten aufgeführten Posten';
$_ADDONLANG['statement_item'] = '%1$s: %2$s (Bestellung #%3$s)';
$_ADDONLANG['statement_guest_ids'] = 'Angaben zur Bestimmung des Vertrags:';
$_ADDONLANG['statement_email'] = 'Bitte senden Sie die Eingangsbestätigung an: %s';
$_ADDONLANG['statement_submitted'] = 'Abgesendet: %s';
$_ADDONLANG['statement_reference'] = 'Kennung der Erklärung: %s';

$_ADDONLANG['nav_label'] = 'Vertrag widerrufen';
$_ADDONLANG['button_item'] = 'Vertrag widerrufen';
$_ADDONLANG['button_item_help'] = 'Dieser Dienst ist noch in der Widerrufsfrist (bis: %s).';
$_ADDONLANG['button_item_help_pending'] = 'Sie können diesen Dienst noch widerrufen: Er ist noch nicht bereitgestellt, die Frist endet 14 Tage nach der Bereitstellung.';
$_ADDONLANG['ticket_subject'] = 'Widerruf des Vertrags – %s';
$_ADDONLANG['checkout_notice'] = 'Innerhalb der 14-tägigen Widerrufsfrist können Sie diese Bestellung ohne Angabe von Gründen widerrufen, auch online im Kundenbereich unter „%1$sVertrag widerrufen%2$s“.';
$_ADDONLANG['cart_ack_title'] = 'Widerrufsrecht';
$_ADDONLANG['cart_excluded_notice'] = 'Für die folgenden Posten in Ihrem Warenkorb besteht kein Widerrufsrecht: %s. Mit dem Absenden Ihrer Bestellung verlangen Sie ausdrücklich, dass mit der Ausführung dieser Leistungen sofort begonnen wird, und nehmen zur Kenntnis, dass Sie diese nicht widerrufen können.';
$_ADDONLANG['cart_excluded_ack'] = 'Ich nehme zur Kenntnis, dass für die oben genannten Posten kein Widerrufsrecht besteht, und verlange, dass mit der Ausführung sofort begonnen wird.';
$_ADDONLANG['cart_excluded_error'] = 'Um die Bestellung abzuschließen, bestätigen Sie bitte, dass Sie zur Kenntnis nehmen, dass für die genannten Posten kein Widerrufsrecht besteht.';
$_ADDONLANG['cart_domain_notice'] = 'Die Registrierung eines Domainnamens erfolgt in Echtzeit; die Dienstleistung ist mit der Registrierung der Domain vollständig erbracht. Mit dem Absenden Ihrer Bestellung verlangen Sie ausdrücklich, dass mit der Ausführung sofort begonnen wird, und bestätigen Ihre Kenntnis davon, dass Ihr 14-tägiges Widerrufsrecht mit Abschluss der Registrierung erlischt.';
$_ADDONLANG['cart_domain_ack'] = 'Ich verlange die sofortige Registrierung des Domainnamens und nehme zur Kenntnis, dass mein 14-tägiges Widerrufsrecht mit der Registrierung erlischt.';
$_ADDONLANG['cart_domain_error'] = 'Um die Bestellung abzuschließen, bestätigen Sie bitte, dass Sie die sofortige Registrierung des Domainnamens verlangen und zur Kenntnis nehmen, dass Ihr Widerrufsrecht mit der Registrierung erlischt.';

$_ADDONLANG['date_format'] = 'd.m.Y';
$_ADDONLANG['datetime_format'] = 'd.m.Y H:i:s';
