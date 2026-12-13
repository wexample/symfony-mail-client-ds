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
