<?php

namespace App\Console\Commands;

use App\Support\EnvFile;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

/**
 * Свързва сайта с личен профил или със страницата на фирмата в LinkedIn: записва в .env ключа за достъп (от инструмента за OAuth ключове
 * в LinkedIn Developer Portal, важи 60 дни), номера на профила или организацията и датата на изтичане.
 * За личен профил (права openid, profile, w_member_social) номерът се взима от LinkedIn, което проверява и ключа;
 * за страница (w_organization_social) нищо не се проверява по мрежата. Ключът се въвежда скрито.
 */
class LinkedInConnect extends Command
{
    protected $signature = 'creatium:linkedin-connect';

    protected $description = 'Connect the blog to a personal LinkedIn profile or the company page (stores the access token, id and expiry in .env)';

    public function handle(): int
    {
        $token = trim((string) $this->secret('Ключ за достъп (access token от Developer Portal → Tools → OAuth token generator; не се показва)'));
        $personal = $this->confirm('От личен профил ли да се публикува? (не = от страницата на фирмата)', true);
        $organization = trim((string) $this->ask('Номер на организацията (числото в адреса на страницата: linkedin.com/company/<число>/admin)' . ($personal ? ', за да се споменава фирмата; Enter = без' : ''), (string) config('services.linkedin.organization_id') ?: null));
        $default = now('Europe/Sofia')->addDays(60)->toDateString();
        $expires = trim((string) $this->ask('До кога важи ключът (ГГГГ-ММ-ДД)', $default));

        if ($token === '' || ! (ctype_digit($organization) || ($personal && $organization === ''))) {
            $this->error('Нужни са ключ и номер на организацията (само цифри).');

            return self::FAILURE;
        }
        if (! $this->validDate($expires)) {
            $this->error('Датата трябва да е във вида ГГГГ-ММ-ДД.');

            return self::FAILURE;
        }

        $person = '';
        if ($personal) {
            try {
                $response = Http::withToken($token)->acceptJson()->connectTimeout(10)->timeout(20)->get('https://api.linkedin.com/v2/userinfo');
            } catch (ConnectionException) {
                $this->error('LinkedIn не отговаря. Нищо не е записано, опитайте пак.');

                return self::FAILURE;
            }
            $person = (string) $response->json('sub');
            if (! $response->successful() || $person === '') {
                $this->error('LinkedIn не прие ключа (код ' . $response->status() . '). Нужни са правата openid, profile и w_member_social. Нищо не е записано.');

                return self::FAILURE;
            }
            $this->info('Профил: ' . $response->json('name'));
        }

        EnvFile::set(['LINKEDIN_PERSON_ID' => $person, 'LINKEDIN_ORGANIZATION_ID' => $organization, 'LINKEDIN_ACCESS_TOKEN' => $token, 'LINKEDIN_TOKEN_EXPIRES' => $expires]);
        if (app()->configurationIsCached()) {
            Artisan::call('config:cache');
        }

        $this->info("Записано. Статиите ще излизат в LinkedIn сами (новите веднага, по-старите по една на ден) до {$expires}.");
        $this->line('Проба веднага: php artisan creatium:linkedin-publish');
        $this->line('Подновете ключа преди тази дата със същата команда.');

        return self::SUCCESS;
    }

    private function validDate(string $value): bool
    {
        try {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && Carbon::createFromFormat('Y-m-d', $value)->format('Y-m-d') === $value;
        } catch (\Throwable) {
            return false;
        }
    }
}
