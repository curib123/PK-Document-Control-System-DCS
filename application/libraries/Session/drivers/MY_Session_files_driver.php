<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * File sessions that survive Windows' refusal to delete an open file.
 *
 * CodeIgniter's driver opens a session file and then waits for its lock, so a
 * second request for the same session (live-table, notification and status
 * polls run beside page loads) holds the file open while the first one tries to
 * unlink it on logout or ID rotation. Windows answers "Permission denied", PHP
 * reports "Session object destruction failed", and the rotation is skipped.
 *
 * destroy() therefore retries briefly, and if the file still cannot be
 * deleted it empties it. An emptied session holds no user, so the old ID is
 * useless; garbage collection removes the file later. Only a session that can
 * be neither deleted nor emptied reports failure, as before.
 */
class MY_Session_files_driver extends CI_Session_files_driver
{
    private const DELETE_ATTEMPTS = 6;
    private const DELETE_PAUSE_MICROSECONDS = 50000;

    public function destroy($session_id)
    {
        if ($this->_file_path === NULL)
            return $this->_failure;
        $this->close();
        $path = $this->_file_path . $session_id;
        clearstatcache(TRUE, $path);
        if (!file_exists($path))
            return $this->_success;

        $this->_cookie_destroy();
        for ($attempt = 1; $attempt <= self::DELETE_ATTEMPTS; $attempt++) {
            if (@unlink($path))
                return $this->_success;
            clearstatcache(TRUE, $path);
            if (!file_exists($path))
                return $this->_success;
            if ($attempt < self::DELETE_ATTEMPTS)
                usleep(self::DELETE_PAUSE_MICROSECONDS);
        }

        $handle = @fopen($path, 'r+b');
        if ($handle) {
            $emptied = flock($handle, LOCK_EX | LOCK_NB) && ftruncate($handle, 0);
            flock($handle, LOCK_UN);
            fclose($handle);
            if ($emptied) {
                log_message('debug', 'Session: file could not be deleted while in use; its data was cleared.');
                return $this->_success;
            }
        }
        log_message('error', 'Session: unable to delete or clear the session file.');
        return $this->_failure;
    }
}
