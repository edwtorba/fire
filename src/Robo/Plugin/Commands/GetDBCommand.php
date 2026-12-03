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
   * Runs a read-only `drush sql:dump` on the server and downloads it to the
   * local reference folder. Only the data of cache, session and lock tables is
   * skipped; watchdog logs are kept so errors from the remote site can be
   * reviewed locally.
   *
   * The dump is written to a temporary .sql file first and only compressed
   * into $dumpFile when Drush succeeded, so a failed or partial dump is never
   * left where `fire import-db` would pick it up. The transfer is compressed
   * by SSH (-C), so nothing is piped on the server and the command's exit
   * status is Drush's.
   */
  private function getDbSsh(ConsoleIO $io, $tasks, array $settings, string $remoteEnv, string $dumpFile) {
    $io->say('Downloading the database from the ' . $remoteEnv . ' environment (' . $settings['ssh'] . ')...');
    $sqlFile = preg_replace('/\.gz$/', '', $dumpFile) . '.part';
    $structureTables = escapeshellarg('cache,cache_*,sessions,semaphore');
    $dumpCmd = $this->sshDrushCommand($settings, 'sql:dump --structure-tables-list=' . $structureTables, TRUE)
      . ' > ' . escapeshellarg($sqlFile);

    $tasks->addCode(function () use ($io, $dumpCmd, $sqlFile, $dumpFile) {
      $exitCode = 0;
      passthru($dumpCmd, $exitCode);
      clearstatcache();
      if ($exitCode !== 0 || !file_exists($sqlFile) || filesize($sqlFile) === 0) {
        @unlink($sqlFile);
        $io->error('The database dump failed (exit code ' . $exitCode . '). Check the SSH access, the "path" and "drush" settings in fire.yml, and that Drush works on the server.');
        return $exitCode ?: 1;
      }
      $gzipCode = 0;
      passthru('gzip -c ' . escapeshellarg($sqlFile) . ' > ' . escapeshellarg($dumpFile), $gzipCode);
      @unlink($sqlFile);
      if ($gzipCode !== 0) {
        @unlink($dumpFile);
        $io->error('Could not compress the database dump.');
        return $gzipCode;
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
