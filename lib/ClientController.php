<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * The public page index.php?m=withdrawal.
 *
 * - Logged-in account holder: the items within the withdrawal period, name and e-mail filled in.
 * - Anyone else: the guest form (name, e-mail, order/invoice number, domain, description).
 * - action=done: the statement just sent. action=verify: the account holder's confirmation link.
 */
final class ClientController
{
    const SESSION_CSRF = 'withdrawal_csrf';
    const SESSION_DONE = 'withdrawal_done';
    const SESSION_VERIFY = 'withdrawal_verify';

    /** The honeypot field: hidden from people, bots fill it in. Not a name autofill knows. */
    const HONEYPOT = 'withdrawal_hp';

    private string $language;
    /** @var array<string, string> */
    private array $strings;
    /** @var string[] */
    private array $errors = [];

    public static function dispatch(): array
    {
        return (new self())->handle();
    }

    private function __construct()
    {
        $this->language = Lang::current();
        $this->strings = Lang::strings($this->language);
    }

    private function handle(): array
    {
        $action = Input::get('action');
        $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

        try {
            if ($action === 'done') {
                return $this->donePage();
            }
            if ($action === 'verify') {
                return $isPost ? $this->verifySubmit() : $this->verifyPage();
            }
            $context = $this->context();
            if ($context['owner']) {
                return $isPost ? $this->submitClient($context) : $this->clientForm($context);
            }
            return $isPost ? $this->submitGuest($context) : $this->guestForm($context);
        } catch (\Throwable $e) {
            logActivity('Withdrawal: client page error: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
            return $this->page('error', ['message' => $this->strings[$action === 'verify' ? 'error_verify' : 'error_save']]);
        }
    }

    /** Who is visiting: the logged-in client account, and whether the user is its owner. */
    private function context(): array
    {
        $context = ['client' => null, 'user' => null, 'owner' => false, 'admin_id' => 0];
        try {
            $current = new \WHMCS\Authentication\CurrentUser();
            $client = $current->client();
            $user = $current->user();
        } catch (\Throwable $e) {
            return $context;
        }
        $context['client'] = $client;
        $context['user'] = $user;
        if (!$client) {
            return $context;
        }

        if ($current->isMasqueradingAdmin()) {
            // staff logged in as the client ("Login as Owner"): recorded with the admin id
            $context['owner'] = true;
            $admin = $current->admin();
            $context['admin_id'] = $admin ? (int) $admin->id : 0;
            return $context;
        }
        if ($user) {
            $context['owner'] = (bool) Capsule::table('tblusers_clients')
                ->where('auth_user_id', $user->id)
                ->where('client_id', $client->id)
                ->value('owner');
        }
        return $context;
    }

    // ------------------------------------------------------------------ logged-in account holder

    private function clientForm(array $context, array $values = []): array
    {
        $client = $context['client'];
        $item = Input::get('item');

        $values += [
            'name' => Lang::personName($this->language, Html::decode($client->firstname), Html::decode($client->lastname)),
            'email' => (string) $client->email,
            'items' => Eligibility::isItemKey($item) ? [$item] : [],
            'whole' => [],
            'other' => '',
        ];

        return $this->page('client', [
            'orders' => $this->ordersForTemplate(Eligibility::forClient((int) $client->id, $this->language)),
            'values' => $values,
            'accountEmail' => (string) $client->email,
        ]);
    }

    private function submitClient(array $context): array
    {
        $client = $context['client'];
        $ip = Input::ip();
        $values = [
            'name' => $this->text('name', Submission::MAX_NAME),
            'email' => $this->text('email', Submission::MAX_EMAIL),
            'items' => array_values(array_filter(Input::postList('items'), [Eligibility::class, 'isItemKey'])),
            'whole' => array_map('intval', Input::postList('whole')),
            'other' => $this->text('other', Submission::MAX_DETAILS, true),
        ];

        if (!Csrf::check(self::SESSION_CSRF)) {
            $this->errors = [$this->strings['error_csrf']];
            return $this->clientForm($context, $values);
        }
        if (!RateLimiter::allowed('client', $ip)) {
            $this->errors = [$this->strings['error_rate']];
            return $this->clientForm($context, $values);
        }

        $this->validateIdentity($values);
        $selection = Eligibility::select((int) $client->id, $this->language, $values['items'], $values['whole']);
        if ($selection['changed']) {
            $this->errors[] = $this->strings['error_items_changed'];
        } elseif (!$selection['orders'] && $values['other'] === '') {
            $this->errors[] = $this->strings['error_nothing_selected'];
        }
        if ($this->errors) {
            return $this->clientForm($context, $values);
        }

        $id = Withdrawals::submit(Submission::client(
            (int) $client->id,
            $context['user'] ? (int) $context['user']->id : 0,
            $context['admin_id'],
            $values['name'],
            $values['email'],
            $this->language,
            $selection['orders'],
            $values['other'],
            $ip,
            Input::userAgent(),
        ));
        RateLimiter::record('client', $ip);
        $this->finish($id);
    }

    // ------------------------------------------------------------------ guest form

    private function guestForm(array $context, array $values = []): array
    {
        $prefill = ['name' => '', 'email' => ''];
        $user = $context['client'] ? $context['user'] : null;
        if ($user) {
            // a user without owner rights on the account: fill in what we know about them
            $prefill = [
                'name' => Lang::personName($this->language, Html::decode($user->first_name), Html::decode($user->last_name)),
                'email' => (string) $user->email,
            ];
        }
        $values += $prefill + ['order' => '', 'invoice' => '', 'domain' => '', 'details' => ''];
        $captcha = Captcha::pageConfig($this->language, $this->strings['error_captcha']);

        return $this->page('guest', [
            'values' => $values,
            'notOwner' => (bool) $context['client'],
            'honeypot' => self::HONEYPOT,
            // not "captcha": the theme's header uses that variable for WHMCS's own captcha object
            'withdrawalCaptcha' => $captcha,
            'withdrawalCaptchaJson' => $captcha ? json_encode($captcha, JSON_UNESCAPED_UNICODE) : '',
        ]);
    }

    private function submitGuest(array $context): array
    {
        $ip = Input::ip();
        $values = [
            'name' => $this->text('name', Submission::MAX_NAME),
            'email' => $this->text('email', Submission::MAX_EMAIL),
            'order' => $this->text('order', Submission::MAX_SHORT),
            'invoice' => $this->text('invoice', Submission::MAX_SHORT),
            'domain' => $this->text('domain', Submission::MAX_SHORT),
            'details' => $this->text('details', Submission::MAX_DETAILS, true),
        ];

        if (Input::post(self::HONEYPOT) !== '') {
            // logged (but not flooded) so that a browser autofilling it would be noticed
            if (RateLimiter::allowed('captcha_fail', $ip)) {
                logActivity('Withdrawal: guest form refused, the hidden honeypot field was filled in (a bot, or browser autofill)');
            }
            RateLimiter::record('captcha_fail', $ip);
            $this->errors = [$this->strings['error_csrf']];
            return $this->guestForm($context, $values);
        }
        if (!Csrf::check(self::SESSION_CSRF)) {
            $this->errors = [$this->strings['error_csrf']];
            return $this->guestForm($context, $values);
        }
        if (!RateLimiter::allowed('guest', $ip) || !RateLimiter::allowed('captcha_fail', $ip)) {
            $this->errors = [$this->strings['error_rate']];
            return $this->guestForm($context, $values);
        }

        $this->validateIdentity($values);
        if ($values['order'] === '' && $values['invoice'] === '' && $values['domain'] === '' && $values['details'] === '') {
            $this->errors[] = $this->strings['error_guest_contract'];
        }
        if ($this->errors) {
            return $this->guestForm($context, $values);
        }

        $captcha = Captcha::verify($_POST, $ip);
        if ($captcha === Captcha::RESULT_INVALID
            || ($captcha === Captcha::RESULT_MISSING && !RateLimiter::allowed('held', RateLimiter::ALL_ADDRESSES))) {
            RateLimiter::record('captcha_fail', $ip);
            $this->errors = [$this->strings['error_captcha']];
            return $this->guestForm($context, $values);
        }
        if ($captcha === Captcha::RESULT_MISSING) {
            RateLimiter::record('held', RateLimiter::ALL_ADDRESSES);
        }

        $id = Withdrawals::submit(Submission::guest(
            $context['user'] ? (int) $context['user']->id : 0,
            $values['name'],
            $values['email'],
            $this->language,
            array_intersect_key($values, Statement::IDENTIFICATION_FIELDS),
            $ip,
            Input::userAgent(),
            $captcha,
        ));
        RateLimiter::record('guest', $ip);
        $this->finish($id);
    }

    // ------------------------------------------------------------------ after sending

    /**
     * Sends the consumer to the confirmation page, then, with the response already delivered,
     * sends the confirmation request and opens the ticket. Doing those after the response keeps
     * the response time the same whether or not a guest's data matched an account.
     */
    private function finish(int $id): never
    {
        $_SESSION[self::SESSION_DONE] = $id;
        header('Location: ' . Config::pageUrl(['action' => 'done']), true, 303);
        self::finishResponse();
        Withdrawals::afterSubmit($id);
        exit;
    }

    /** Delivers the response now, where the server allows it, and keeps running. */
    private static function finishResponse(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        while (ob_get_level() > 0 && @ob_end_clean()) {
            // nothing of the page goes out with a redirect
        }
        ignore_user_abort(true);
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            flush();
        }
    }

    private function donePage(): array
    {
        $id = (int) ($_SESSION[self::SESSION_DONE] ?? 0);
        $declaration = $id ? Repository::find($id) : null;
        if (!$declaration) {
            header('Location: ' . Config::pageUrl(), true, 303);
            exit;
        }

        return $this->page('done', [
            'doneText' => sprintf(
                $this->strings['done_text'],
                Html::e($declaration->reference),
                Html::e(Clock::formatLocal(Clock::fromUtc($declaration->submitted_at), (string) $declaration->language))
            ),
            'statementHtml' => Html::text((string) $declaration->statement),
            'isGuest' => Source::of($declaration) === Source::Guest,
            'receipt' => Receipt::of($declaration)->value,
        ]);
    }

    // ------------------------------------------------------------------ confirmation link

    /**
     * The link in the e-mail carries the one-time code. It is moved into the session and the
     * page is reloaded without it, so the code never appears in the address of a rendered page
     * (where analytics or chat scripts could pick it up) or in a referrer.
     */
    private function verifyPage(): array
    {
        $code = Input::get('code');
        if ($code !== '') {
            $_SESSION[self::SESSION_VERIFY] = $code;
            header('Referrer-Policy: no-referrer');
            header('Location: ' . Config::pageUrl(['action' => 'verify']), true, 303);
            exit;
        }
        $declaration = Repository::findPendingByToken($this->verifyToken());
        return $declaration ? $this->verifyForm($declaration) : $this->page('verify_invalid');
    }

    private function verifySubmit(): array
    {
        $ip = Input::ip();
        if (!RateLimiter::allowed('verify', $ip)) {
            return $this->page('verify_invalid', ['message' => $this->strings['error_rate']]);
        }
        RateLimiter::record('verify', $ip);

        $token = $this->verifyToken();
        $declaration = Repository::findPendingByToken($token);
        if (!$declaration) {
            return $this->page('verify_invalid');
        }
        if (!Csrf::check(self::SESSION_CSRF)) {
            $this->errors = [$this->strings['error_csrf']];
            return $this->verifyForm($declaration);
        }
        if (!Withdrawals::confirm($declaration, $token)) {
            return $this->page('verify_invalid');
        }
        unset($_SESSION[self::SESSION_VERIFY]);
        return $this->page('verify_done');
    }

    /** What the account holder confirms: the items and the identifying details, not the sender's free text. */
    private function verifyForm(object $declaration): array
    {
        $identification = Statement::identification($declaration);
        $lines = [
            sprintf($this->strings['statement_reference'], $declaration->reference),
            sprintf($this->strings['statement_submitted'], Clock::formatLocal(Clock::fromUtc($declaration->submitted_at), $this->language)),
            $this->strings['field_name'] . ': ' . $declaration->name,
            $this->strings['field_email'] . ': ' . $declaration->email,
        ];
        return $this->page('verify', [
            'summary' => array_merge(
                $lines,
                Statement::itemLines($this->language, Statement::orders($declaration)),
                Statement::identificationLines($this->language, $identification, false)
            ),
            'detailsHidden' => Statement::hasDetails($identification),
        ]);
    }

    private function verifyToken(): string
    {
        $token = $_SESSION[self::SESSION_VERIFY] ?? '';
        return is_string($token) ? $token : '';
    }

    // ------------------------------------------------------------------ helpers

    private function page(string $mode, array $vars = []): array
    {
        $title = $this->strings['page_title'];
        return [
            'pagetitle' => $title,
            'breadcrumb' => [Config::pageUrl() => $title],
            'templatefile' => 'clientarea',
            'requirelogin' => false,
            'forcessl' => false,
            'vars' => $vars + [
                'mode' => $mode,
                'L' => $this->strings,
                'errors' => $this->errors,
                'csrfField' => Csrf::FIELD,
                'csrf' => Csrf::token(self::SESSION_CSRF),
                'formAction' => Config::pageUrl(),
                'verifyAction' => Config::pageUrl(['action' => 'verify']),
                'loginHint' => sprintf($this->strings['login_hint'], 'login.php'),
                'message' => '',
            ],
        ];
    }

    private function validateIdentity(array $values): void
    {
        if ($values['name'] === '') {
            $this->errors[] = $this->strings['error_name'];
        }
        if ($values['email'] === '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = $this->strings['error_email'];
        }
    }

    private function text(string $field, int $max, bool $multiline = false): string
    {
        $value = Input::clean(Input::post($field), $multiline);
        if (mb_strlen($value) > $max) {
            $this->errors[] = $this->strings['error_too_long'];
            $value = mb_substr($value, 0, $max);
        }
        return $value;
    }

    /** Orders and items for the template, with the deadline in the visitor's language. */
    private function ordersForTemplate(array $orders): array
    {
        $result = [];
        foreach ($orders as $order) {
            $result[] = [
                'id' => $order['order_id'],
                'heading' => sprintf($this->strings['order_heading'], $order['ordernum'], Clock::formatLocal(Clock::fromUtc($order['order_date']), $this->language, false)),
                'items' => array_map(function ($item) {
                    $deadline = Clock::fromUtc($item['deadline']);
                    return [
                        'key' => $item['key'],
                        'type' => $this->strings['type_' . $item['type']],
                        'label' => $item['label'],
                        'deadline' => $deadline
                            ? sprintf($this->strings['deadline'], Clock::formatLocal($deadline, $this->language, false))
                            : $this->strings['deadline_pending'],
                    ];
                }, array_values($order['items'])),
            ];
        }
        return $result;
    }
}
