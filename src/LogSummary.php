<?php

namespace RainbowRiders\SecurityProbe;

/**
 * Counts ERROR (and worse) lines of the last 24 hours in storage/logs/*.log and lists the
 * most frequent messages. Messages are cut short and stripped of e-mail addresses, long
 * tokens and the context/stack trace, so no user data or secrets leave the server.
 *
 * PHP 7.2 compatible on purpose, like the rest of the package.
 */
class LogSummary
{
    /** Only the end of big log files is read; 24 hours rarely need more. */
    const MAX_BYTES_PER_FILE = 20971520;

    private $dir;
    private $withMessages;

    public function __construct($dir, $withMessages = true)
    {
        $this->dir = rtrim($dir, '/\\');
        $this->withMessages = $withMessages;
    }

    /**
     * @return array{errors_24h: int, top: array<int, array{message: string, count: int, last_at: string}>}
     */
    public function summarize($now = null)
    {
        $now = $now ?: time();
        $since = $now - 86400;
        $count = 0;
        $groups = [];

        foreach ($this->files($since) as $file) {
            foreach ($this->lines($file) as $line) {
                if (! preg_match('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] [\w-]+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/', $line, $m)) {
                    continue;
                }
                $at = strtotime($m[1]);
                if ($at === false || $at < $since || $at > $now + 3600) {
                    continue;
                }

                $count++;
                if (! $this->withMessages) {
                    continue;
                }

                $message = $this->clean($m[3]);
                $key = preg_replace('/\d+/', '#', $message);
                if (! isset($groups[$key])) {
                    $groups[$key] = ['message' => $message, 'count' => 0, 'last_at' => $m[1]];
                }
                $groups[$key]['count']++;
                if (strcmp($m[1], $groups[$key]['last_at']) > 0) {
                    $groups[$key]['last_at'] = $m[1];
                }
            }
        }

        usort($groups, function ($a, $b) {
            return $b['count'] - $a['count'];
        });

        return ['errors_24h' => $count, 'top' => array_slice(array_values($groups), 0, 5)];
    }

    private function files($since)
    {
        $files = glob($this->dir.'/*.log') ?: [];

        return array_values(array_filter($files, function ($file) use ($since) {
            return is_readable($file) && filemtime($file) >= $since;
        }));
    }

    private function lines($file)
    {
        $size = filesize($file);
        $handle = fopen($file, 'rb');
        if (! $handle) {
            return [];
        }
        if ($size > self::MAX_BYTES_PER_FILE) {
            fseek($handle, $size - self::MAX_BYTES_PER_FILE);
            fgets($handle); // skip the partial first line
        }

        $lines = [];
        while (($line = fgets($handle)) !== false) {
            // Stack trace lines never start with "[20", so skip them cheaply.
            if (strncmp($line, '[20', 3) === 0) {
                $lines[] = rtrim($line, "\r\n");
            }
        }
        fclose($handle);

        return $lines;
    }

    private function clean($message)
    {
        // Laravel appends the context as JSON ({"exception":"[object] ..."}, {"userId":...}).
        $message = preg_replace('/\s+\{".*$/', '', $message);
        $message = preg_replace('/\s+\[\]\s*\[\]\s*$/', '', $message);
        $message = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $message);
        $message = preg_replace('/\b[A-Za-z0-9_\-]{32,}\b/', '[token]', $message);
        $message = trim($message);
        if ($message === '') {
            return '(empty message)';
        }

        return function_exists('mb_substr') ? mb_substr($message, 0, 200) : substr($message, 0, 200);
    }
}
