<?php

namespace App\Console\Commands;

use App\Mail\MailTestMail;
use App\Support\Outreach\Mailboxes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestMail extends Command
{
    protected $signature = 'creatium:test-mail {to? : Получател (по подразбиране адресът за известия за запитвания)} {--mailer= : Мейлър за проверка, напр. outreach или outreach_1 (пощенска кутия за първи писма)}';

    protected $description = 'Send a test email to check that the site can really send mail';

    public function handle(): int
    {
        $to = $this->argument('to') ?: config('creatium.notify_email');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Невалиден имейл адрес: ' . $to);

            return self::FAILURE;
        }

        $mailer = config('mail.default');
        if ($chosen = $this->option('mailer')) {
            if (! is_array(config("mail.mailers.{$chosen}")) || blank(config("mail.mailers.{$chosen}.host")) && $chosen !== 'log' && $chosen !== 'array') {
                $this->error("Мейлърът '{$chosen}' не е настроен (няма такъв или няма хост). За кутиите: OUTREACH_MAILBOXES и OUTREACH_MAIL_N_* в .env, после php artisan config:cache.");

                return self::FAILURE;
            }
            $mailer = $chosen;
        }
        $this->line("Изпращане през '$mailer' към $to ...");

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("MAIL_MAILER=$mailer: писмата само се записват в лога и НЕ се изпращат. Настройте SMTP (bash deploy/configure-mail.sh).");
        }

        try {
            $message = new MailTestMail();
            // Кутия за първи писма пише от собствения си адрес (иначе доставчикът може да откаже чужд подател).
            if ($box = collect(Mailboxes::all())->first(fn ($mb) => $mb['mailer'] === $mailer && filled($mb['address']))) {
                $message->from($box['address'], $box['name']);
            }
            $this->option('mailer') ? Mail::mailer($mailer)->to($to)->send($message) : Mail::to($to)->send($message);
        } catch (\Throwable $e) {
            $this->error('Неуспех: ' . $e->getMessage());

            if (str_contains($e->getMessage(), '535') || str_contains($e->getMessage(), 'BadCredentials')) {
                $this->newLine();
                $this->warn('Google не приема входа. Най-честите причини:');
                $this->line(' 1. Грешна парола. Нужна е ПАРОЛА НА ПРИЛОЖЕНИЕ (16 малки букви), не паролата на акаунта.');
                $this->line('    Пишете я внимателно: телефонната клавиатура слага главна буква или поправя думи.');
                $this->line(' 2. Паролата е създадена за друг акаунт. Трябва да е за същия акаунт, с който влизате (MAIL_USERNAME).');
                $this->line(' 3. Няма двустепенна проверка или админът на Workspace не разрешава пароли на приложения.');
                $this->line(' 4. Входът е с псевдоним (напр. info@), а не с потребител. Влезте с основния акаунт team@:');
                $this->line('    bash deploy/configure-mail.sh smtp.gmail.com team@creatiumlab.com');
            }

            return self::FAILURE;
        }

        $this->info(str_starts_with($mailer, 'smtp') || str_starts_with($mailer, 'outreach') ? 'Писмото е предадено на SMTP сървъра. Проверете пощата (и спама).' : 'Готово (но не е реално изпратено, виж предупреждението).');

        return self::SUCCESS;
    }
}
