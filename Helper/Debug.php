<?php

namespace CreationLabs\Helper;

class Debug
{
    public static function dumpc(mixed $msg, string $bgColor = 'default'): void
    {
        $backgrounds = [
            'b'   => 40, // black
            'r'     => 41, // red
            'g'   => 42, // green
            'y'  => 43, // yellow
            'bl'    => 44, // blue
            'm' => 45, // magenta
            'c'    => 46, // cyan
            'w'   => 47, // white

            // bright
            'bg_gray'       => 100,
            'bg_bright_red' => 101,
            'bg_bright_green' => 102,
            'bg_bright_yellow' => 103,
            'bg_bright_blue' => 104,
            'bg_bright_magenta' => 105,
            'bg_bright_cyan' => 106,
            'bg_bright_white' => 107,
        ];

        // Default background
        $bgCode = $backgrounds[$bgColor] ?? 41; // red if unknown

        // Pick contrasting foreground automatically
        $lightBackgrounds = [43, 47, 103, 107]; // yellow, white, bright yellow, bright white
        $fgCode = in_array($bgCode, $lightBackgrounds, true) ? 30 : 97;
        // 30 = black, 97 = bright white

        // Normalize the message
        if (is_array($msg) || is_object($msg)) {
            $msg = print_r($msg, true);
        } elseif (!is_string($msg)) {
            $msg = var_export($msg, true);
        }

        echo "\033[{$fgCode};{$bgCode}m {$msg} \033[0K\n";
    }
}