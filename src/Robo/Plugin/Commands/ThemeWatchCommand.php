<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to watch the custom theme.
 */
class ThemeWatchCommand extends FireCommandBase {

  /**
   * Watches the project's theme and rebuilds it on every change.
   *
   * Installs the npm dependencies first only if node_modules is missing.
   *
   * Usage Example: fire theme-watch
   *
   * @command local:theme:watch
   * @aliases theme-watch, tw, watch-theme
   */
  public function themeWatch(ConsoleIO $io) {
    $script = Robo::config()->get('local_theme_watch_script');
    if (empty($script)) {
      $io->error('No watch script configured. Add "local_theme_watch_script" to your fire.yml (or fire.local.yml), e.g.: local_theme_watch_script: watch');
      return 1;
    }
    $root = $this->getThemePath();
    $install = !is_dir($root . '/node_modules');
    $command = $this->themeNpmCommand($root, $script, $install);
    return $this->taskExec($command)->run();
  }

}
