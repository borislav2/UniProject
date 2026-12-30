# Creatium Lab, context for the marketing skills

Short on purpose: the live facts are in code, read them there and do not copy numbers here.

- **Who**: agency of three people (Борислав, Владимир, Мария), works online with small and medium businesses in all of Bulgaria. Bulgarian first, English under `/en`.
- **What we sell**: monthly packages. Names, prices, contents and guarantee are in `plans` (`config/creatium.php`, admin overrides win, read with `site('plans')` or `App\Support\GPlans`). Services are in `service_pages`, FAQ in `questions`.
- **Who buys**: local service businesses. Industries in `industry_pages`, phrases they search in `tools/blog/ICP-KEYWORDS.md` (hypotheses, no volumes).
- **Proof we have**: two public client sites, lasepro.bg and pokrivi-burgas.eu (`case_studies`). No reviews, no measured results. The industry sites under `/demo` are not clients, never present them as such.
- **Main action**: the contact form (`generate_lead`). Second: the free website check. Also phone, Viber and Kreo chat.
- **Channels**: cold letters (`config/outreach_letters.php`, `App\Support\Outreach\*`), calls (`App\Support\Admin\SalesScripts`), blog, LinkedIn by hand.
- **Tracking**: `partials/gtm-head`, `partials/track-events`; tags live in GTM.

## Our rules win over the skills

1. Copy: no dashes or colons in visible text, no invented results, clients, reviews, scarcity or deadlines, no promised positions, no reply time promise, the consultation is never called free. Full list in `CLAUDE.md`.
2. Nothing is sent, published or changed in an ad, GTM or social account by a skill. Drafts only, a person approves.
3. Cold letters go only through `Outreach\Sender` with its channel and unsubscribe rules.
4. The skills name partner tools (some are partners of their author). That is not a recommendation: no new paid tool without the owners.
5. Never send client or lead data to an outside service.
