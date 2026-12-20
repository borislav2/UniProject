Website Security Warning in the Browser and What to Do
website-security-warning-what-to-do
Your browser says the connection is not private on your site. The most common causes, how to tell them apart and what to ask your contractor.
---
One day a customer calls and says your website shows a red page warning that the connection is not private. They do not want to continue, and you have no idea what happened. If your website shows a security warning, the most important thing is not to panic and to work out which of a few well known causes is behind it.

The good news is that in most cases it does not mean the site was hacked. Most often a certificate has simply expired.

## What the warning means

When you open a site that starts with https, the browser checks a certificate, a kind of identity document for the site. If the document is valid you see a padlock. If it is not, the browser warns you and advises you not to continue. The warning does not say that someone stole data. It says that the browser cannot confirm it is in the right place.

## The most common causes

The most common cause is an expired certificate. Certificates have a limited lifetime, and most hosting providers renew them automatically. Sometimes the automatic renewal stops, for example after a change of hosting, after a change of DNS records, or when a former contractor switched off the service and nobody noticed.

The second cause is a certificate issued for a different name. For example the site has a certificate for the address without www, and the customer opens it with www. Then one version is fine and the other shows a warning.

The third cause is mixed content. The page itself is secure, but an image or a script loads from an old insecure address. The browser may then show that the page is only partly secure.

The fourth cause is a wrong date on the device. If a customer has a phone with a confused date, the certificate looks expired or not yet valid to it. This is rare, but it helps you avoid wasting time when only one person complains.

There is also a rarer case. If the warning is different and the browser says the site is dangerous or contains harmful software, it is about something else, connected to a hack or to security lists, and you need to act in a very different way.

## How to find out which one is yours

Open your site on a phone and on a computer. Click the warning or the symbol next to the address to see the details. The browser usually says clearly whether the certificate has expired and until which date it was valid. Take a screenshot, because it will save your contractor half an hour of questions.

Then try both addresses, with and without www. If one works and the other does not, the problem is in the address settings and not in the site.

## What to tell your contractor

Give them the three things you saw. What exactly the screen says, at which address it happens and since when. Ask who registered the certificate and whether it renews automatically. If your site has a maintenance plan, renewing the certificate is something that should be watched without you asking.

If you have no contractor and forgot which hosting you have, start from the domain. Ask the registrar where the domain points. Often the hosting is with the same company that registered the address.

## What not to do

Do not tell customers to click continue anyway. That trains them to ignore warnings, which is a bad habit for everyone. Do not buy an expensive certificate just because someone offers it on the phone. The free certificates that many hosting providers issue are perfectly enough for an ordinary small business site.

## How to keep it from happening again

Put a date in your calendar two weeks before the certificate and the domain expire and watch them together. If you have a maintenance plan, ask to be told when something is approaching its end.

If you are not sure your site is protected the way it should be, run the free [website check](/en/website-check), which also shows the state of the certificate. For continuous monitoring of the site and the hosting, see how [maintenance and hosting](/en/services/maintenance-and-hosting) works.
