<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * The module's e-mails (see EmailTemplates):
 *
 * - Receipt, to the address given in the statement. To a client account's own address it goes
 *   through the SendEmail API, which logs it in the client's e-mail history.
 * - Confirmation request, to the registered address of the account, and only there: SendEmail
 *   would also copy it to the account's contacts that receive general e-mails, and the one-time
 *   link must reach the account holder only.
 *
 * WHMCS has no documented way to mail one given address, so those mails go through the WHMCS
 * mailer itself (WHMCS\Mail\Message, documented; WHMCS\Module\Mail::factory(), not documented,
 * the call certified modules use) and are saved to the client's e-mail history where there is a
 * client. When that call is not available after a WHMCS update, a receipt is marked as failed
 * (the activity log and the ticket say so, staff send it by hand), and a confirmation request
 * falls back to SendEmail.
 *
 * All merge field values are HTML-escaped here; the templates print them as they are.
 */
final class Mailer
{
    /** @return array{ok: bool, via: string, error: string} */
    public static function sendReceipt(object $declaration): array
    {
        $language = (string) $declaration->language;
        $vars = self::mergeFields($declaration, $language, true);

        $clientId = (int) $declaration->client_id;
        if ($clientId > 0 && self::isAccountAddress($clientId, (string) $declaration->email)) {
            return self::sendEmailApi(EmailTemplates::RECEIPT, $clientId, $vars);
        }

        // a logged-in client's receipt to another address still goes into their e-mail history
        $vars += self::baseVars() + ['client_name' => Html::e($declaration->name)];
        return self::sendDirect(EmailTemplates::RECEIPT, $language, (string) $declaration->email, (string) $declaration->name, $vars, $clientId);
    }

    /** @return array{ok: bool, via: string, error: string} */
    public static function sendVerification(object $declaration, int $clientId, string $token, \DateTimeImmutable $expires): array
    {
        $client = Capsule::table('tblclients')->where('id', $clientId)->first(['firstname', 'lastname', 'companyname', 'email']);
        if (!$client || trim((string) $client->email) === '') {
            return ['ok' => false, 'via' => 'WHMCS mailer', 'error' => 'client #' . $clientId . ' has no e-mail address'];
        }
        $language = Lang::forClient($clientId);
        // the account holder sees what is withdrawn from, but not free text written by the sender
        $vars = self::mergeFields($declaration, $language, false) + [
            'withdrawal_verify_url' => Html::e(Config::publicUrl(['action' => 'verify', 'code' => $token])),
            'withdrawal_verify_expires' => Html::e(Clock::formatLocal($expires, $language)),
        ];

        if (!self::directAvailable()) {
            return self::sendEmailApi(EmailTemplates::VERIFICATION, $clientId, $vars);
        }
        $first = Html::decode($client->firstname);
        $last = Html::decode($client->lastname);
        $vars += self::baseVars() + [
            'client_id' => $clientId,
            'client_first_name' => Html::e($first),
            'client_last_name' => Html::e($last),
            'client_name' => Html::e(Lang::personName($language, $first, $last)),
            'client_company_name' => Html::e(Html::decode($client->companyname)),
            'client_email' => Html::e($client->email),
        ];
        return self::sendDirect(EmailTemplates::VERIFICATION, $language, trim((string) $client->email), Lang::personName($language, $first, $last), $vars, $clientId);
    }

    public static function isAccountAddress(int $clientId, string $email): bool
    {
        $accountEmail = (string) Capsule::table('tblclients')->where('id', $clientId)->value('email');
        return $accountEmail !== '' && strcasecmp(trim($accountEmail), trim($email)) === 0;
    }

    public static function directAvailable(): bool
    {
        return class_exists('\WHMCS\Mail\Template') && class_exists('\WHMCS\Mail\Message')
            && class_exists('\WHMCS\Module\Mail') && is_callable(['\WHMCS\Module\Mail', 'factory']);
    }

    /**
     * Merge fields of a statement.
     *
     * @param bool $full false for the confirmation request: no full text, no free text
     */
    private static function mergeFields(object $declaration, string $language, bool $full): array
    {
        $identification = Statement::identification($declaration);
        return [
            'withdrawal_reference' => Html::e($declaration->reference),
            'withdrawal_name' => Html::e($declaration->name),
            'withdrawal_email' => Html::e($declaration->email),
            'withdrawal_submitted' => Html::e(Clock::formatLocal(Clock::fromUtc($declaration->submitted_at), $language)),
            'withdrawal_items' => Html::list(Statement::itemLines($language, Statement::orders($declaration))),
            'withdrawal_identification' => Html::list(Statement::identificationLines($language, $identification, $full)),
            'withdrawal_has_details' => !$full && Statement::hasDetails($identification) ? '1' : '',
            'withdrawal_statement' => $full ? Html::text((string) $declaration->statement) : '',
            'withdrawal_url' => Html::e(Config::publicUrl()),
        ];
    }

    private static function sendEmailApi(string $template, int $clientId, array $vars): array
    {
        try {
            Api::call('SendEmail', [
                'messagename' => $template,
                'id' => $clientId,
                'customvars' => base64_encode(serialize($vars)),
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'via' => 'SendEmail', 'error' => $e->getMessage()];
        }
        return ['ok' => true, 'via' => 'SendEmail', 'error' => ''];
    }

    private static function sendDirect(string $templateName, string $language, string $to, string $toName, array $vars, int $logClientId): array
    {
        try {
            if (!self::directAvailable()) {
                throw new \RuntimeException('the WHMCS mail classes are not available');
            }
            $template = EmailTemplates::find($templateName, $language);
            if (!$template) {
                throw new \RuntimeException('e-mail template "' . $templateName . '" not found');
            }
            if ($template->disabled) {
                throw new \RuntimeException('e-mail template "' . $templateName . '" is disabled');
            }

            $message = \WHMCS\Mail\Message::createFromTemplate($template);
            $body = Renderer::render($message->applyGlobalWrapper((string) $template->message), $vars);

            foreach (['to', 'cc', 'bcc'] as $type) {
                $message->clearRecipients($type);
            }
            $message->addRecipient('to', $to, $toName);
            $message->setSubject(Renderer::render((string) $template->subject, $vars));
            $message->setBodyAndPlainText($body);
            if (!$message->getFromEmail()) {
                $message->setFromEmail(Config::system('SystemEmailsFromEmail', Config::system('Email')));
            }
            if (!$message->getFromName()) {
                $message->setFromName(Html::decode(Config::system('SystemEmailsFromName', Config::system('CompanyName'))));
            }

            \WHMCS\Module\Mail::factory()->send($message);
        } catch (\Throwable $e) {
            return ['ok' => false, 'via' => 'WHMCS mailer', 'error' => $e->getMessage()];
        }

        if ($logClientId > 0) {
            try {
                $message->saveToEmailLog($logClientId);
            } catch (\Throwable $e) {
                logActivity('Withdrawal: an e-mail was sent but could not be added to the e-mail history: ' . $e->getMessage(), $logClientId);
            }
        }
        return ['ok' => true, 'via' => 'WHMCS mailer', 'error' => ''];
    }

    /** Merge fields WHMCS itself provides in every e-mail, for the mails sent directly. */
    private static function baseVars(): array
    {
        $company = Html::e(Html::decode(Config::system('CompanyName')));
        $url = Html::e(Config::systemUrl());
        return [
            'company_name' => $company,
            'companyname' => $company,
            'company_domain' => Html::e(Config::system('Domain')),
            'company_logo_url' => Html::e(Config::system('LogoURL')),
            'whmcs_url' => $url,
            'whmcs_link' => '<a href="' . $url . '">' . $url . '</a>',
            // stored HTML-escaped by WHMCS, with line breaks
            'signature' => nl2br(Config::system('Signature'), false),
            'charset' => 'utf-8',
        ];
    }
}
