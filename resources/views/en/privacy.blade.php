@extends('layouts.public')

@section('title', 'Privacy policy and personal data protection')
@section('meta_description', 'How Creatium Lab collects, uses and protects your personal data from the website, forms, chat and cookies, and what rights you have.')

@section('content')
@include('partials/page-header', ['heading' => 'Privacy policy'])

<section class="py-12 bg-white dark:bg-ink-950">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8 text-gray-700 leading-relaxed dark:text-gray-300">
        <p>This policy explains how we process your personal data when you use creatiumlab.com and send us an inquiry, in line with Regulation (EU) 2016/679 (GDPR) and the Bulgarian Personal Data Protection Act. The Bulgarian version of this policy prevails.</p>

        <div>
            <h2 class="text-xl font-bold text-gray-900 mb-2 dark:text-white">1. Who processes your data</h2>
            @php($details = array_filter([! empty($legal['eik']) ? 'company ID (EIK) ' . $legal['eik'] : null, ! empty($legal['address']) ? 'address ' . $legal['address'] : null]))
            <p>The data controller is <strong>{{ $legal['company'] }}</strong>@if($details), {{ implode(', ', $details) }}@endif. For questions about your personal data, write to <a href="mailto:{{ $contact['email'] }}" class="text-brand-600 underline dark:text-brand-300">{{ $contact['email'] }}</a>.</p>
        </div>

        <div>
            <h2 class="text-xl font-bold text-gray-900 mb-2 dark:text-white">2. What data we collect</h2>
            <ul class="list-disc pl-6 space-y-1">
                <li>The data you send us through the contact form. That is your name, phone number, email, your website if you give it, the services you are interested in, and your message if you write one.</li>
                @if(config('creatium.chat.enabled'))
                    <li>The messages you write in the chat on the site, and any details you choose to leave there (name, phone, email, business).</li>
                @endif
                <li>How you got to the site (for example from Google or from an ad), if the site receives it from your browser or from the link you followed. We store it with your inquiry so we know which channels work.</li>
                <li>Technical data needed to run and secure the site. That is the IP address and request data in the server logs.</li>
                <li>If we have written to you as a business, we keep the business name, its publicly listed email address, website and city, taken from public sources (your website, Google Maps or OpenStreetMap), and whether you clicked a link in our email (which link and when). We do not track whether you open the email. We also look for businesses in the United Kingdom, Ireland and the Netherlands, found in the same way on Google Maps and on their public websites, and we keep the same data. If the website shows that the business is a registered company, we also keep the text that shows it (for example "Ltd" or a company number).</li>
                <li>If we have looked you up on LinkedIn, we keep your name, job title, company and the contact details visible on your public profile. We process them under our legitimate interest (Art. 6(1)(f) GDPR) to offer you our services; you can object and ask us to delete your data by writing to {{ $contact['email'] }}.</li>
                @if(config('creatium.gtm_id'))
                    <li>Data about your visit from analytics and advertising tools, only if you have allowed them (see section 6).</li>
                @endif
            </ul>
        </div>

        <div>
            <h2 class="text-xl font-bold text-gray-900 mb-2 dark:text-white">3. Why and on what legal basis</h2>
            <ul class="list-disc pl-6 space-y-1">
                <li>To reply to your inquiry and send you an offer. This is based on your consent and on taking steps at your request before entering into a contract (Art. 6(1)(a) and (b) GDPR).</li>
                <li>For security and to prevent misuse of the site. This is based on our legitimate interest (Art. 6(1)(f) GDPR).</li>
                <li>For a single business email to a company whose website we think could be improved, and to know whether it was useful (clicks on its links). This is based on our legitimate interest (Art. 6(1)(f) GDPR). Every such email has an unsubscribe link; after you unsubscribe we do not write again and keep only the address so that we never write to it again.</li>
                <li>For businesses in the United Kingdom, Ireland and the Netherlands the legal basis is the same legitimate interest. In the United Kingdom we email only registered companies (Ltd, LLP, PLC), in Ireland only business addresses, and in the Netherlands we do not email without prior consent and call or write on LinkedIn instead. We find and shortlist businesses partly automatically, but every email is approved and sent by a person on our team.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-xl font-bold text-gray-900 mb-2 dark:text-white">4. How long we keep your data</h2>
            <p>Inquiries are kept for no more than 12 months after our last contact, unless we sign a contract. In that case the data is kept as long as the contract and accounting law require. Server logs are kept for a limited time.@if(config('creatium.chat.enabled')) Chat conversations are deleted automatically {{ config('creatium.chat.retention_days') }} days after the last message; contact details you leave in the chat are kept as an inquiry.@endif</p>
        </div>

        <div>
            <h2 class="text-xl font-bold text-gray-900 mb-2 dark:text-white">5. Who has access</h2>
            <p>We do not sell your data or share it with third parties for their marketing. Only our team members and the providers that help us operate (hosting, email and, with your consent, the tools in section 6) have access.@if(config('creatium.chat.enabled') && ($chatAi = \App\Support\Chat\ChatAssistant::providerName())) Chat replies are generated by a language model from {{ str_replace(['САЩ', 'Франция'], ['USA', 'France'], $chatAi) }}, which receives the conversation's messages as a data processor; their use for training models is switched off.@endif @if(\App\Support\Outreach\Replies\ReplyAgent::enabled()) If you reply to an email of ours, the answer may be written by our digital assistant with a language model from Anthropic (USA), which receives the text of your message as a data processor. The assistant always says what it is, and you can ask for a person to answer you.@endif @if(\App\Support\Turnstile::enabled()) The contact, quote and website check forms are protected from bots by Cloudflare Turnstile (Cloudflare, Inc.), which checks your browser without using advertising cookies.@endif</p>
        </div>

        <div id="cookies" class="scroll-mt-28">
            <h2 class="text-xl font-bold text-gray-900 mb-2 dark:text-white">6. Cookies and measurement</h2>
            <p>The site uses strictly necessary cookies (session and form protection against abuse). These do not require consent.</p>
            @if(config('creatium.gtm_id'))
                <p class="mt-3">We use <strong>Google Tag Manager</strong> to load analytics tools (such as Google Analytics 4 and Microsoft Clarity) and ad measurement tools (such as Meta Pixel). They set cookies and send their providers information about your visit (pages, device, approximate location from your IP address, submitted inquiry) <strong>only if you allow them</strong> in the cookie banner, separately for analytics and marketing. The legal basis is your consent (Art. 6(1)(a) GDPR).</p>
                <p class="mt-3">Google, Microsoft and Meta may transfer data to the United States. They are certified under the EU-US Data Privacy Framework and use standard contractual clauses.</p>
                <p class="mt-3">You can withdraw or change your consent at any time in <a href="#" data-cookie-settings class="text-brand-700 underline dark:text-brand-300">Cookie settings</a>.</p>
            @else
                <p class="mt-3">We do not use analytics or advertising cookies. If we start using them, we will ask for your consent and update our policies.</p>
            @endif
            <p class="mt-3">You will find the full list in the <a href="{{ lroute('cookies') }}" class="text-brand-700 underline dark:text-brand-300">Cookie policy</a>.</p>
        </div>

        <div>
            <h2 class="text-xl font-bold text-gray-900 mb-2 dark:text-white">7. Your rights</h2>
            <p>You have the right to access, rectify and erase your data, to restrict processing, to data portability and to object, and to withdraw your consent at any time. Write to us at the email above. You also have the right to lodge a complaint with the Bulgarian Commission for Personal Data Protection (<a href="https://www.cpdp.bg" class="text-brand-600 underline dark:text-brand-300" target="_blank" rel="noopener">www.cpdp.bg</a>); if you are in the United Kingdom, Ireland or the Netherlands, you can also contact your local authority (the ICO, the Data Protection Commission or the Autoriteit Persoonsgegevens).</p>
            <p class="mt-3">If we have contacted you as a business, you can object at any time with the unsubscribe link in our email or by writing to {{ $contact['email'] }}. We will stop at once and not write again, and if you ask, we will delete your data too.</p>
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400">Last updated 15 November 2026</p>
    </div>
</section>
@endsection
