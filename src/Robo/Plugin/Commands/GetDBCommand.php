<?php

namespace Fire\Robo\Plugin\Commands;

use Robo\Symfony\ConsoleIO;
use Robo\Robo;

/**
 * Provides a command to get the database into local.
 */
class GetDBCommand extends FireCommandBase {

  /**
   * Get the database for local env.
   *
   * Usage Example: fire get-db
   * Usage Example: fire get-db --env=dev1
   *
   * @command local:get-db
   * @aliases gdb, getdb, dbget
   * @usage fire get-db [--env=ENV]
   *
   * @param $args Extra arguments passed to the download command.
   * @option env Remote environment to download from. Defaults to remote_canonical_env.
   */
  public function getDB(ConsoleIO $io, array $args, $opts = ['env' => NULL]) {
    $cmd = '';
    $remotePlatform = $this->getRemotePlatform();
    $remoteSiteName = Robo::config()->get('remote_sitename');
    $remoteEnv = $this->getRemoteEnv($opts['env']);
    $dbFolder = $this->getLocalEnvRoot() . '/reference';
    $tasks = $this->collectionBuilder($io);

    if (!file_exists($dbFolder)) {
      $tasks->addTask($this->taskFilesystemStack()->mkdir($dbFolder));
    }

    switch ($remotePlatform) {
      case 'acquia':
        if ($this->getCliToolStatus('acli')) {
          $cmd = 'curl --location "' . $this->getAcquiaBackupLink($remoteSiteName, $remoteEnv) . '" --output '. $dbFolder .'/site-db.sql.gz';
        }
        else {
          return 'Acquia CLI is not installed, please install and configure it: https://docs.acquia.com/acquia-cli/install/';
        }
        break;
      case 'platformsh':
        if ($this->getCliToolStatus('platform')) {
          $cmd = 'platform db:dump --gzip --yes'
            . ' --file=' . escapeshellarg($dbFolder . '/site-db.sql.gz')
            . ' --project=' . escapeshellarg($remoteSiteName)
            . ' --environment=' . escapeshellarg($remoteEnv);
        }
        else {
          return 'Platform.sh CLI is not installed, please install and configure it: https://docs.platform.sh/administration/cli.html';
        }
        break;
      case 'ssh':
        $settings = $this->sshEnvironment($remoteEnv);
        if (is_string($settings)) {
          return $settings;
        }
        if (file_exists($dbFolder . '/site-db.sql.gz')) {
          $tasks->addTask($this->taskFilesystemStack()->remove($dbFolder . '/site-db.sql.gz'));
        }
        return $this->getDbSsh($io, $tasks, $settings, $remoteEnv, $dbFolder . '/site-db.sql.gz');
      case 'pantheon':
      default:
        if ($this->getCliToolStatus('terminus')) {
          $cmd = "terminus backup:get $remoteSiteName.$remoteEnv --element=db --to=$dbFolder/site-db.sql.gz";
        }
        else {
          return 'Terminus is not installed, please install and configure it: https://docs.pantheon.io/terminus/install';
        }
        break;
    }
    if (file_exists($dbFolder . '/site-db.sql.gz')) {
      $tasks->addTask($this->taskFilesystemStack()->remove($dbFolder . '/site-db.sql.gz'));
    }
    $tasks->addTask($this->taskExec("$cmd")->args($args));

    return $tasks;
  }

  /**
   * Helper function to get the database from a server over SSH.
   *
   * Runs a read-only `drush sql:dump` on the server and streams the gzipped
   * dump to the local reference folder. Only the data of cache, session and
   * lock tables is skipped; watchdog logs are kept so errors from the remote
   * site can be reviewed locally.
   */
  private function getDbSsh(ConsoleIO $io, $tasks, array $settings, string $remoteEnv, string $dumpFile) {
    $io->say('Downloading the database from the ' . $remoteEnv . ' environment (' . $settings['ssh'] . ')...');
    $structureTables = escapeshellarg('cache,cache_*,sessions,semaphore');
    $cmd = $this->sshDrushCommand($settings, 'sql:dump --structure-tables-list=' . $structureTables . ' | gzip -c')
      . ' > ' . escapeshellarg($dumpFile);
    $tasks->addTask($this->taskExec($cmd));
    // A failed remote dump still produces a tiny, valid gzip file: catch it.
    $tasks->addCode(function () use ($dumpFile) {
      clearstatcache();
      if (!file_exists($dumpFile) || filesize($dumpFile) < 1024) {
        throw new \RuntimeException('The database dump is empty. Check the SSH access, the "path" and "drush" settings in fire.yml, and that Drush works on the server.');
      }
      return 0;
    });
    return $tasks;
  }

  /**
   * Helper function to get the acquias last Backup.
   *
   */
  private function getAcquiaBackupLink($remoteSiteName, $remoteEnv) {
    $backupsList = $this->taskExec('acli api:environments:database-backup-list')->args([$remoteSiteName . '.'. $remoteEnv , $remoteSiteName])->printOutput(false)->run();
    $backupsList = $backupsList->getOutputData();
    $backupsList = json_decode($backupsList);
    if (!isset($backupsList[0])) {
      return "Not available backups to download.";
    }
    $backupId = $backupsList[0]->id;
    $backupInfo = $this->taskExec('acli api:environments:database-backup-download')->args([$remoteSiteName . '.' . $remoteEnv, $remoteSiteName, $backupId])->printOutput(false)->run();
    $backupInfo = $backupInfo->getOutputData();
    $backupInfo = json_decode($backupInfo);

    return $backupInfo->url;
  }

}
