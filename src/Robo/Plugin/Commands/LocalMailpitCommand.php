<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to open the local email catcher in the browser.
 */
class LocalMailpitCommand extends FireCommandBase {

  /**
   * Opens Mailpit (or MailHog), where local emails are captured (lando, ddev).
   *
   * Usage Example: fire mailpit
   *
   * @command local:mailpit
   * @aliases mailpit, mail
   * @usage fire mailpit
   */
  public function mailpit(ConsoleIO $io) {
    $env = Robo::config()->get('local_environment');

    switch ($env) {
      case 'ddev':
        return $this->taskExec('ddev launch -m')->run();

      case 'lando':
        $url = $this->landoServiceUrl(['mailpit', 'mailhog']);
        if (!$url) {
          $io->error('No Mailpit or MailHog service found. Add one to your .lando.yml and run: lando rebuild');
          return 1;
        }
        return $this->openUrl($url);

      default:
        $io->error('Unknown local environment. Set local_environment (ddev or lando) in fire.yml.');
        return 1;
    }
  }

}
