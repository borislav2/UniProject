<?php

namespace App\Support\Outreach;

use App\Models\OutreachProspect;
use App\Support\Opportunities\PartnerPitch;

/**
 * Черновите за „За одобрение“: тема и наблюдение на езика на бизнеса, подготвени от проверката на сайта му.
 * Подготовката никога не изпраща нищо. draft_at означава „предложен за преглед от човек“ (или, при пълния автопилот, за проверка от охранителите).
 */
class Drafts
{
    /**
     * Подготвя черновата (преди нея, при нужда, и личния доклад за сайта). За бизнес, на когото не може да се пише по имейл (Markets::emailRule), няма писмо:
     * предлага се само за обаждане или LinkedIn. Връща false, ако няма от какво да се напише писмо.
     */
    public static function prepare(OutreachProspect $prospect, bool $withReport = true): bool
    {
        if (! $prospect->canBeEmailed()) {
            $prospect->forceFill(['draft_at' => now(), 'draft_subject' => null, 'draft_observation' => null])->save();

            return true;
        }

        // Агенция партньор: английско писмо за бял етикет вместо наблюдение за сайта (пазарите с английско писмо).
        if ($prospect->isPartner()) {
            if ($prospect->mailLanguage() === 'en') {
                $prospect->forceFill(['draft_at' => now(), 'draft_subject' => PartnerPitch::subject($prospect), 'draft_observation' => PartnerPitch::body($prospect)])->save();

                return true;
            }
            // Българска агенция: колегиално писмо с това, което открихме на сайта ѝ. Без находка няма повод да пишем.
            if ($withReport) {
                SiteReports::generate($prospect);
            }
            $letter = LetterVariants::peerLetter($prospect);
            if (! $letter) {
                return false;
            }
            $prospect->forceFill(['draft_at' => now(), 'draft_subject' => $letter['subject'], 'draft_observation' => $letter['observation'], 'draft_source' => 'template', 'auto_checked_at' => null, 'auto_rejected' => null])->save();

            return true;
        }

        // Личен доклад за сайта им (ADMIN-PLAN 1.1): един на 30 дни, само за бизнес с сайт, на който може да се пише. Автопилотът го пуска
        // сам и ограничено (Autopilot::prepareDrafts), затова му подава $withReport = false.
        if ($withReport) {
            SiteReports::generate($prospect);
        }

        // Писмо от Claude само при изрично включена настройка „Писма от Claude“ и ключ (плаща се), проверено от LetterValidator; иначе шаблонът.
        // При включен пълен автопилот шаблонът е LetterVariants (без API, до три находки, кратка тема, различен за всеки бизнес), за да минава
        // проверката на текста. Изключено, всичко е както преди.
        $letter = LetterWriter::enabled() ? app(LetterWriter::class)->write($prospect) : null;
        $source = $letter ? 'claude' : 'template';
        if (! $letter && FullAutopilot::configured()) {
            $letter = LetterWriter::template($prospect);
        }
        if (! $letter) {
            $observation = $prospect->suggestedObservation();
            if ($observation === '') {
                return false;
            }
            $letter = ['subject' => $prospect->defaultSubject(), 'observation' => $observation];
        }
        $prospect->forceFill(['draft_at' => now(), 'draft_subject' => $letter['subject'], 'draft_observation' => $letter['observation'],
            'draft_source' => $source, 'auto_checked_at' => null, 'auto_rejected' => null])->save();

        return true;
    }

    /** Една кратка реплика на български за това, което казва английското писмо, за да го следва целият екип. */
    public static function summaryBg(OutreachProspect $prospect): ?string
    {
        if ($prospect->mailLanguage() !== 'en') {
            return null;
        }
        if ($prospect->isPartner()) {
            return PartnerPitch::summaryBg();
        }
        $titles = [];
        foreach ($prospect->findings ?: [] as $finding) {
            if (OutreachProspect::findingTextEn($finding)) {
                $titles[] = mb_strtolower(rtrim((string) $finding['title'], '.'), 'UTF-8');
            }
        }

        $what = $titles
            ? 'казва, че при проверката на сайта са намерени ' . count($titles) . ' неща (' . implode('; ', array_slice($titles, 0, 3)) . ')'
            : 'казва, че сайтът е в добро състояние и предлага проста проверка в Google';

        return 'Писмото на английски представя Creatium Lab като малка агенция за сайтове, ' . $what . ', предлага безплатната проверка на сайта и кратък разговор.';
    }
}
