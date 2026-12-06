<?php

namespace App\Support\Outreach;

use App\Mail\OutreachMail;
use App\Models\OutreachProspect;
use App\Support\Admin\BusinessMatch;
use Illuminate\Support\Collection;

/**
 * Охранителите на пълния автопилот: чернова се праща без човек само ако мине ВСИЧКИ проверки. Връща кодове на причини (празно = минава).
 * Кодовете на текста са тези на LetterValidator. Всичко останало (квоти на кутиите, дневен таван, пауза между писмата, работно време)
 * решава Sender по обичайния път.
 */
class AutoGuardrails
{
    public const LABELS = [
        'no_draft' => 'Няма чернова с тема и текст.',
        'cannot_email' => 'На този адрес не може да се пише (статус, отписване или правило на пазара).',
        'email_status' => 'Адресът не е потвърден или публикуван от самия бизнес.',
        'score' => 'Оценката е под прага.',
        'talked' => 'Вече има контакт с този бизнес.',
        'partner' => 'Агенция партньор (отделно писмо).',
        'mail' => 'Писмото не се изгражда правилно или няма връзка за отписване.',
        'send_error' => 'Изпращането не успя.',
    ] + LetterValidator::LABELS;

    /**
     * @param ?Collection $matches  BusinessMatch за този бизнес, ако вече е зареден (forMany)
     * @return list<string>
     */
    public static function check(OutreachProspect $prospect, ?array $settings = null, ?Collection $matches = null): array
    {
        $settings ??= FullAutopilot::settings();
        $reasons = [];

        $subject = (string) $prospect->draft_subject;
        $observation = (string) $prospect->draft_observation;
        if (trim($subject) === '' || trim($observation) === '') {
            return ['no_draft'];
        }
        if (! $prospect->canBeEmailed()) {
            $reasons[] = 'cannot_email';
        }
        $allowed = $settings['allow_risky'] ? ['verified', 'published', 'risky'] : ['verified', 'published'];
        if (! in_array($prospect->email_status, $allowed, true)) {
            $reasons[] = 'email_status';
        }
        if ((int) $prospect->score < (int) $settings['min_score']) {
            $reasons[] = 'score';
        }
        if (BusinessMatch::talkedReason($matches ?? BusinessMatch::for($prospect))) {
            $reasons[] = 'talked';
        }
        if ($prospect->isPartner() && ! $settings['allow_partners']) {
            $reasons[] = 'partner';
        }

        $reasons = array_merge($reasons, LetterValidator::check($subject, $observation, LetterValidator::context($prospect)));

        // Рамката на писмото трябва да се изгради и да съдържа връзката за отписване на този бизнес.
        if (! in_array('cannot_email', $reasons, true)) {
            try {
                $html = (new OutreachMail($prospect, ['first_name' => $prospect->first_name, 'observation' => $observation, 'sender' => (string) config('creatium.outreach.full_autopilot.sender')], $subject))->render();
                if (! str_contains($html, '/otpisvane/' . $prospect->id)) {
                    $reasons[] = 'mail';
                }
            } catch (\Throwable) {
                $reasons[] = 'mail';
            }
        }

        return array_values(array_unique($reasons));
    }

    /** @param list<string> $codes */
    public static function describe(array $codes): string
    {
        return implode(' ', array_map(fn ($code) => self::LABELS[$code] ?? $code, $codes));
    }
}
