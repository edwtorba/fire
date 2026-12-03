<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to log in to the local site as any user.
 */
class LocalUliCommand extends FireCommandBase {

  /**
   * Generates a one-time login link for the local site and opens it.
   *
   * Without arguments it logs in as the admin account (uid 1). Pass a user
   * ID, username or email to log in as that user.
   *
   * Usage Example: fire uli
   * Usage Example: fire uli 5
   * Usage Example: fire uli editor
   * Usage Example: fire uli jane@example.com --path=admin/content
   * Usage Example: fire uli editor --no-browser
   *
   * @command local:uli
   * @aliases uli, login
   * @usage fire uli [user] [--path=PATH] [--no-browser]
   *
   * @param string $user
   *   Optional user ID, username or email. Defaults to the admin account.
   * @option path Path to open after logging in, e.g. admin/content.
   * @option no-browser Only print the link, don't open it in the browser.
   */
  public function uli(ConsoleIO $io, string $user = '', array $options = ['path' => '', 'no-browser' => FALSE]) {
    $env = Robo::config()->get('local_environment');
    if (!in_array($env, ['ddev', 'lando'], TRUE)) {
      $io->error('Unknown local environment. Set local_environment (ddev or lando) in fire.yml.');
      return 1;
    }

    $url = $this->localLoginUrl($env, $user, (string) $options['path']);
    if (!$url) {
      $who = $user !== '' ? '"' . $user . '"' : 'the admin account';
      $io->error("Could not generate a login link for $who. Check that the user exists and the local site is running.");
      return 1;
    }

    $io->writeln($url);
    if (!$options['no-browser']) {
      $this->openUrl($url);
    }
    return 0;
  }

}
