<?php

namespace Tests\Feature;

use App\Mail\OutreachFollowUpMail;
use App\Mail\OutreachMail;
use App\Models\OutreachProspect;
use App\Support\Outreach\LetterVariants;
use App\Support\Outreach\Signer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Първото писмо показва истински човек, една находка с начин да се оправи и честен изход. */
class OutreachTrustLetterTest extends TestCase
{
    use RefreshDatabase;

    private function bodies(OutreachMail $mail): array
    {
        $content = $mail->content();

        return [$mail->render(), view($content->text, $content->with)->render()];
    }

    public function test_every_finding_has_a_plain_fix_in_both_languages(): void
    {
        foreach (['bg', 'en'] as $language) {
            $data = config("outreach_letters.$language");
            $this->assertSame([], array_diff(array_keys($data['findings']), array_keys($data['fixes'])));
            foreach ($data['fixes'] as $key => $fix) {
                $this->assertSame([], PlainCopyTest::offences($fix), $fix);
                $this->assertSame($fix, LetterVariants::fix($data['findings'][$key][0][0], $language));
            }
            // Заглавията, които пише формата за ръчно писмо, също намират съвета си.
            foreach (OutreachProspect::findingHeadlines($language) as $headline) {
                $this->assertNotNull(LetterVariants::fix(str_replace(':s', '4', $headline), $language), $headline);
            }
            $this->assertNull(LetterVariants::fix('Нещо непознато', $language));
        }
    }

    public function test_the_first_letter_names_the_person_and_helps_and_the_reminder_is_the_last(): void
    {
        foreach (['bg', 'en'] as $language) {
            $p = OutreachProspect::create([
                'email' => "info@$language-firma.test", 'company' => 'Firma', 'website' => "https://$language-firma.test", 'country' => $language === 'bg' ? 'bg' : 'ie',
                'language' => $language, 'email_status' => 'verified', 'status' => 'new',
                'findings' => [['title' => 'Няма телефон за обаждане', 'detail' => 'x', 'status' => 'fail'], ['title' => 'Снимки без описание', 'detail' => 'x', 'status' => 'fail']],
            ]);
            $letter = LetterVariants::letter($p);
            $data = ['observation' => $letter['observation'], 'sender' => 'Борислав', 'first_date' => '20.12'];
            $fix = config("outreach_letters.$language.fixes.tel");
            foreach ($this->bodies(new OutreachMail($p, $data, $letter['subject'])) as $body) {
                $this->assertStringContainsString($language === 'bg' ? 'Казвам се Борислав Костадинов' : 'My name is Borislav Kostadinov', $body);
                $this->assertStringContainsString('linkedin.com/in/', $body);
                $this->assertStringContainsString($fix, $body);
                $this->assertStringContainsString($language === 'bg' ? 'дори да не работим заедно' : 'even if we never work together', $body);
                $this->assertDoesNotMatchRegularExpression('/София|Sofia/u', $body);
            }
            foreach ($this->bodies(new OutreachFollowUpMail($p, $data, $letter['subject'])) as $body) {
                $this->assertStringNotContainsString($fix, $body);
                $this->assertStringContainsString($language === 'bg' ? 'последното ми писмо' : 'my last email', $body);
            }
        }
    }

    public function test_only_a_team_member_gets_a_role_and_a_profile(): void
    {
        $this->assertNotNull(Signer::person('Владимир', 'bg')['linkedin'] ?? Signer::person('Владимир', 'bg')['role']);
        $this->assertSame(['name' => 'Борислав Петров', 'role' => null, 'linkedin' => null], Signer::person('Борислав Петров', 'bg'));
        $this->assertStringStartsWith('Пишем ви от Creatium Lab', Signer::intro('Екипът на Creatium Lab', 'bg'));
    }
}
