<?php
/**
 * Elállás a szerződéstől: magyar felület (tegező).
 *
 * A két törvényi felirat (function_label, confirm_label) a 45/2014. (II. 26.) Korm. rendelet
 * 22. § (1b) szövege, ne írd át.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

$_ADDONLANG['function_label'] = 'Elállás a szerződéstől';
$_ADDONLANG['confirm_label'] = 'Elállás megerősítése';
$_ADDONLANG['page_title'] = 'Elállás a szerződéstől';

$_ADDONLANG['intro_client'] = 'Itt állhatsz el a 14 napos elállási időszakon belül a megrendelt szolgáltatásoktól. Jelöld be, miből állsz el, ellenőrizd a nevet és az e-mail-címet, majd kattints az „Elállás megerősítése” gombra. Indoklást nem kell megadnod.';
$_ADDONLANG['intro_guest'] = 'Ha nem tudsz belépni az Ügyfélportálra, itt is elküldheted az elállási nyilatkozatodat. Add meg a nevedet, az e-mail-címedet és amit tudsz a szerződésről (rendelésszám, díjbekérő- vagy számlaszám, domain név), majd kattints az „Elállás megerősítése” gombra. Indoklást nem kell megadnod.';
$_ADDONLANG['login_hint'] = 'Ha van fiókod, <a href="%s">jelentkezz be</a>, és csak ki kell választanod, miből állsz el.';
$_ADDONLANG['not_owner_notice'] = 'Az elállási időszakban lévő tételek listáját csak a fiók tulajdonosa látja. Az alábbi űrlapon te is elküldheted a nyilatkozatot.';
$_ADDONLANG['what_happens'] = 'A nyilatkozat elküldésével nem szűnik meg automatikusan semmi: munkatársunk feldolgozza, és a visszajáró összeget legkésőbb 14 napon belül visszautaljuk az eredeti fizetési módra. Az elküldésről azonnal átvételi elismervényt küldünk e-mailben.';

$_ADDONLANG['section_items'] = 'Miből állsz el?';
$_ADDONLANG['section_identity'] = 'A te adataid';
$_ADDONLANG['section_contract'] = 'A szerződés azonosítása';
$_ADDONLANG['no_items'] = 'Most nincs olyan szolgáltatásod, amely az elindításától számított 14 napos elállási időszakban van. Ha mégis el szeretnél állni egy szerződéstől, írd le alább, melyikről van szó.';
$_ADDONLANG['order_heading'] = 'Rendelés #%s, %s';
$_ADDONLANG['whole_order'] = 'A teljes rendeléstől elállok (az itt felsorolt összes tételtől)';
$_ADDONLANG['deadline'] = 'elállási határidő: %s';
$_ADDONLANG['deadline_pending'] = 'még nem indult el; az elállási határidő az elindításától számított 14. nap';
$_ADDONLANG['other_contract'] = 'Más szerződés (nem kötelező)';
$_ADDONLANG['other_contract_short'] = 'Más szerződés';
$_ADDONLANG['other_contract_help'] = 'Ha olyan szerződéstől állsz el, amely nem szerepel a listában, írd le, melyik az (például a rendelésszám vagy a domain név).';

$_ADDONLANG['type_service'] = 'Szolgáltatás';
$_ADDONLANG['type_addon'] = 'Kiegészítő';

$_ADDONLANG['field_name'] = 'Név';
$_ADDONLANG['field_email'] = 'E-mail-cím az átvételi elismervényhez';
$_ADDONLANG['field_email_help'] = 'Erre a címre küldjük az átvételi elismervényt.';
$_ADDONLANG['field_order'] = 'Rendelésszám';
$_ADDONLANG['field_invoice'] = 'Díjbekérő- vagy számlaszám';
$_ADDONLANG['field_domain'] = 'Domain név';
$_ADDONLANG['field_details'] = 'A szerződés leírása';
$_ADDONLANG['field_details_help'] = 'Írd le, milyen szolgáltatásról vagy domainről van szó, és mikor rendelted. Elég, ha a fenti mezők közül egyet vagy ezt kitöltöd.';
$_ADDONLANG['email_differs_notice'] = 'Ha a fiókodban szereplőtől eltérő e-mail-címet adsz meg, a fiók e-mail-címére is küldünk egy megerősítő levelet. A nyilatkozatod ettől függetlenül a mostani időponttal érvényes.';

$_ADDONLANG['error_csrf'] = 'Az űrlap lejárt. Töltsd ki újra, és küldd el ismét.';
$_ADDONLANG['error_rate'] = 'Túl sok nyilatkozat érkezett erről a címről. Próbáld újra egy óra múlva, vagy írj nekünk az ügyfélszolgálatra.';
$_ADDONLANG['error_captcha'] = 'Az ellenőrző kód hibás. Próbáld újra.';
$_ADDONLANG['error_name'] = 'Add meg a nevedet.';
$_ADDONLANG['error_email'] = 'Adj meg egy érvényes e-mail-címet.';
$_ADDONLANG['error_nothing_selected'] = 'Jelöld be, melyik tételtől állsz el, vagy írd le a szerződést a „Más szerződés” mezőben.';
$_ADDONLANG['error_items_changed'] = 'A lista megváltozott, amióta megnyitottad az oldalt: néhány bejelölt tétel már nincs az elállási időszakban. Ellenőrizd a listát, és küldd el újra a nyilatkozatot. Más szerződést a „Más szerződés” mezőben írhatsz le.';
$_ADDONLANG['error_guest_contract'] = 'Adj meg legalább egy adatot a szerződésről: rendelésszámot, díjbekérő- vagy számlaszámot, domain nevet vagy leírást.';
$_ADDONLANG['error_too_long'] = 'Az egyik mező túl hosszú.';
$_ADDONLANG['error_save'] = 'A nyilatkozatot nem sikerült rögzíteni. Próbáld újra, vagy küldd el e-mailben az ügyfélszolgálatnak.';
$_ADDONLANG['error_verify'] = 'A jóváhagyást nem sikerült rögzíteni. Próbáld újra, vagy írj az ügyfélszolgálatnak.';

$_ADDONLANG['done_title'] = 'Megkaptuk az elállási nyilatkozatodat';
$_ADDONLANG['done_text'] = 'A nyilatkozatod azonosítója: <strong>%s</strong>. Az elküldés időpontja: <strong>%s</strong>.';
$_ADDONLANG['done_receipt_sent'] = 'Az átvételi elismervényt elküldtük a megadott e-mail-címre.';
$_ADDONLANG['done_next'] = 'Munkatársunk feldolgozza a nyilatkozatot, és ha kell, felveszi veled a kapcsolatot. A visszajáró összeget legkésőbb 14 napon belül visszautaljuk az eredeti fizetési módra.';
$_ADDONLANG['done_guest'] = 'Ha a megadott adatok alapján azonosítani tudjuk az ügyfélfiókot, a fiók e-mail-címére megerősítő levelet küldünk.';
$_ADDONLANG['done_statement'] = 'A nyilatkozatod';
$_ADDONLANG['done_receipt_failed'] = 'Az átvételi elismervényt most nem sikerült elküldeni. A nyilatkozatodat ettől függetlenül rögzítettük, munkatársunk hamarosan elküldi az elismervényt. Addig is mentsd el vagy nyomtasd ki ezt az oldalt.';
$_ADDONLANG['done_receipt_held'] = 'A biztonsági ellenőrzés (captcha) nem futott le a böngésződben, ezért az átvételi elismervényt munkatársunk rövid ellenőrzése után küldjük el e-mailben. A nyilatkozatodat a fent látható időponttal rögzítettük. Addig is mentsd el vagy nyomtasd ki ezt az oldalt.';
$_ADDONLANG['done_print'] = 'Ezt az oldalt el is mentheted vagy kinyomtathatod.';

$_ADDONLANG['verify_title'] = 'Elállási nyilatkozat jóváhagyása';
$_ADDONLANG['verify_intro'] = 'Az alábbi elállási nyilatkozat a fiókodhoz tartozik, de nem a fiók e-mail-címéről vagy bejelentkezés nélkül küldték el. Ha te küldted, vagy a nevedben küldték, hagyd jóvá. A nyilatkozat az eredeti elküldés időpontjával érvényes.';
$_ADDONLANG['verify_consequence'] = 'A jóváhagyással elállsz a felsorolt szerződés(ek)től: megszüntetjük őket, és visszautaljuk a visszajáró összeget.';
$_ADDONLANG['verify_details_hidden'] = 'A nyilatkozat a küldő által írt leírást is tartalmaz a szerződésről. Ezt itt nem mutatjuk meg, munkatársunk ellenőrzi.';
$_ADDONLANG['verify_button'] = 'Jóváhagyom a nyilatkozatot';
$_ADDONLANG['verify_not_me'] = 'Ha nem te küldted, ne kattints semmire, és jelezd az ügyfélszolgálatnak. Jóváhagyás nélkül a nyilatkozat alapján semmit nem módosítunk.';
$_ADDONLANG['verify_done'] = 'Köszönjük, a nyilatkozatot jóváhagytad. Munkatársunk feldolgozza.';
$_ADDONLANG['verify_invalid'] = 'Ez a jóváhagyó link érvénytelen, már felhasználták, vagy lejárt. Ha új linkre van szükséged, írj az ügyfélszolgálatnak.';

$_ADDONLANG['statement_intro'] = 'Alulírott %s kijelentem, hogy elállok az alábbi szerződés(ek)től:';
$_ADDONLANG['statement_whole_order'] = 'A #%s rendelés egésze, azaz az alább felsorolt összes tétele';
$_ADDONLANG['statement_item'] = '%1$s: %2$s (rendelés #%3$s)';
$_ADDONLANG['statement_guest_ids'] = 'A szerződés azonosítására megadott adatok:';
$_ADDONLANG['statement_email'] = 'Az átvételi elismervényt a következő e-mail-címre kérem: %s';
$_ADDONLANG['statement_submitted'] = 'Elküldve: %s';
$_ADDONLANG['statement_reference'] = 'Nyilatkozat azonosítója: %s';

$_ADDONLANG['nav_label'] = 'Elállás a szerződéstől';
$_ADDONLANG['button_item'] = 'Elállás a szerződéstől';
$_ADDONLANG['button_item_help'] = 'Ez a szolgáltatás még az elállási időszakban van (határidő: %s).';
$_ADDONLANG['button_item_help_pending'] = 'Ettől a szolgáltatástól még elállhatsz: még nem indult el, az elállási határidő az elindításától számított 14. nap.';
$_ADDONLANG['ticket_subject'] = 'Elállás a szerződéstől – %s';
$_ADDONLANG['checkout_notice'] = 'A rendeléstől a 14 napos elállási időszakban indoklás nélkül, online is elállhatsz az Ügyfélportálon, az „%1$sElállás a szerződéstől%2$s” menüpontban.';
$_ADDONLANG['cart_ack_title'] = 'Elállási jog';
$_ADDONLANG['cart_excluded_notice'] = 'A kosaradban lévő alábbi tételekre nem vonatkozik az elállási jog: %s. A megrendelés elküldésével kifejezetten kéred e szolgáltatások teljesítésének azonnali megkezdését, és tudomásul veszed, hogy ezektől nem állhatsz el.';
$_ADDONLANG['cart_excluded_ack'] = 'Tudomásul veszem, hogy a fent felsorolt tételekre nem vonatkozik az elállási jog, és kérem a teljesítés azonnali megkezdését.';
$_ADDONLANG['cart_excluded_error'] = 'A rendelés leadásához jelöld be, hogy tudomásul veszed: a felsorolt tételekre nem vonatkozik az elállási jog.';
$_ADDONLANG['cart_domain_notice'] = 'A domainnév regisztrációja valós időben történik, a szolgáltatás a domainnév nyilvántartásba vételével teljes egészében teljesül. A megrendelés elküldésével kifejezetten kéred a teljesítés azonnali megkezdését, és tudomásul veszed, hogy a regisztráció megtörténtét követően elveszíted a 14 napos elállási, illetve felmondási jogodat.';
$_ADDONLANG['cart_domain_ack'] = 'Kérem a domainnév azonnali regisztrációját, és tudomásul veszem, hogy a regisztrációt követően elveszítem a 14 napos elállási, illetve felmondási jogomat.';
$_ADDONLANG['cart_domain_error'] = 'A rendelés leadásához jelöld be, hogy kéred a domainnév azonnali regisztrációját, és tudomásul veszed, hogy a regisztrációt követően elveszíted az elállási jogodat.';

$_ADDONLANG['date_format'] = 'Y. m. d.';
$_ADDONLANG['datetime_format'] = 'Y. m. d. H:i:s';
