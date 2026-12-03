<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to get the files into local.
 */
class GetFilesCommand extends FireCommandBase {

  /**
   * Downloads the sites files from the remote source (Pantheon, Acquia, Platform.sh, SSH).
   *
   * Usage Example: fire get-files
   * Usage Example: fire get-files --env=dev1
   *
   * @command local:get-files
   * @aliases gf, get-files, getfiles
   * @usage fire get-files [--env=ENV]
   * @option $no-download Reuse your existing files copy in the reference folder and placing them in the files folder (Pantheon only).
   * @option env Remote environment to download from. Defaults to remote_canonical_env.
   */
  public function getFiles(ConsoleIO $io, $opts = ['no-download' => FALSE, 'env' => NULL]) {
    $tasks = $this->collectionBuilder($io);
    $remotePlatform = $this->getRemotePlatform();
    $remoteSiteName = Robo::config()->get('remote_sitename');
    $remoteEnv = $this->getRemoteEnv($opts['env']);
    $origFilesFolder = $this->getlocalEnvRoot() . '/reference';
    $destFilesFolder = $this->getDrupalRoot() . '/sites/default/files';

    // Create the folder.
    if (!file_exists($origFilesFolder)) {
      $tasks->addTask($this->taskFilesystemStack()->mkdir($origFilesFolder));
    }

    // Creating files the folder if not exists.
    if (!file_exists($destFilesFolder)) {
      $tasks->addTask($this->taskFilesystemStack()->mkdir($destFilesFolder));
    }
    else {
      // Removing all existing files from files folder.
      if ($remotePlatform == 'pantheon') {
        $tasks->addTask($this->taskCleanDir($destFilesFolder));
      }
    }

    switch ($remotePlatform) {
      case 'acquia':
        $tasks = $this->getFilesAcquia($io, $tasks, $remoteSiteName, $remoteEnv);
        break;
      case 'platformsh':
        $tasks = $this->getFilesPlatformsh($io, $tasks, $remoteSiteName, $remoteEnv, $destFilesFolder);
        break;
      case 'ssh':
        $tasks = $this->getFilesSsh($io, $tasks, $remoteEnv, $destFilesFolder);
        break;
      case 'pantheon':
      default:
        $tasks = $this->getFilesPantheon($io, $opts, $tasks, $remoteSiteName, $remoteEnv, $origFilesFolder, $destFilesFolder);
        break;
    }

    return $tasks;
  }

  /**
   * Helper function to get files from Acquia.
   */
  private function getFilesAcquia(ConsoleIO $io, $tasks, $remoteSiteName, $remoteEnv) {
    /**
     * Acquia CLI will automatically placed all files under docroot/sites/default/files.
     */
    if (file_exists($this->getLocalEnvRoot() . '/docroot/sites/default/files')) {
      if ($this->getCliToolStatus('acli')) {
        $io->say('Syncing files from the ' . $remoteEnv . ' environment...');
        $cmd = 'cd ' . $this->getLocalEnvRoot();
        $cmd .= ' && acli pull:files ' . $remoteSiteName . '.' . $remoteEnv . ' default';
        $tasks->addTask($this->taskExec($cmd));
      }
      else {
        return 'Acquia CLI is not installed, please install and configure it: https://docs.acquia.com/acquia-cli/install/';
      }
    }
    else {
      return 'Your Local env doesnt have a valid acquia project structure, your drupal root should be the "docroot" folder.';
    }
    return $tasks;
  }

  /**
   * Helper function to get files from Platform.sh.
   *
   * Downloads the files mount (default: web/sites/default/files, configurable
   * with "remote_files_mount" in fire.yml) into the local files folder.
   */
  private function getFilesPlatformsh(ConsoleIO $io, $tasks, $remoteSiteName, $remoteEnv, $destFilesFolder) {
    if (!$this->getCliToolStatus('platform')) {
      return 'Platform.sh CLI is not installed, please install and configure it: https://docs.platform.sh/administration/cli.html';
    }
    $mount = Robo::config()->get('remote_files_mount') ?: 'web/sites/default/files';
    $io->say('Syncing files from the ' . $remoteEnv . ' environment...');
    $cmd = 'platform mount:download --yes'
      . ' --mount=' . escapeshellarg($mount)
      . ' --target=' . escapeshellarg($destFilesFolder)
      . ' --project=' . escapeshellarg($remoteSiteName)
      . ' --environment=' . escapeshellarg($remoteEnv);
    $tasks->addTask($this->taskExec($cmd));
    return $tasks;
  }

  /**
   * Helper function to get files from a server over SSH with rsync.
   *
   * Only downloads (server -> local). The local files folder becomes an exact
   * copy of the server's: local files that don't exist on the server are
   * deleted locally. Nothing is ever changed on the server. Generated
   * folders at the root of the files directory (css, js, php, styles) are
   * skipped, Drupal rebuilds them.
   */
  private function getFilesSsh(ConsoleIO $io, $tasks, string $remoteEnv, string $destFilesFolder) {
    if (!$this->getCliToolStatus('rsync')) {
      return 'rsync is not installed, please install it to download files over SSH.';
    }
    $settings = $this->sshEnvironment($remoteEnv);
    if (is_string($settings)) {
      return $settings;
    }
    // "files" can be absolute, or relative to the project path.
    $filesPath = str_starts_with($settings['files'], '/')
      ? $settings['files']
      : rtrim($settings['path'], '/') . '/' . $settings['files'];
    $source = $settings['ssh'] . ':' . rtrim($filesPath, '/') . '/';
    $io->say('Syncing files from the ' . $remoteEnv . ' environment (' . $settings['ssh'] . ')...');
    // Exclusions start with "/" so they only match Drupal's generated folders
    // at the root of the files directory, not uploaded folders with the same
    // name deeper in the tree (e.g. documents/styles/).
    $cmd = 'rsync -az --delete'
      . ' --exclude=/css/ --exclude=/js/ --exclude=/php/ --exclude=/styles/'
      . ' -e ' . escapeshellarg($this->sshBinary($settings))
      . ' ' . escapeshellarg($source)
      . ' ' . escapeshellarg(rtrim($destFilesFolder, '/') . '/');
    $tasks->addTask($this->taskExec($cmd));
    return $tasks;
  }

  /**
   * Helper function to get files from Pantheon.
   */
  private function getFilesPantheon(ConsoleIO $io, array $opts, $tasks, $remoteSiteName, $remoteEnv, $origFilesFolder, $destFilesFolder) {

    if ($this->getCliToolStatus('terminus')) {
      $filesName = 'site-files.tar.gz';
      if (!$opts['no-download']) {
        $cmd = "terminus backup:get $remoteSiteName.$remoteEnv --element=files --to=$origFilesFolder/$filesName";
        $tasks->addTask($this->taskExec($cmd));
      }
      $tasks->addTask($this->taskFilesystemStack()->mkdir($origFilesFolder . '/files_' . $remoteEnv));
      $tasks->addTask($this->taskExec('tar xzvf ' . $origFilesFolder . '/' . $filesName . ' -C ' . $origFilesFolder));
      $tasks->addTask($this->taskMirrorDir([$origFilesFolder . '/files_' . $remoteEnv . '/' => $destFilesFolder . '/']));
      $tasks->addTask($this->taskDeleteDir($origFilesFolder . '/files_' . $remoteEnv));
    }
    else {
      return 'Terminus is not installed, please install and configure it: https://docs.pantheon.io/terminus/install';
    }

    return $tasks;
  }
}
