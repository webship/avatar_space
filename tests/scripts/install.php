<?php

/**
 * @file
 * Installs Drupal from a recipe or an install profile, without Drush.
 *
 * Drupal core's own `dr install` builds SQLite sites only. This script runs
 * the installer with the database of the site's settings.php, or with
 * DB_URL (mysql://user:pass@host/db) when settings.php has none.
 *
 * Usage, from the Drupal root (web/):
 * @code
 * ACCOUNT_PASS=... php install.php <recipe|profile> "Site" [form.key=value]
 * @endcode
 * The first account is "webmaster" (ACCOUNT_NAME), its password comes from
 * ACCOUNT_PASS and is never printed. Extra form values, such as
 * installer_site_template_form.add_ons=<template> for an installer profile,
 * go to the installer's forms.
 */

declare(strict_types=1);

use Drupal\Component\Utility\Crypt;

if (PHP_SAPI !== 'cli') {
  exit(1);
}
$target = $argv[1] ?? '';
$site_name = $argv[2] ?? 'Drupal';
// Run from the Drupal root.
$root = getcwd();
$class_loader = require $root . '/autoload.php';
require_once $root . '/core/includes/install.core.inc';

$pass = getenv('ACCOUNT_PASS') ?: Crypt::randomBytesBase64(12);
$parameters = [
  'interactive' => FALSE,
  'site_path' => 'sites/default',
  'parameters' => ['langcode' => 'en'],
  'forms' => [
    'install_configure_form' => [
      'site_name' => $site_name,
      'site_mail' => getenv('ACCOUNT_MAIL') ?: 'webmaster@example.test',
      'account' => [
        'name' => getenv('ACCOUNT_NAME') ?: 'webmaster',
        'mail' => getenv('ACCOUNT_MAIL') ?: 'webmaster@example.test',
        'pass' => ['pass1' => $pass, 'pass2' => $pass],
      ],
      'enable_update_status_module' => NULL,
      'enable_update_status_emails' => NULL,
    ],
  ],
];
if (is_file($target . '/recipe.yml')) {
  $parameters['parameters']['profile'] = '';
  $parameters['parameters']['recipe'] = realpath($target);
}
else {
  $parameters['parameters']['profile'] = $target;
}
if ($url = getenv('DB_URL')) {
  $db = parse_url($url);
  $parameters['forms']['install_settings_form'] = [
    'driver' => 'Drupal\\mysql\\Driver\\Database\\mysql',
    'Drupal\\mysql\\Driver\\Database\\mysql' => [
      'database' => ltrim($db['path'], '/'),
      'username' => urldecode($db['user'] ?? ''),
      'password' => urldecode($db['pass'] ?? ''),
      'host' => $db['host'],
      'port' => $db['port'] ?? '3306',
    ],
  ];
}
foreach (array_slice($argv, 3) as $pair) {
  [$key, $value] = explode('=', $pair, 2);
  [$form, $element] = explode('.', $key, 2);
  $parameters['forms'][$form][$element] = $value;
}
if (!file_exists('sites/default/settings.php')) {
  copy('sites/default/default.settings.php', 'sites/default/settings.php');
}
install_drupal($class_loader, $parameters);
echo "Installed: $site_name\n";
