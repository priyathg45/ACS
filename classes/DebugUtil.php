<?php

class DebugUtil
{
    /**
     * Check if debug mode is enabled
     * @return bool
     */
    public static function isDebugModeEnabled(): bool
    {
        $debugMode = getenv('DEBUG_MODE');
        if ($debugMode === false && isset($_ENV['DEBUG_MODE'])) {
            $debugMode = $_ENV['DEBUG_MODE'];
        }
        
        if ($debugMode === false || $debugMode === null || $debugMode === '') {
            // Fallback: parse .env directly
            $envPath = realpath(__DIR__ . '/../.env');
            if ($envPath && is_readable($envPath)) {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    if (str_starts_with(trim($line), '#')) continue;
                    $pos = strpos($line, '=');
                    if ($pos === false) continue;
                    $k = trim(substr($line, 0, $pos));
                    $v = trim(substr($line, $pos + 1));
                    $v = trim($v, "\"'");
                    if ($k === 'DEBUG_MODE') {
                        $debugMode = $v;
                        break;
                    }
                }
            }
        }
        
        return strtolower(trim($debugMode ?? '')) === 'true';
    }
}
