<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to rebuild the local site caches.
 */
class LocalCacheRebuildCommand extends FireCommandBase {

  /**
   * Rebuilds all caches of the local site (drush cr).
   *
   * Usage Example: fire cr
   *
   * @command local:cache-rebuild
   * @aliases cr, cache-rebuild
   * @usage fire cr
   */
  public function cacheRebuild(ConsoleIO $io) {
    $env = Robo::config()->get('local_environment');
    if (!in_array($env, ['ddev', 'lando'], TRUE)) {
      $io->error('Unknown local environment. Set local_environment (ddev or lando) in fire.yml.');
      return 1;
    }
    return $this->taskExec($env . ' drush cache:rebuild')->run();
  }

}
