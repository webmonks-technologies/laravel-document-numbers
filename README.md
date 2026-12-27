# Laravel Document Numbers

[![Version](https://img.shields.io/packagist/v/webmonks/laravel-document-numbers.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-document-numbers)
[![Downloads](https://img.shields.io/packagist/dt/webmonks/laravel-document-numbers.svg?style=flat-square)](https://packagist.org/packages/webmonks/laravel-document-numbers)
[![Stars](https://img.shields.io/github/stars/webmonks-technologies/laravel-document-numbers?style=flat-square&label=stars)](https://github.com/webmonks-technologies/laravel-document-numbers)

Race-safe sequential numbers for invoices, quotations, vouchers and other documents. Laravel 8 to 13, PHP 7.4 to 8.5.

```bash
composer require webmonks/laravel-document-numbers
php artisan migrate
```

```php
use Webmonks\DocumentNumbers\DocumentNumber;

DB::transaction(function () use ($company, $data) {
    $data['number'] = DocumentNumber::next("company:{$company->id}", 'INV{FY}/{SEQ:5}'); // INV2526/00001

    Invoice::create($data);
});
```

Claim the number inside the transaction that saves the document. The counter stays locked until commit, so two
requests cannot get the same number, and a rollback does not leave a gap.

| Token | Example |
|---|---|
| `{SEQ}`, `{SEQ:5}` | `1`, `00001` |
| `{FY}`, `{FY-}` | `2526`, `2025-26` |
| `{YYYY}`, `{YY}`, `{MM}` | `2026`, `26`, `03` |

The counter restarts when the date part of the pattern changes. The financial year starts in April; pass another start
month as the fourth argument.

Already have documents? Continue from the last number used:

```php
DocumentNumber::continueFrom(412, "company:{$company->id}", 'INV{FY}/{SEQ:5}');
```

**[Open the interactive guide](https://webmonks-technologies.github.io/laravel-document-numbers/)** to copy ready-made examples.

MIT licensed.

## About WebMonks Technologies

<a href="https://webmonks.in"><img src="docs/webmonks-technologies.png" alt="WebMonks Technologies" height="48"></a>

[WebMonks Technologies](https://webmonks.in) has built web apps, mobile apps and SaaS products since 2015, from Ahmedabad, India. Need help with a Laravel project? [Get in touch](https://webmonks.in) or email [info@webmonks.in](mailto:info@webmonks.in).

Our other Laravel packages: [Laravel Log Viewer](https://github.com/damku999/LaraLogViewer), [Exception Email](https://github.com/damku999/excptionemail), [Exception Notifier](https://github.com/damku999/exception-notifier), [Laravel Odoo](https://github.com/damku999/laravelodoo), [Webmonks Support](https://github.com/damku999/support), [Laravel 2FA](https://github.com/webmonks-technologies/laravel-2fa), [Laravel API Modules](https://github.com/damku999/laravel-api-modules), [India Toolkit](https://github.com/webmonks-technologies/india-toolkit), [Laravel Activity Log](https://github.com/webmonks-technologies/laravel-activitylog), [Laravel Encrypted API Logs](https://github.com/webmonks-technologies/laravel-encrypted-api-logs).
