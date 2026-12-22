# symfony-mail-client-ds

Version: 3.0.6

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyMailClient\WexampleSymfonyMailClientBundle::class => ['all' => true],
Wexample\SymfonyMailClientDs\WexampleSymfonyMailClientDsBundle::class => ['all' => true],
```

The application links the mails where its accounts look:

```twig
{{ menu_item('mail_client_index') }}
```

`symfony-mail-client-ds` draws the mails `symfony-mail-client` brought home: one list, every account mixed, the newest first, and the mail being read beside it.

A mail's HTML is served apart and sandboxed: it neither wears the application's styles nor runs as it, and nothing is fetched from outside — a remote image, the tracker a sender put there, stays unloaded.
