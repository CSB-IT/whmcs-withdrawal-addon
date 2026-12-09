<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * The module's two WHMCS e-mail templates (type General) and the notice in WHMCS's own
 * Order Confirmation template.
 *
 * The module's templates are created from email-templates/<name> - <file suffix>.html (first
 * line <!-- Subject: ... -->), only in the languages that are missing: existing templates are
 * never overwritten, so edits made in Setup > Email Templates stay.
 */
final class EmailTemplates
{
    const RECEIPT = 'Withdrawal Receipt';
    const VERIFICATION = 'Withdrawal Confirmation Request';
    const OWN = [self::RECEIPT, self::VERIFICATION];

    const ORDER_CONFIRMATION = 'Order Confirmation';
    /** Merge field of the pre-contractual notice, filled in by the EmailPreSend hook. */
    const NOTICE_FIELD = 'withdrawal_notice';
    const NOTICE_MERGE_FIELD = '{$withdrawal_notice}';

    /** @return string[] what was added, e.g. "Withdrawal Receipt (german)" */
    public static function install(): array
    {
        $added = [];
        foreach (self::OWN as $name) {
            foreach (Lang::LANGUAGES as $language) {
                if (self::exists($name, $language['template'])) {
                    continue;
                }
                $file = dirname(__DIR__) . '/email-templates/' . $name . ' - ' . $language['file'] . '.html';
                if (!is_file($file)) {
                    continue;
                }
                [$subject, $message] = self::parseFile($file);
                $now = date('Y-m-d H:i:s');
                Capsule::table('tblemailtemplates')->insert([
                    'type' => 'general',
                    'name' => $name,
                    'subject' => $subject,
                    'message' => $message,
                    'attachments' => '',
                    'fromname' => '',
                    'fromemail' => '',
                    'disabled' => 0,
                    'custom' => 1,
                    'language' => $language['template'],
                    'copyto' => '',
                    'blind_copy_to' => '',
                    'plaintext' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $added[] = $name . ' (' . Lang::templateLabel($language['template']) . ')';
            }
        }
        return $added;
    }

    /** @return string[] the module's templates missing in some language, e.g. "Withdrawal Receipt (german)" */
    public static function missing(): array
    {
        $missing = [];
        foreach (self::OWN as $name) {
            $languages = Capsule::table('tblemailtemplates')->where('name', $name)->pluck('language')->all();
            foreach (Lang::LANGUAGES as $language) {
                if (!in_array($language['template'], $languages, true)) {
                    $missing[] = $name . ' (' . Lang::templateLabel($language['template']) . ')';
                }
            }
        }
        return $missing;
    }

    /** @return string[] the languages of the Order Confirmation template without the notice */
    public static function ordersWithoutNotice(): array
    {
        return Capsule::table('tblemailtemplates')
            ->where('name', self::ORDER_CONFIRMATION)
            ->where('message', 'not like', '%' . self::NOTICE_MERGE_FIELD . '%')
            ->pluck('language')
            ->map(fn ($language) => Lang::templateLabel((string) $language))
            ->all();
    }

    /**
     * Puts the notice merge field before the signature of the Order Confirmation template, in
     * every language where it is missing.
     *
     * @return string[] the languages changed
     */
    public static function insertNotice(): array
    {
        $paragraph = '<p>' . self::NOTICE_MERGE_FIELD . '</p>';
        $signature = '<p>{$signature}</p>';
        $changed = [];
        foreach (Capsule::table('tblemailtemplates')->where('name', self::ORDER_CONFIRMATION)->get(['id', 'language', 'message']) as $row) {
            $message = (string) $row->message;
            if (strpos($message, self::NOTICE_MERGE_FIELD) !== false) {
                continue;
            }
            $position = strpos($message, $signature);
            $message = $position !== false
                ? substr_replace($message, $paragraph . "\n", $position, 0)
                : rtrim($message) . "\n" . $paragraph . "\n";
            Capsule::table('tblemailtemplates')->where('id', $row->id)->update([
                'message' => $message,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $changed[] = Lang::templateLabel((string) $row->language);
        }
        return $changed;
    }

    /** The template to render for a language, falling back to the master template. */
    public static function find(string $name, string $language): ?object
    {
        $query = fn (string $templateLanguage) => \WHMCS\Mail\Template::where('name', $name)->where('language', $templateLanguage)->first();
        return $query(Lang::templateLanguage($language)) ?: $query('') ?: null;
    }

    private static function exists(string $name, string $templateLanguage): bool
    {
        return Capsule::table('tblemailtemplates')->where('name', $name)->where('language', $templateLanguage)->exists();
    }

    /** @return array{0: string, 1: string} subject, HTML message */
    private static function parseFile(string $file): array
    {
        $content = str_replace("\r\n", "\n", (string) file_get_contents($file));
        $subject = '';
        if (preg_match('/^<!--\s*Subject:\s*(.*?)\s*-->\n?/', $content, $m)) {
            $subject = $m[1];
            $content = substr($content, strlen($m[0]));
        }
        return [$subject, trim($content) . "\n"];
    }
}
