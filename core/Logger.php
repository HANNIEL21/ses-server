<?php
// core/Logger.php

class Logger
{
    private string $logFile;

    // Define log levels as constants
    public const LEVEL_INFO = 'INFO';
    public const LEVEL_WARNING = 'WARNING';
    public const LEVEL_ERROR = 'ERROR';

    public function __construct(string $logFile = __DIR__ . '/../storage/logs/app.log')
    {
        $this->logFile = $logFile;

        // Ensure log directory exists
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        // Ensure the log file is writable or can be created
        if (!is_writable($dir)) {
            throw new RuntimeException("Log directory is not writable: $dir");
        }
    }

    /**
     * Write a log message.
     */
    private function write(string $level, string $message, array $context = []): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $contextJson = !empty($context) ? json_encode($context) : '';
        $formatted = "[$timestamp] [$level] $message";

        if ($contextJson) {
            $formatted .= " | Context: $contextJson";
        }

        $formatted .= PHP_EOL;

        // Write to log file
        file_put_contents($this->logFile, $formatted, FILE_APPEND);

        // Output to terminal if running via CLI
        if (php_sapi_name() === 'cli') {
            fwrite(STDOUT, $formatted);
        }
    }

    /**
     * Log an info message.
     */
    public function info(string $message, array $context = []): void
    {
        $this->write(self::LEVEL_INFO, $message, $context);
    }

    /**
     * Log a warning message.
     */
    public function warn(string $message, array $context = []): void
    {
        $this->write(self::LEVEL_WARNING, $message, $context);
    }

    /**
     * Log an error message.
     */
    public function error(string $message, array $context = []): void
    {
        $this->write(self::LEVEL_ERROR, $message, $context);
    }
}
