# Public website (export site)

The public website is an export site for buyers abroad. It replaced the old machinery-sales content (Tetra Technology).

## Pages

| Page | Address | Content from (Website → Edit Website Content) |
|---|---|---|
| Home | `/` | Home Top, Home Numbers, Product Groups, Products We Export, Sourcing, Quality, How We Work, Markets, Certificates |
| Products | `/products`, `/products/{id}` | Products We Export (MOQ, lead time, fabrics, sizes), Product Groups |
| Sourcing & Factories | `/sourcing` | Sourcing |
| Quality & Compliance | `/quality-compliance` | Quality, Certificates |
| How to Order | `/how-to-order` | How We Work, FAQ |
| About | `/aboutus` | About |
| Contact | `/contact` | Contact, Website Header & Footer |
| Send Inquiry | `/inquiry` | Inquiry |
| FAQ | `/faq` | FAQ |

Old addresses move for good (301): `/solutions` → `/how-to-order`, `/partners` → `/sourcing`, `/events` → `/`, `/company-profile` and `/management-team` → `/aboutus`.

Cookie notice, policy pages, SEO, Visitor Analytics and Website Leads are kept.

## Languages

English is the main language. Every text field has an optional Bangla twin (`…_bn`). When a visitor picks বাংলা, the Bangla text is shown where it is filled, and the English text where it is not. Menu, button and form words are in `resources/lang/bn.json`.

## Inquiry → ERP

1. A buyer sends the inquiry form: name, company, email, country, product line, quantity, ship date, target price, style details.
2. It arrives under Website → Website Leads as a *Buyer inquiry*, and admins get a notification.
3. On the lead page, **Make ERP Inquiry** makes an inquiry in Costing (`INQ-YYYY-NNNN`): for a buyer already in the ERP, or for a new buyer party made from the lead. The lead's details go into the inquiry notes, the lead is marked Contacted, and the two pages link to each other. A lead can make one inquiry.
   - A new buyer gets the lead's contact name, email and phone; an email or phone already used by another party is left off.
   - Permission: `admin.websitelead.makeinquiry` (run `php artisan permission:sync`, then grant it to roles).

## Going live on the server

```bash
php artisan migrate                 # adds the inquiry fields and the Bangla language row
php artisan erp:export-site         # backs up the old website content first, then loads the starter content
php artisan optimize:clear
php artisan view:clear
```

`erp:export-site` writes the old content and pictures to `storage/app/website-backup-<date>/` before removing them. Use `--company="Your Company Ltd."` to set the name; `--force` skips the question.

The starter numbers, certificates, markets, MOQs and lead times are examples. Check them under Edit Website Content before announcing the site; the command prints the list.
