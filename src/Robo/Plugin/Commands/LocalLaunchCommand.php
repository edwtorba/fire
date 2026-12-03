<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to open the local site in the browser.
 */
class LocalLaunchCommand extends FireCommandBase {

  /**
   * Opens the local site in your browser (lando, ddev).
   *
   * Usage Example: fire launch
   * Usage Example: fire launch admin/content
   * Usage Example: fire launch --login
   *
   * @command local:launch
   * @aliases launch, open
   * @usage fire launch [path] [--login]
   *
   * @param string $path
   *   Optional path to open, e.g. admin/content.
   * @option login
   *   Open a one-time login link for the admin account instead.
   */
  public function launch(ConsoleIO $io, string $path = '', array $options = ['login' => FALSE]) {
    $env = Robo::config()->get('local_environment');
    $path = ltrim($path, '/');

    // Validate first: local_environment can be unset (NULL) when neither
    // .ddev nor .lando.yml is detected.
    if (!in_array($env, ['ddev', 'lando'], TRUE)) {
      $io->error('Unknown local environment. Set local_environment (ddev or lando) in fire.yml.');
      return 1;
    }

    if ($options['login']) {
      return $this->launchLogin($io, $env, $path);
    }

    switch ($env) {
      case 'ddev':
        $task = $this->taskExec('ddev launch');
        if ($path !== '') {
          $task->arg($path);
        }
        return $task->run();

      case 'lando':
        $url = $this->landoServiceUrl(['appserver', 'appserver_nginx']);
        if (!$url) {
          $io->error('Could not find the site URL. Is the Lando environment running? Try: fire start');
          return 1;
        }
        return $this->openUrl($path !== '' ? $url . '/' . $path : $url);
    }
  }

  /**
   * Opens a one-time login link, optionally redirecting to a path.
   *
   * @param string $env
   *   The local environment, already validated: ddev or lando.
   */
  protected function launchLogin(ConsoleIO $io, string $env, string $path) {
    $url = $this->localLoginUrl($env, '', $path);
    if (!$url) {
      $io->error('Could not generate a login link. Is Drupal installed?');
      return 1;
    }
    return $this->openUrl($url);
  }

}
