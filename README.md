# Laravel Document Numbers

[![Version](https://img.shields.io/packagist/v/webmonks/laravel-document-numbers.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-document-numbers)
[![Downloads](https://img.shields.io/packagist/dt/webmonks/laravel-document-numbers.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-document-numbers)
[![Stars](https://img.shields.io/github/stars/webmonks-technologies/laravel-document-numbers?style=flat-square&label=stars)](https://github.com/webmonks-technologies/laravel-document-numbers)

Sequential numbers for invoices, quotations, vouchers and other documents that stay unique when people save at the same time. Laravel 8 to 13, PHP 7.4 to 8.5.

**[Open the interactive guide](https://webmonks-technologies.github.io/laravel-document-numbers/)** to copy ready-made examples.

**On this page:** [The problem](#the-problem) · [Install](#install) · [Use it](#use-it) · [Patterns](#patterns) · [Series](#series) · [Existing documents](#existing-documents) · [Questions](#questions)

## The problem

Many apps read the last invoice number and add 1. When two people save together, both read the same number, and you get a duplicate invoice or a failed save. This package keeps the counter in its own table and locks it until your document is saved.

## Install

```bash
composer require webmonks/laravel-document-numbers
php artisan migrate
```

This adds one small table, `document_sequences`. There is nothing to configure.

## Use it

```php
use Webmonks\DocumentNumbers\DocumentNumber;

DB::transaction(function () use ($company, $data) {
    $data['number'] = DocumentNumber::next("company:{$company->id}", 'INV{FY}/{SEQ:5}'); // INV2526/00001

    Invoice::create($data);
});
```

**Claim the number inside the transaction that saves the document.** The counter stays locked until commit, so two requests cannot get the same number, and a rollback does not leave a gap.

## Patterns

| Token | Meaning | Example for 31 March 2026 |
|---|---|---|
| `{SEQ}` | The counter. Required. | `1` |
| `{SEQ:5}` | The counter, padded to 5 digits | `00001` |
| `{FY}` | Financial year, short | `2526` |
| `{FY-}` | Financial year, long | `2025-26` |
| `{YYYY}`, `{YY}` | Calendar year | `2026`, `26` |
| `{MM}` | Month | `03` |

The counter restarts when the date part of the pattern changes:

| Pattern | Result | Restarts |
|---|---|---|
| `INV{FY}/{SEQ:5}` | `INV2526/00001` | Every financial year |
| `QT-{FY-}-{SEQ:4}` | `QT-2025-26-0001` | Every financial year |
| `RCT-{YYYY}{MM}-{SEQ:3}` | `RCT-202603-001` | Every month |
| `B1/{YY}/{SEQ:4}` | `B1/26/0001` | Every calendar year |
| `TKT-{SEQ}` | `TKT-1` | Never |

**Use the document's date instead of today:**

```php
DocumentNumber::next('invoice', 'INV{FY}/{SEQ:5}', $invoice->date);
```

**Start the financial year in another month.** The default is April. This one starts in July:

```php
DocumentNumber::next('invoice', '{FY-}/{SEQ:3}', $date, 7);
```

## Series

The first argument names the counter. Use a different name for everything that should count separately:

```php
DocumentNumber::next("company:{$company->id}", $pattern); // one counter per company
DocumentNumber::next("branch:{$branch->id}", $pattern);   // one counter per branch
```

Different patterns in the same series also count separately, so `INV…` and `QT…` do not share numbers.

## Existing documents

Continue from the last number you used. Run this once for each series, for example in a migration:

```php
DocumentNumber::continueFrom(412, "company:{$company->id}", 'INV{FY}/{SEQ:5}');
// the next number is INV2526/00413
```

It never moves a counter back, so running it twice is safe.

## Questions

**Can I change the padding later?** Yes. Going from `{SEQ:5}` to `{SEQ:6}` continues the same counter.

**What happens if I change the prefix?** That starts a new counter at 1. Call `continueFrom()` if it should carry on.

**What if I delete an invoice?** Its number is not used again.

**What if I call it outside a transaction?** The number is still unique, but if saving the document then fails, that number is skipped.

**Does it slow down saving?** Documents in the same series wait for each other until the transaction commits. Keep slow work, such as sending email or making a PDF, outside the transaction.

**Which database connection does it use?** Your default connection. The document should be saved on the same one.

**Should I keep a unique index on the number column?** Yes. It also protects you from numbers written by other code.

**How was it tested?** The test suite runs on SQLite with Laravel 8 to 13. On MySQL 9.1, 8 processes saving at the same time got unique numbers with no gaps, on Laravel 8, 10 and 13.

## License

MIT. See [LICENSE.md](LICENSE.md).

## About WebMonks Technologies

<a href="https://webmonks.in"><img src="docs/webmonks-technologies.png" alt="WebMonks Technologies" height="48"></a>

[WebMonks Technologies](https://webmonks.in) has built web apps, mobile apps and SaaS products since 2015, from Ahmedabad, India. Need help with a Laravel project? [Get in touch](https://webmonks.in) or email [info@webmonks.in](mailto:info@webmonks.in).

Our other Laravel packages: [Laravel Log Viewer](https://github.com/damku999/LaraLogViewer), [Exception Email](https://github.com/damku999/excptionemail), [Exception Notifier](https://github.com/damku999/exception-notifier), [Laravel Odoo](https://github.com/damku999/laravelodoo), [Webmonks Support](https://github.com/damku999/support), [Laravel 2FA](https://github.com/webmonks-technologies/laravel-2fa), [Laravel API Modules](https://github.com/damku999/laravel-api-modules), [India Toolkit](https://github.com/webmonks-technologies/india-toolkit), [Laravel Activity Log](https://github.com/webmonks-technologies/laravel-activitylog), [Laravel Encrypted API Logs](https://github.com/webmonks-technologies/laravel-encrypted-api-logs).

This package also exists for [Go](https://github.com/webmonks-technologies/laravel-document-numbers-go) and [Rust](https://github.com/webmonks-technologies/laravel-document-numbers-rust), and there is a [Filament plugin](https://github.com/webmonks-technologies/filament-document-numbers).
