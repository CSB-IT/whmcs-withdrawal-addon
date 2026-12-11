<?php
/**
 * Funkcija za odstop od pogodbe: slovenska besedila (tikanje).
 *
 * Oznaki (function_label, confirm_label) sta besedilo člena 11a(1) in (3) Direktive 2011/83/EU,
 * kot ga je vstavila Direktiva (EU) 2023/2673 (slovenska jezikovna različica).
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

$_ADDONLANG['function_label'] = 'Kliknite tukaj za odstop od pogodbe';
$_ADDONLANG['confirm_label'] = 'Potrdi odstop od pogodbe';
$_ADDONLANG['page_title'] = 'Odstop od pogodbe';

$_ADDONLANG['intro_client'] = 'Tukaj lahko v 14-dnevnem odstopnem roku odstopiš od naročenih storitev. Označi, od česa odstopaš, preveri ime in e-poštni naslov, nato klikni »Potrdi odstop od pogodbe«. Razloga ti ni treba navesti.';
$_ADDONLANG['intro_guest'] = 'Če se ne moreš prijaviti v portal za stranke, lahko izjavo o odstopu pošlješ tudi tukaj. Vpiši svoje ime, e-poštni naslov in kar veš o pogodbi (številko naročila, številko predračuna ali računa, ime domene), nato klikni »Potrdi odstop od pogodbe«. Razloga ti ni treba navesti.';
$_ADDONLANG['login_hint'] = 'Če imaš račun, se <a href="%s">prijavi</a> in samo izberi, od česa odstopaš.';
$_ADDONLANG['not_owner_notice'] = 'Seznam postavk v odstopnem roku vidi samo lastnik računa. Izjavo lahko vseeno pošlješ z obrazcem spodaj.';
$_ADDONLANG['what_happens'] = 'S pošiljanjem izjave se nič ne prekine samodejno: naši sodelavci jo obdelajo, vračilo pa nakažemo najpozneje v 14 dneh na prvotno plačilno sredstvo. Potrdilo o prejemu ti takoj pošljemo po e-pošti.';

$_ADDONLANG['section_items'] = 'Od česa odstopaš?';
$_ADDONLANG['section_identity'] = 'Tvoji podatki';
$_ADDONLANG['section_contract'] = 'Podatki o pogodbi';
$_ADDONLANG['no_items'] = 'Trenutno nimaš storitve v 14-dnevnem odstopnem roku, ki teče od njenega začetka. Če vseeno želiš odstopiti od pogodbe, jo opiši spodaj.';
$_ADDONLANG['order_heading'] = 'Naročilo št. %s, %s';
$_ADDONLANG['whole_order'] = 'Odstopam od celotnega naročila (od vseh tukaj navedenih postavk)';
$_ADDONLANG['deadline'] = 'odstopni rok: %s';
$_ADDONLANG['deadline_pending'] = 'še ni začeta; odstopni rok je 14 dni od začetka';
$_ADDONLANG['other_contract'] = 'Druga pogodba (neobvezno)';
$_ADDONLANG['other_contract_short'] = 'Druga pogodba';
$_ADDONLANG['other_contract_help'] = 'Če odstopaš od pogodbe, ki je ni na seznamu, jo opiši tukaj (na primer s številko naročila ali imenom domene).';

$_ADDONLANG['type_service'] = 'Storitev';
$_ADDONLANG['type_addon'] = 'Dodatek';

$_ADDONLANG['field_name'] = 'Ime';
$_ADDONLANG['field_email'] = 'E-poštni naslov za potrdilo o prejemu';
$_ADDONLANG['field_email_help'] = 'Na ta naslov pošljemo potrdilo o prejemu.';
$_ADDONLANG['field_order'] = 'Številka naročila';
$_ADDONLANG['field_invoice'] = 'Številka predračuna ali računa';
$_ADDONLANG['field_domain'] = 'Ime domene';
$_ADDONLANG['field_details'] = 'Opis pogodbe';
$_ADDONLANG['field_details_help'] = 'Opiši, za katero storitev ali domeno gre in kdaj si jo naročil. Dovolj je eno od zgornjih polj ali to.';
$_ADDONLANG['email_differs_notice'] = 'Če vpišeš drug e-poštni naslov od tistega v računu, pošljemo prošnjo za potrditev tudi na naslov računa. Tvoja izjava kljub temu velja kot oddana zdaj.';

$_ADDONLANG['error_csrf'] = 'Obrazec je potekel. Izpolni ga znova in ga ponovno pošlji.';
$_ADDONLANG['error_rate'] = 'S tega naslova je bilo poslanih preveč izjav. Poskusi znova čez eno uro ali piši naši podpori.';
$_ADDONLANG['error_captcha'] = 'Preverjanje ni uspelo. Poskusi znova.';
$_ADDONLANG['error_name'] = 'Vpiši svoje ime.';
$_ADDONLANG['error_email'] = 'Vpiši veljaven e-poštni naslov.';
$_ADDONLANG['error_nothing_selected'] = 'Označi postavko, od katere odstopaš, ali opiši pogodbo v polju »Druga pogodba«.';
$_ADDONLANG['error_items_changed'] = 'Seznam se je spremenil, odkar si odprl stran: nekatere označene postavke niso več v roku za odstop. Preveri seznam in izjavo pošlji znova. Drugo pogodbo lahko opišeš v polju »Druga pogodba«.';
$_ADDONLANG['error_guest_contract'] = 'Navedi vsaj en podatek o pogodbi: številko naročila, številko predračuna ali računa, ime domene ali opis.';
$_ADDONLANG['error_too_long'] = 'Eno od polj je predolgo.';
$_ADDONLANG['error_save'] = 'Izjave ni bilo mogoče shraniti. Poskusi znova ali jo pošlji naši podpori po e-pošti.';
$_ADDONLANG['error_verify'] = 'Potrditve ni bilo mogoče shraniti. Poskusi znova ali piši naši podpori.';

$_ADDONLANG['done_title'] = 'Tvojo izjavo o odstopu smo prejeli';
$_ADDONLANG['done_text'] = 'Oznaka tvoje izjave: <strong>%s</strong>. Čas pošiljanja: <strong>%s</strong>.';
$_ADDONLANG['done_receipt_sent'] = 'Potrdilo o prejemu smo poslali na vpisani e-poštni naslov.';
$_ADDONLANG['done_next'] = 'Naši sodelavci bodo izjavo obdelali in te po potrebi kontaktirali. Vračilo nakažemo najpozneje v 14 dneh na prvotno plačilno sredstvo.';
$_ADDONLANG['done_guest'] = 'Če bomo na podlagi tvojih podatkov lahko ugotovili račun stranke, bomo na e-poštni naslov računa poslali prošnjo za potrditev.';
$_ADDONLANG['done_statement'] = 'Tvoja izjava';
$_ADDONLANG['done_receipt_failed'] = 'Potrdila o prejemu trenutno ni bilo mogoče poslati po e-pošti. Tvoja izjava je kljub temu shranjena, potrdilo pa ti bodo naši sodelavci kmalu poslali. Do takrat shrani ali natisni to stran.';
$_ADDONLANG['done_receipt_held'] = 'Varnostno preverjanje (captcha) se v tvojem brskalniku ni izvedlo, zato ti bomo potrdilo o prejemu poslali po e-pošti po kratkem preverjanju naših sodelavcev. Tvoja izjava je shranjena s časom, prikazanim zgoraj. Do takrat shrani ali natisni to stran.';
$_ADDONLANG['done_print'] = 'To stran lahko tudi shraniš ali natisneš.';

$_ADDONLANG['verify_title'] = 'Potrditev izjave o odstopu';
$_ADDONLANG['verify_intro'] = 'Spodnja izjava o odstopu se nanaša na tvoj račun, vendar je bila poslana brez prijave ali navaja drug e-poštni naslov. Če si jo poslal ti ali je bila poslana v tvojem imenu, jo potrdi. Izjava velja kot oddana ob prvotnem času.';
$_ADDONLANG['verify_consequence'] = 'S potrditvijo odstopaš od navedene pogodbe oziroma pogodb: prekinili jih bomo in vrnili dolgovani znesek.';
$_ADDONLANG['verify_details_hidden'] = 'Izjava vsebuje tudi opis pogodbe, ki ga je napisal pošiljatelj. Tukaj ga ne prikazujemo; preverili ga bodo naši sodelavci.';
$_ADDONLANG['verify_button'] = 'Potrjujem izjavo';
$_ADDONLANG['verify_not_me'] = 'Če je nisi poslal ti, ne klikni ničesar in obvesti našo podporo. Brez tvoje potrditve na podlagi te izjave ne spremenimo ničesar.';
$_ADDONLANG['verify_done'] = 'Hvala, izjavo si potrdil. Naši sodelavci jo bodo obdelali.';
$_ADDONLANG['verify_invalid'] = 'Ta povezava za potrditev ni veljavna, je že bila uporabljena ali je potekla. Če potrebuješ novo povezavo, piši naši podpori.';

$_ADDONLANG['statement_intro'] = 'Spodaj podpisani %s izjavljam, da odstopam od naslednje pogodbe oziroma pogodb:';
$_ADDONLANG['statement_whole_order'] = 'Celotno naročilo št. %s, tj. vse spodaj navedene postavke';
$_ADDONLANG['statement_item'] = '%1$s: %2$s (naročilo št. %3$s)';
$_ADDONLANG['statement_guest_ids'] = 'Podatki za določitev pogodbe:';
$_ADDONLANG['statement_email'] = 'Potrdilo o prejemu prosim pošljite na: %s';
$_ADDONLANG['statement_submitted'] = 'Poslano: %s';
$_ADDONLANG['statement_reference'] = 'Oznaka izjave: %s';

$_ADDONLANG['nav_label'] = 'Kliknite tukaj za odstop od pogodbe';
$_ADDONLANG['button_item'] = 'Kliknite tukaj za odstop od pogodbe';
$_ADDONLANG['button_item_help'] = 'Ta storitev je še v odstopnem roku (do: %s).';
$_ADDONLANG['button_item_help_pending'] = 'Od te storitve lahko še odstopiš: še ni začeta, odstopni rok pa je 14 dni od začetka.';
$_ADDONLANG['ticket_subject'] = 'Odstop od pogodbe – %s';
$_ADDONLANG['checkout_notice'] = 'V 14-dnevnem odstopnem roku lahko od tega naročila odstopiš brez navedbe razloga, tudi prek spleta v portalu za stranke pod »%1$sKliknite tukaj za odstop od pogodbe%2$s«.';
$_ADDONLANG['cart_ack_title'] = 'Pravica do odstopa od pogodbe';
$_ADDONLANG['cart_excluded_notice'] = 'Za naslednje postavke v tvoji košarici pravica do odstopa od pogodbe ne velja: %s. Z oddajo naročila izrecno zahtevaš, da se izvajanje teh storitev začne takoj, in se zavedaš, da od njih ne moreš odstopiti.';
$_ADDONLANG['cart_excluded_ack'] = 'Zavedam se, da za zgoraj navedene postavke pravica do odstopa od pogodbe ne velja, in zahtevam, da se izvajanje začne takoj.';
$_ADDONLANG['cart_excluded_error'] = 'Za oddajo naročila potrdi, da se zavedaš, da za navedene postavke pravica do odstopa od pogodbe ne velja.';
$_ADDONLANG['cart_domain_notice'] = 'Registracija imena domene poteka v realnem času, storitev pa je v celoti opravljena z vpisom domene v register. Z oddajo naročila izrecno zahtevaš, da se izvajanje začne takoj, in se zavedaš, da po opravljeni registraciji izgubiš 14-dnevno pravico do odstopa od pogodbe.';
$_ADDONLANG['cart_domain_ack'] = 'Zahtevam takojšnjo registracijo imena domene in se zavedam, da po opravljeni registraciji izgubim 14-dnevno pravico do odstopa od pogodbe.';
$_ADDONLANG['cart_domain_error'] = 'Za oddajo naročila potrdi, da zahtevaš takojšnjo registracijo imena domene in se zavedaš, da po opravljeni registraciji izgubiš pravico do odstopa od pogodbe.';

$_ADDONLANG['date_format'] = 'd. m. Y';
$_ADDONLANG['datetime_format'] = 'd. m. Y H:i:s';
