<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Addons > Withdrawal from Contract: the statements, their details and the staff actions.
 * The admin area of the portal is English only.
 *
 * Output: $errors and $messages are plain text (escaped when shown); only the setup warnings,
 * built here from fixed text, carry HTML (their action buttons). A successful POST redirects
 * back (POST/redirect/GET), so reloading the page never repeats an action.
 */
final class AdminController
{
    const SESSION_CSRF = 'withdrawal_admin_csrf';
    const SESSION_FLASH = 'withdrawal_admin_flash';
    const PER_PAGE = 50;

    private string $link;
    private string $admin;
    /** @var string[] plain text */
    private array $messages = [];
    /** @var string[] plain text */
    private array $errors = [];

    public static function output(array $vars): void
    {
        (new self($vars))->handle();
    }

    private function __construct(array $vars)
    {
        $this->link = (string) $vars['modulelink'];
        $this->admin = $this->adminName();
    }

    private function handle(): void
    {
        $action = (string) ($_REQUEST['action'] ?? '');
        $id = (int) ($_REQUEST['id'] ?? 0);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!Csrf::check(self::SESSION_CSRF)) {
                $this->errors[] = 'The form expired. Please try again.';
            } else {
                try {
                    $this->post($action, $id);
                    $this->redirect($id ? ['action' => 'view', 'id' => $id] : []);
                } catch (\DomainException $e) {
                    $this->errors[] = $e->getMessage();
                } catch (\Throwable $e) {
                    $this->errors[] = 'Error: ' . $e->getMessage();
                    logActivity('Withdrawal admin error: ' . $e->getMessage());
                }
            }
        }
        $this->messages = array_merge($this->takeFlash(), $this->messages);

        $this->showWarnings();
        $this->flash();

        if ($action === 'view' && $id) {
            $this->view($id);
        } else {
            $this->listPage();
        }
    }

    // ------------------------------------------------------------------ actions

    private function post(string $action, int $id): void
    {
        switch ($action) {
            case 'install_templates':
                $added = EmailTemplates::install();
                $this->messages[] = $added ? 'Added: ' . implode(', ', $added) : 'All templates already exist.';
                logActivity('Withdrawal: e-mail templates installed by ' . $this->admin . ($added ? ': ' . implode(', ', $added) : ''));
                return;
            case 'insert_order_notice':
                $changed = EmailTemplates::insertNotice();
                $this->messages[] = $changed
                    ? 'Notice added to the "' . EmailTemplates::ORDER_CONFIRMATION . '" template: ' . implode(', ', $changed) . '.'
                    : 'The "' . EmailTemplates::ORDER_CONFIRMATION . '" template already has the notice in every language.';
                if ($changed) {
                    logActivity('Withdrawal: notice merge field added to the ' . EmailTemplates::ORDER_CONFIRMATION . ' template (' . implode(', ', $changed) . ') by ' . $this->admin);
                }
                return;
        }

        $declaration = $id ? Repository::find($id) : null;
        if (!$declaration) {
            throw new \DomainException('Statement not found.');
        }
        $clientId = (int) Input::post('client_id') ?: null;

        switch ($action) {
            case 'save':
                $status = Processing::tryFrom(Input::post('processing_status'));
                if (!$status) {
                    throw new \DomainException('Unknown status.');
                }
                $notes = trim(str_replace("\r\n", "\n", Input::post('admin_notes')));
                $changed = Withdrawals::setProcessing($declaration, $status, $notes, $this->admin);
                $this->messages[] = $changed ? 'Saved.' : 'Nothing changed.';
                return;
            case 'verify_manual':
                Withdrawals::verifyManually($declaration, $clientId, $this->admin, trim(Input::post('reason')));
                $this->messages[] = 'Marked as verified.';
                return;
            case 'resend_verification':
                Withdrawals::resendVerification($declaration, $clientId, $this->admin);
                $this->messages[] = 'Confirmation request sent to the registered address of the client account.';
                return;
            case 'resend_receipt':
                Withdrawals::resendReceipt($declaration, $this->admin);
                $this->messages[] = 'Receipt sent to ' . $declaration->email . '.';
                return;
            case 'open_ticket':
                Withdrawals::openTicket($declaration, 'admin ' . $this->admin);
                $this->messages[] = 'Ticket opened.';
                return;
        }
        throw new \DomainException('Unknown action.');
    }

    // ------------------------------------------------------------------ pages

    /** Setup problems, each with the button that fixes it where there is one (trusted HTML). */
    private function showWarnings(): void
    {
        $warnings = [];
        if (Config::departmentId() <= 0) {
            $warnings[] = 'No ticket department is selected in Setup &gt; Addon Modules &gt; Withdrawal from Contract: statements are stored and acknowledged, but no ticket is opened.';
        }
        try {
            $missing = EmailTemplates::missing();
            if ($missing) {
                $warnings[] = 'Missing e-mail templates: ' . Html::e(implode(', ', $missing)) . '. '
                    . $this->button('install_templates', 0, 'Install the missing templates', 'btn-xs btn-default');
            }
            $withoutNotice = EmailTemplates::ordersWithoutNotice();
            if ($withoutNotice) {
                $warnings[] = 'The "' . Html::e(EmailTemplates::ORDER_CONFIRMATION) . '" e-mail does not mention the withdrawal function yet ('
                    . Html::e(implode(', ', $withoutNotice)) . '). '
                    . $this->button('insert_order_notice', 0, 'Add <code>' . Html::e(EmailTemplates::NOTICE_MERGE_FIELD) . '</code> before the signature', 'btn-xs btn-default');
            }
        } catch (\Throwable $e) {
            $warnings[] = 'Could not check the e-mail templates: ' . Html::e($e->getMessage());
        }
        if (!Mailer::directAvailable()) {
            $warnings[] = 'The WHMCS mailer (WHMCS\Module\Mail::factory) is not available in this WHMCS version: receipts to guests and to other addresses than the account\'s cannot be sent automatically. Send them by hand, and update the module.';
        }
        foreach ($warnings as $html) {
            echo '<div class="errorbox">' . $html . '</div>';
        }
    }

    private function listPage(): void
    {
        $filters = [
            'processing' => Processing::tryFrom((string) ($_GET['processing'] ?? '')),
            'verification' => Verification::tryFrom((string) ($_GET['verification'] ?? '')),
            'source' => Source::tryFrom((string) ($_GET['source'] ?? '')),
            'q' => trim(Input::get('q')),
        ];
        $fromDate = $this->date((string) ($_GET['from'] ?? ''));
        $toDate = $this->date((string) ($_GET['to'] ?? ''));
        $filters['from'] = $fromDate ? Clock::toUtcString(new \DateTimeImmutable($fromDate . ' 00:00:00', Clock::local())) : '';
        $filters['to'] = $toDate ? Clock::toUtcString(new \DateTimeImmutable($toDate . ' 23:59:59', Clock::local())) : '';

        $page = max(0, (int) ($_GET['page'] ?? 0));
        [$rows, $total] = Repository::search($filters, $page, self::PER_PAGE);

        echo '<p>Statements sent with the online withdrawal function. Public address: <a href="' . Html::e(Config::publicUrl()) . '" target="_blank">'
            . Html::e(Config::publicUrl()) . '</a>. The module never cancels or refunds anything: process each statement by hand after it is verified, and refund within '
            . Withdrawals::REFUND_DAYS . ' days of submission to the original payment method.</p>';

        echo '<form method="get" action="addonmodules.php" class="form-inline" style="margin-bottom:15px">'
            . '<input type="hidden" name="module" value="' . Config::MODULE . '">'
            . $this->select('processing', ['' => 'Any status'] + $this->options(Processing::cases()), $filters['processing']?->value ?? '') . ' '
            . $this->select('verification', ['' => 'Any verification'] + $this->options(Verification::cases()), $filters['verification']?->value ?? '') . ' '
            . $this->select('source', ['' => 'Any source'] + $this->options(Source::cases()), $filters['source']?->value ?? '') . ' '
            . '<input type="date" name="from" class="form-control" value="' . Html::e($fromDate) . '" title="Submitted from"> '
            . '<input type="date" name="to" class="form-control" value="' . Html::e($toDate) . '" title="Submitted until"> '
            . '<input type="text" name="q" class="form-control" placeholder="Reference, name, e-mail, client id" value="' . Html::e($filters['q']) . '"> '
            . '<button type="submit" class="btn btn-primary">Filter</button> '
            . '<a href="' . Html::e($this->link) . '" class="btn btn-default">Reset</a>'
            . '</form>';

        echo '<div class="tablebg"><table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3"><tr>'
            . '<th>Reference</th><th>Submitted (' . Html::e(Clock::zoneName()) . ')</th><th>Source</th><th>Name / e-mail</th><th>Client</th><th>Items</th><th>Verification</th><th>Status</th><th>Ticket</th></tr>';
        if (!$rows) {
            echo '<tr><td colspan="9" align="center">No statements.</td></tr>';
        }
        foreach ($rows as $row) {
            $count = array_sum(array_map(fn ($order) => count($order['items']), Statement::orders($row)));
            echo '<tr>'
                . '<td><a href="' . Html::e($this->link . '&action=view&id=' . (int) $row->id) . '"><strong>' . Html::e($row->reference) . '</strong></a></td>'
                . '<td>' . Html::e(Clock::formatAdmin(Clock::fromUtc($row->submitted_at))) . '</td>'
                . '<td>' . (Source::of($row) === Source::Client ? 'Client' : 'Guest') . '</td>'
                . '<td>' . Html::e($row->name) . '<br><small>' . Html::e($row->email) . '</small></td>'
                . '<td>' . $this->clientLink(Repository::clientId($row), false) . '</td>'
                . '<td>' . ($count ?: ($row->identification ? 'described' : '-')) . '</td>'
                . '<td>' . $this->badge(Verification::of($row)) . '</td>'
                . '<td>' . $this->badge(Processing::from((string) $row->processing_status)) . '</td>'
                . '<td>' . $this->ticketLink($row) . '</td>'
                . '</tr>';
        }
        echo '</table></div>';

        $pages = (int) ceil($total / self::PER_PAGE);
        if ($pages > 1) {
            $params = array_filter([
                'module' => Config::MODULE,
                'processing' => $filters['processing']?->value,
                'verification' => $filters['verification']?->value,
                'source' => $filters['source']?->value,
                'q' => $filters['q'],
                'from' => $fromDate,
                'to' => $toDate,
            ], fn ($value) => $value !== null && $value !== '');
            echo '<p align="center">';
            for ($i = 0; $i < $pages; $i++) {
                echo $i === $page
                    ? ' <strong>' . ($i + 1) . '</strong> '
                    : ' <a href="addonmodules.php?' . Html::e(http_build_query($params + ['page' => $i])) . '">' . ($i + 1) . '</a> ';
            }
            echo '</p>';
        }
        echo '<p>' . $total . ' statement(s).</p>';
    }

    private function view(int $id): void
    {
        $row = Repository::find($id);
        if (!$row) {
            echo '<div class="errorbox">Statement not found.</div>';
            return;
        }
        $verification = Verification::of($row);
        $source = Source::of($row);
        $orders = Statement::orders($row);
        $submitted = Clock::fromUtc($row->submitted_at);
        $clientId = Repository::clientId($row);

        echo '<p><a href="' . Html::e($this->link) . '">&laquo; All statements</a></p>';
        echo '<h2>' . Html::e($row->reference) . ' <small>' . $this->badge($verification) . ' ' . $this->badge(Processing::from((string) $row->processing_status)) . '</small></h2>';

        if (!Repository::isIntact($row)) {
            echo '<div class="errorbox"><strong>Integrity check failed:</strong> the stored statement differs from what was submitted (the content hash does not match): it was changed in the database after submission.</div>';
        }
        if (!$verification->allowsProcessing()) {
            echo '<div class="alert alert-warning"><strong>Not verified yet.</strong> ' . StaffText::verification($row, false)
                . ' Nothing may be cancelled or refunded until then. The deadline is still met: it counts from the time of submission.</div>';
        }

        // the statement
        $sourceText = $source->label() . ($source === Source::Client
            ? ((int) $row->admin_id ? ' (admin #' . (int) $row->admin_id . ' logged in as the client)' : '')
            : ((int) $row->user_id ? ' (logged in as user #' . (int) $row->user_id . ', not the account owner)' : ''));
        echo '<div class="row"><div class="col-md-7">';
        echo '<h3>Statement</h3><table class="form" width="100%" cellspacing="2" cellpadding="3">'
            . $this->tr('Submitted', Html::e(Clock::formatAdmin($submitted) . ' ' . Clock::zoneName()) . ' <small>(' . Html::e($row->submitted_at) . ' UTC)</small>')
            . $this->tr('Refund due', 'by ' . Html::e(Clock::formatAdmin(Withdrawals::refundDue($row), false)) . ', to the original payment method')
            . $this->tr('Source', Html::e($sourceText))
            . $this->tr('Name', Html::e($row->name))
            . $this->tr('E-mail for the receipt', Html::e($row->email))
            . $this->tr('Client', $clientId
                ? $this->clientLink($clientId, true) . ($row->client_id ? '' : ' <small>(found from the data given; not proven until verified)</small>')
                : 'not identified')
            . $this->tr('Language', Html::e($row->language))
            . '</table>';

        if ($orders) {
            echo '<h3>Items</h3><table class="datatable" width="100%" cellspacing="1" cellpadding="3"><tr><th>Order</th><th>Item</th><th>Withdrawal period</th><th>In time</th></tr>';
            foreach ($orders as $order) {
                foreach ($order['items'] as $index => $item) {
                    $link = 'clientsservices.php?' . http_build_query(($clientId ? ['userid' => $clientId] : []) + [($item['type'] === 'addon' ? 'aid' : 'id') => (int) $item['id']]);
                    $inTime = Withdrawals::inTime($row, $item);
                    echo '<tr>'
                        . '<td>' . ($index === 0 ? '<a href="orders.php?action=view&amp;id=' . (int) $order['order_id'] . '">#' . Html::e($order['ordernum']) . '</a>' . (!empty($order['whole']) ? ' <span class="label label-info">whole order</span>' : '') : '') . '</td>'
                        . '<td>' . Html::e(ucfirst($item['type'])) . ': <a href="' . Html::e($link) . '">' . Html::e($item['label']) . '</a></td>'
                        . '<td>' . Html::e(StaffText::period($item)) . '</td>'
                        . '<td>' . ($inTime === null ? '<span class="label label-default">unknown</span>' : ($inTime ? '<span class="label label-success">yes</span>' : '<span class="label label-danger">late</span>')) . '</td>'
                        . '</tr>';
                }
            }
            echo '</table>';
        }

        $ids = Statement::identificationLines('english', Statement::identification($row));
        if ($ids) {
            echo '<h3>Contract as described by the consumer</h3>' . Html::list($ids);
        }

        echo '<h3>Full text (as submitted, in ' . Html::e($row->language) . ')</h3><pre style="white-space:pre-wrap">' . Html::e($row->statement) . '</pre>';

        echo '<h3>Technical</h3><table class="form" width="100%" cellspacing="2" cellpadding="3">'
            . $this->tr('IP address', Html::e($row->ip))
            . $this->tr('Browser', Html::e($row->user_agent))
            . $this->tr('Content hash', '<code>' . Html::e($row->content_hash) . '</code>')
            . '</table>';
        echo '</div>';

        // state and actions
        $matched = (int) $row->matched_client_id ?: '';
        echo '<div class="col-md-5">';
        echo '<h3>Processing</h3>';
        echo '<form method="post" action="' . Html::e($this->link . '&action=save&id=' . $id) . '">' . $this->csrfField()
            . '<div class="form-group"><label>Status</label>' . $this->select('processing_status', $this->options(Processing::cases()), (string) $row->processing_status) . '</div>'
            . '<div class="form-group"><label>Notes</label><textarea name="admin_notes" class="form-control" rows="6">' . Html::e($row->admin_notes) . '</textarea></div>'
            . '<button type="submit" class="btn btn-primary">Save</button></form>';

        echo '<h3>Verification</h3><p>' . StaffText::verification($row, false) . '</p>';
        if (!$verification->allowsProcessing()) {
            echo '<form method="post" action="' . Html::e($this->link . '&action=resend_verification&id=' . $id) . '" class="form-inline" style="margin-bottom:10px">' . $this->csrfField()
                . '<input type="number" name="client_id" class="form-control" style="width:110px" placeholder="Client id" value="' . $matched . '"> '
                . '<button type="submit" class="btn btn-default">Send a new confirmation link</button>'
                . '<br><small>The link goes to the registered e-mail address of the client account only.</small></form>';
            echo '<form method="post" action="' . Html::e($this->link . '&action=verify_manual&id=' . $id) . '">' . $this->csrfField()
                . '<div class="form-group"><label>Mark as verified by hand</label>'
                . '<input type="number" name="client_id" class="form-control" placeholder="Client id (optional)" value="' . $matched . '" style="margin-bottom:5px">'
                . '<input type="text" name="reason" class="form-control" placeholder="How was the client identified? (required)"></div>'
                . '<button type="submit" class="btn btn-warning">Mark as verified</button></form>';
        }

        $receipt = Receipt::of($row);
        echo '<h3>Receipt</h3><p>' . match ($receipt) {
            Receipt::Sent => 'Sent to ' . Html::e($row->email) . ' at ' . Html::e(Clock::formatAdmin(Clock::fromUtc($row->receipt_sent_at))),
            Receipt::Held => '<span class="label label-warning">held</span> sent without a captcha answer: if the statement is genuine, send the receipt.',
            default => '<span class="label label-danger">not sent</span> ' . Html::e($row->receipt_error),
        } . '</p>' . $this->button('resend_receipt', $id, $receipt === Receipt::Sent ? 'Send the receipt again' : 'Send the receipt', 'btn-default');

        echo '<h3>Ticket</h3><p>' . ((int) $row->ticket_id ? $this->ticketLink($row) : 'none ' . $this->button('open_ticket', $id, 'Open a ticket', 'btn-xs btn-default')) . '</p>';

        echo '<h3>Event log</h3><table class="datatable" width="100%" cellspacing="1" cellpadding="3"><tr><th>Time (' . Html::e(Clock::zoneName()) . ')</th><th>By</th><th>Event</th></tr>';
        foreach (Repository::events($id) as $event) {
            echo '<tr><td style="white-space:nowrap">' . Html::e(Clock::formatAdmin(Clock::fromUtc($event->created_at))) . '</td><td>' . Html::e($event->actor) . '</td><td><strong>'
                . Html::e($event->event) . '</strong>' . ((string) $event->details !== '' ? '<br><small>' . nl2br(Html::e($event->details)) . '</small>' : '') . '</td></tr>';
        }
        echo '</table>';
        echo '</div></div>';
    }

    // ------------------------------------------------------------------ helpers

    /** After a successful action: back to the page, with the messages kept for it. */
    private function redirect(array $query): void
    {
        if (headers_sent()) {
            return; // shown on this page instead
        }
        $_SESSION[self::SESSION_FLASH] = $this->messages;
        header('Location: ' . $this->link . ($query ? '&' . http_build_query($query) : ''), true, 303);
        exit;
    }

    /** @return string[] */
    private function takeFlash(): array
    {
        $messages = $_SESSION[self::SESSION_FLASH] ?? [];
        unset($_SESSION[self::SESSION_FLASH]);
        return is_array($messages) ? array_filter($messages, 'is_string') : [];
    }

    private function flash(): void
    {
        foreach ($this->errors as $error) {
            echo '<div class="errorbox">' . Html::e($error) . '</div>';
        }
        foreach ($this->messages as $message) {
            echo '<div class="successbox">' . Html::e($message) . '</div>';
        }
    }

    private function button(string $action, int $id, string $labelHtml, string $class): string
    {
        return '<form method="post" action="' . Html::e($this->link . '&action=' . $action . ($id ? '&id=' . $id : '')) . '" style="display:inline">'
            . $this->csrfField() . '<button type="submit" class="btn ' . $class . '">' . $labelHtml . '</button></form>';
    }

    private function select(string $name, array $options, string $selected): string
    {
        $html = '<select name="' . Html::e($name) . '" class="form-control">';
        foreach ($options as $value => $label) {
            $html .= '<option value="' . Html::e($value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . Html::e($label) . '</option>';
        }
        return $html . '</select>';
    }

    /** @param Processing[]|Verification[]|Source[] $cases @return array<string, string> value => label */
    private function options(array $cases): array
    {
        $labels = [];
        foreach ($cases as $case) {
            $labels[$case->value] = $case->label();
        }
        return $labels;
    }

    private function tr(string $label, string $valueHtml): string
    {
        return '<tr><td class="fieldlabel" width="30%">' . Html::e($label) . '</td><td class="fieldarea">' . $valueHtml . '</td></tr>';
    }

    private function badge(Verification|Processing $status): string
    {
        return '<span class="label label-' . $status->badge() . '">' . Html::e($status->label()) . '</span>';
    }

    private function ticketLink(object $row): string
    {
        return (int) $row->ticket_id
            ? '<a href="supporttickets.php?action=view&amp;id=' . (int) $row->ticket_id . '">#' . Html::e($row->ticket_tid) . '</a>'
            : '-';
    }

    private function clientLink(int $clientId, bool $withName): string
    {
        if (!$clientId) {
            return '-';
        }
        $label = '#' . $clientId;
        if ($withName) {
            $client = Capsule::table('tblclients')->where('id', $clientId)->first(['firstname', 'lastname', 'companyname', 'email']);
            $label .= ' ' . ($client
                ? trim(Html::decode($client->firstname) . ' ' . Html::decode($client->lastname))
                    . ($client->companyname ? ' (' . Html::decode($client->companyname) . ')' : '') . ', ' . $client->email
                : '(deleted)');
        }
        return '<a href="clientssummary.php?userid=' . $clientId . '">' . Html::e($label) . '</a>';
    }

    /** A yyyy-mm-dd date from the filter, or ''. */
    private function date(string $value): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }

    private function adminName(): string
    {
        try {
            $admin = (new \WHMCS\Authentication\CurrentUser())->admin();
            if ($admin) {
                return (string) $admin->username;
            }
        } catch (\Throwable $e) {
            // fall back to the session
        }
        $id = (int) ($_SESSION['adminid'] ?? 0);
        return $id ? (string) (Capsule::table('tbladmins')->where('id', $id)->value('username') ?: '#' . $id) : 'unknown';
    }

    private function csrfField(): string
    {
        $html = Csrf::field(self::SESSION_CSRF);
        // WHMCS's own admin CSRF token, in case the admin area checks it on POST
        if (function_exists('generate_token')) {
            $html .= generate_token('form');
        }
        return $html;
    }
}
