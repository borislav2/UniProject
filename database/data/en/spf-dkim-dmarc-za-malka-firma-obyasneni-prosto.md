SPF, DKIM and DMARC for a Small Business Explained Simply
spf-dkim-dmarc-small-business-explained
Your emails land in spam and you do not know why. What SPF, DKIM and DMARC are, how to check them and what to ask the person who sets them up.
---
When you send an email to a customer and they do not receive it, the first suspicion is usually that the customer does not read their mail. Very often the truth is different. The message reached their mailbox, was taken for suspicious and went to spam. One of the main reasons is missing settings that specialists call SPF, DKIM and DMARC.

If you want to understand SPF, DKIM and DMARC for a small business, you do not need to be technical. It is enough to understand what each of the three settings does.

## Why your mail needs proof

Imagine a letter with no sender dropped into a mailbox. The recipient does not know whether it comes from their bank or from a fraudster pretending to be the bank. Email works in a similar way. Anyone can write whatever they like in the "from" field, including the address of your company. That is why mail services such as Gmail look for proof that the message really comes from the place it claims.

This proof is written in the settings of your domain, in the same place that says where your website lives.

## What SPF does

SPF is a list of the services you allow to send mail in the name of your domain. If you send with the mailbox from your hosting and with a newsletter tool, both must be on the list. When a message arrives from a place that is not on it, the recipient has reason to be suspicious.

A typical mistake is that the owner starts using a new campaign tool and forgets to add it. Then the messages go out through a service that the domain does not recognize.

## What DKIM does

DKIM is a kind of seal on the message. The service you send from signs every message with a secret key, and the recipient checks the signature with a public key stored at your domain. That shows the message was not changed on the way and that it really comes from you.

You do not create this signature yourself. Your campaign tool or your hosting gives you one record that has to be added to the domain settings.

## What DMARC does

DMARC is the rule that tells the recipient what to do if the checks fail. It can say simply to watch and send you reports, or to put the suspicious message in spam, or to reject it. For a small business it is sensible to start with watching and later, when everything is sure, to tighten the rule.

DMARC is also a way to find out if someone else is sending mail in the name of your company.

## How to check where you stand

The easiest way is to send a message to your own Gmail address. Open it, choose to show the original message and look at whether SPF, DKIM and DMARC are marked as passed. If one of them shows a failure, give a screenshot to the person who looks after the domain.

Check every new tool you start sending from as well. Before your first campaign, send yourself a test message. That way the mistake is caught before hundreds of recipients have seen it.

## What happens when you change tools or hosting

Problems most often appear exactly at a change. You switch hosting, you start sending a newsletter from a new service, or someone else, for example your accounting program, starts sending invoices in the name of your company. Each of these has to be added to the settings, otherwise its messages will look suspicious. So with every such change, first ask whether the mail records were updated, and then send yourself a test message.

## What to ask the person who sets them up

Ask three simple questions. Which services are in our SPF list? Is there a DKIM signature for every tool we send from? What is our DMARC rule and who receives the reports? If you get clear answers, the setup is in order.

## Next step

Clear settings are the foundation, but they do not guarantee that your messages reach the inbox. The content, the frequency and a clean list also matter. If you are not sure where to start, read about our [email marketing](/en/services/email-marketing), and for the state of your site and domain run the free [website check](/en/website-check).
