<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to build the custom theme.
 */
class ThemeBuildCommand extends FireCommandBase {

  /**
   * Builds the project's theme (installs npm dependencies and runs the build script).
   *
   * Usage Example: fire theme-build
   *
   * @command local:theme:build
   * @aliases theme-build, tb, build-theme, local:build:theme
   */
  public function themeBuild(ConsoleIO $io) {
    $script = Robo::config()->get('local_theme_build_script');
    if (empty($script)) {
      $io->error('No build script configured. Add "local_theme_build_script" to your fire.yml (or fire.local.yml), e.g.: local_theme_build_script: build');
      return 1;
    }
    $command = $this->themeNpmCommand($this->getThemePath(), $script, TRUE);
    return $this->taskExec($command)->run();
  }

}
