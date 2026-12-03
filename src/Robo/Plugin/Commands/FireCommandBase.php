<?php

namespace Fire\Robo\Plugin\Commands;

use DrupalFinder\DrupalFinder;
use Robo\Tasks;
use Robo\Robo;

/**
 * Base class for Other Fire commands.
 */
class FireCommandBase extends Tasks {

  /**
   * The current drupal Root path.
   *
   * @var string
   */
  protected $drupalRootPath;

  /**
   * The current drupal Themes path.
   *
   * @var string
   */
  protected $drupalThemePath;

  /**
   * The prjects vendor folder path.
   *
   * @var string
   */
  protected $vendorPath;

  /**
   * Builds the FireCommandBase class.
   */
  public function __construct() {
    $drupalFinder = new DrupalFinder();
    $drupalFinder->locateRoot(getcwd());
    $this->drupalRootPath = $drupalFinder->getDrupalRoot();
    $this->vendorPath = $drupalFinder->getVendorDir();
  }

  /**
   * Returns the Drupals Root path.
   */
  public function getDrupalRoot() {
    return $this->drupalRootPath;
  }

  /**
   * Returns the current's site Themes root folder.
   */
  public function getThemePath() {
    $themePath = $this->getDrupalRoot() . '/themes/custom/';
    $themeNameFromConfig = Robo::config()->get('local_fe_theme_name');
    if (!$themeNameFromConfig) {
      $folders = scandir($themePath);
      foreach ($folders as $folder) {
        if (preg_match('/^(?!\.).*/', $folder)) {
          // Assumming that there only will be one theme.
          return $themePath . $folder;
        }
      }
    }
    return $themePath . $themeNameFromConfig;
  }

  /**
   * Returns the Local envs Root.
   */
  public function getLocalEnvRoot() {
    $localRoot = explode('/', $this->getDrupalRoot());
    array_pop($localRoot);
    $localRoot = implode('/', $localRoot);
    return $localRoot;
  }

  /**
   * Checks if a CLI tool exist.
   *
   * Name in this way because I needed Robo to ignore this function as a command
   * Set and get modules are automatically ignore as posible commands functions.
   *
   * @param string $toolRootCommand
   *   The command you want to check if exist. E.g.: terminus
   */
  public function getCliToolStatus(string $toolRootCommand) {
    $result = $this->taskExec('which')->arg($toolRootCommand)->printOutput(FALSE)->run();
    return $result->wasSuccessful();
  }

  /**
   * Returns fire's vendors executable.
   *
   * @return string
   */
  public function getFireExecutable() {
    return $this->vendorPath . '/bin/fire';
  }

  /**
   * Return's projects vendor folder path.
   *
   * @return string
   */
  public function getVendorPath() {
    return $this->vendorPath;
  }

  /**
   * Returns the configured remote platform, normalized.
   *
   * Accepts "platform" and "upsun" as aliases of "platformsh", and "custom"
   * as an alias of "ssh".
   *
   * @return string
   *   One of: pantheon, acquia, platformsh, ssh, or the raw configured value.
   */
  public function getRemotePlatform() {
    $platform = strtolower((string) Robo::config()->get('remote_platform'));
    if (in_array($platform, ['platform', 'upsun'], TRUE)) {
      return 'platformsh';
    }
    if ($platform === 'custom') {
      return 'ssh';
    }
    return $platform;
  }

  /**
   * Returns the remote environment to use: the --env option or the canonical one.
   *
   * @param string|null $env
   *   The environment passed with --env, if any.
   *
   * @return string
   *   The environment name.
   */
  public function getRemoteEnv(?string $env = NULL) {
    return $env ?: (string) Robo::config()->get('remote_canonical_env');
  }

  /**
   * Returns the settings of an SSH environment from fire.yml.
   *
   * Protected so Robo doesn't register it as a command.
   *
   * @param string $env
   *   The environment name, e.g. live, test, dev1.
   *
   * @return array|string
   *   The environment settings with defaults applied, or an error message.
   */
  protected function sshEnvironment(string $env) {
    $environments = Robo::config()->get('remote_environments') ?: [];
    if (empty($environments[$env])) {
      $available = $environments ? implode(', ', array_keys($environments)) : 'none';
      return "The \"$env\" environment is not defined in remote_environments in fire.yml. Available: $available.";
    }
    $settings = $environments[$env] + [
      'port' => NULL,
      'url' => NULL,
      'drush' => 'vendor/bin/drush',
      'files' => 'web/sites/default/files',
    ];
    if (empty($settings['ssh']) || empty($settings['path'])) {
      return "The \"$env\" environment needs both \"ssh\" and \"path\" in fire.yml.";
    }
    return $settings;
  }

  /**
   * Builds the SSH options (port, compression) for an SSH environment.
   *
   * Protected so Robo doesn't register it as a command.
   *
   * @param array $settings
   *   The environment settings from sshEnvironment().
   * @param bool $compress
   *   Whether to compress the data sent over the connection (ssh -C).
   *
   * @return string
   *   The ssh command with its options, without the host.
   */
  protected function sshBinary(array $settings, bool $compress = FALSE) {
    $ssh = $compress ? 'ssh -C' : 'ssh';
    return $settings['port'] ? $ssh . ' -p ' . (int) $settings['port'] : $ssh;
  }

  /**
   * Builds a command that runs Drush on an SSH environment.
   *
   * Only read-only Drush commands must be used with this helper: FIRE never
   * changes anything on the remote server.
   * Protected so Robo doesn't register it as a command.
   *
   * @param array $settings
   *   The environment settings from sshEnvironment().
   * @param string $drushArgs
   *   The Drush command and its arguments, already escaped. Don't pipe its
   *   output on the server: the exit status of the pipe would hide Drush
   *   failures.
   * @param bool $compress
   *   Whether to compress the data sent over the connection (ssh -C).
   *
   * @return string
   *   The local shell command. Its exit status is the exit status of Drush.
   */
  protected function sshDrushCommand(array $settings, string $drushArgs, bool $compress = FALSE) {
    // The Drush executable is quoted on its own: quoting the whole remote
    // command only protects it from the local shell, not the remote one.
    $remote = 'cd ' . escapeshellarg($settings['path']) . ' && ' . escapeshellarg($settings['drush']) . ' ' . $drushArgs;
    return $this->sshBinary($settings, $compress) . ' ' . escapeshellarg($settings['ssh']) . ' ' . escapeshellarg($remote);
  }

  /**
   * Builds the shell command that runs an npm script in the theme folder.
   *
   * Uses the theme's .nvmrc Node version when nvm is available.
   * Protected so Robo doesn't register it as a command.
   *
   * @param string $themePath
   *   Absolute path of the theme.
   * @param string $script
   *   The npm script to run, e.g. build or watch.
   * @param bool $install
   *   Whether to run `npm ci` before the script.
   *
   * @return string
   *   The shell command.
   */
  protected function themeNpmCommand(string $themePath, string $script, bool $install) {
    $steps = ['cd ' . escapeshellarg($themePath)];
    if (file_exists($themePath . '/.nvmrc') && getenv('NVM_DIR')) {
      $steps[] = '. "$NVM_DIR/nvm.sh"';
      $steps[] = 'nvm install';
    }
    if ($install) {
      $steps[] = 'npm ci';
    }
    $steps[] = 'npm run ' . escapeshellarg($script);
    return implode(' && ', $steps);
  }

  /**
   * Generates a one-time login link on the local site with drush uli.
   *
   * Protected so Robo doesn't register it as a command.
   *
   * @param string $env
   *   The local environment: ddev or lando.
   * @param string $user
   *   Optional user ID, username or email. Empty for the admin account (uid 1).
   * @param string $path
   *   Optional path to redirect to after logging in.
   *
   * @return string|null
   *   The login URL, or NULL if it could not be generated.
   */
  protected function localLoginUrl(string $env, string $user = '', string $path = '') {
    $task = $this->taskExec($env . ' drush user:login')->printOutput(FALSE);
    if ($path !== '') {
      $task->arg(ltrim($path, '/'));
    }
    if ($user !== '') {
      if (preg_match('/^\d+$/', $user)) {
        $task->option('uid', $user, '=');
      }
      elseif (str_contains($user, '@')) {
        $task->option('mail', $user, '=');
      }
      else {
        $task->option('name', $user, '=');
      }
    }
    $result = $task->run();
    $url = trim($result->getMessage());
    if (!$result->wasSuccessful() || !preg_match('#^https?://\S+$#', $url)) {
      return NULL;
    }
    return $url;
  }

  /**
   * Opens a URL in the default browser of the host machine.
   *
   * Protected so Robo doesn't register it as a command.
   *
   * @param string $url
   *   The URL to open.
   *
   * @return \Robo\Result
   *   The result of the open command.
   */
  protected function openUrl(string $url) {
    switch (PHP_OS_FAMILY) {
      case 'Darwin':
        $opener = 'open';
        break;

      case 'Windows':
        $opener = 'start ""';
        break;

      default:
        // WSL provides wslview to open URLs in the Windows browser.
        $opener = $this->getCliToolStatus('wslview') ? 'wslview' : 'xdg-open';
    }
    return $this->taskExec($opener)->arg($url)->printOutput(FALSE)->run();
  }

  /**
   * Returns the first URL of a Lando service, preferring HTTPS.
   *
   * Protected so Robo doesn't register it as a command.
   *
   * @param string[] $serviceNames
   *   Service names to look for, in order of preference.
   *
   * @return string|null
   *   The service URL without a trailing slash, or NULL if not found.
   */
  protected function landoServiceUrl(array $serviceNames) {
    $result = $this->taskExec('lando info --format=json')
      ->printOutput(FALSE)
      ->run();
    if (!$result->wasSuccessful()) {
      return NULL;
    }
    $services = json_decode($result->getMessage(), TRUE);
    if (!is_array($services)) {
      return NULL;
    }
    foreach ($serviceNames as $serviceName) {
      foreach ($services as $service) {
        if (($service['service'] ?? '') !== $serviceName || empty($service['urls'])) {
          continue;
        }
        $urls = $service['urls'];
        usort($urls, fn ($a, $b) => str_starts_with($b, 'https://') <=> str_starts_with($a, 'https://'));
        return rtrim($urls[0], '/');
      }
    }
    return NULL;
  }

}
