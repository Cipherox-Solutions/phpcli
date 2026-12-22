<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Terminal;

use Cipherox\PhpCli\TerminalException;
use Icphp\Core\Attribute\Throws;

/** The real console: STDIN, STDOUT and STDERR of the PHP process. */
final class SystemTerminal implements Terminal
{
    private readonly bool $isWindows;
    private ?bool $colorEnabled = null;

    public function __construct()
    {
        $this->isWindows = PHP_OS_FAMILY === 'Windows';
    }

    public function isInteractive(): bool
    {
        return stream_isatty(STDIN) && stream_isatty(STDOUT);
    }

    public function supportsKeys(): bool
    {
        if (!$this->isInteractive()) {
            return false;
        }
        return $this->isWindows || $this->readTerminalMode() !== '';
    }

    public function supportsColor(): bool
    {
        if ($this->colorEnabled !== null) {
            return $this->colorEnabled;
        }
        $this->colorEnabled = getenv('NO_COLOR') === false && stream_isatty(STDOUT);
        if ($this->colorEnabled && $this->isWindows) {
            $this->colorEnabled = sapi_windows_vt100_support(STDOUT, true);
        }
        return $this->colorEnabled;
    }

    public function write(string $text): void
    {
        fwrite(STDOUT, $text);
    }

    public function writeError(string $text): void
    {
        fwrite(STDERR, $text);
    }

    public function readLine(): ?string
    {
        $line = fgets(STDIN);
        return $line === false ? null : rtrim($line, "\r\n");
    }

    #[Throws(TerminalException::class)]
    public function readKey(): KeyPress
    {
        return $this->isWindows ? $this->readWindowsKey() : $this->readPosixKey();
    }

    // PHP has no raw console input on Windows; PowerShell's ReadKey is the one portable way to get arrow keys.
    #[Throws(TerminalException::class)]
    private function readWindowsKey(): KeyPress
    {
        $output = shell_exec(
            'powershell -NoProfile -Command "$k=$Host.UI.RawUI.ReadKey(\'NoEcho,IncludeKeyDown\'); '
            . '$k.VirtualKeyCode; [int][char]$k.Character"'
        );
        if (!is_string($output)) {
            throw new TerminalException('Could not read a key through PowerShell.');
        }
        $codes = explode("\n", trim($output));
        $virtualKeyCode = $codes[0];
        $characterCode = $codes[1] ?? "0";

        return match ((int) $virtualKeyCode) {
            38 => new KeyPress(Key::Up),
            40 => new KeyPress(Key::Down),
            13 => new KeyPress(Key::Enter),
            27 => new KeyPress(Key::Escape),
            default => (int) $characterCode >= 32
                ? KeyPress::character(mb_chr((int) $characterCode))
                : new KeyPress(Key::Other),
        };
    }

    #[Throws(TerminalException::class)]
    private function readPosixKey(): KeyPress
    {
        $savedMode = $this->readTerminalMode();
        if ($savedMode === '') {
            throw new TerminalException('Could not read the terminal mode with stty.');
        }
        shell_exec('stty -icanon -echo');
        try {
            $character = fread(STDIN, 1);
            if ($character === false || $character === '') {
                return new KeyPress(Key::Escape);
            }
            if ($character === "\033") {
                return $this->readEscapeSequence();
            }
            return match ($character) {
                "\n", "\r" => new KeyPress(Key::Enter),
                default => ord($character) >= 32 ? KeyPress::character($character) : new KeyPress(Key::Other),
            };
        } finally {
            shell_exec('stty ' . escapeshellarg($savedMode));
        }
    }

    // A lone Esc and the start of an arrow key look the same; whatever follows within 50 ms decides.
    private function readEscapeSequence(): KeyPress
    {
        $readable = [STDIN];
        $unused = null;
        if (stream_select($readable, $unused, $unused, 0, 50_000) !== 1) {
            return new KeyPress(Key::Escape);
        }
        return match (fread(STDIN, 2)) {
            '[A' => new KeyPress(Key::Up),
            '[B' => new KeyPress(Key::Down),
            default => new KeyPress(Key::Other),
        };
    }

    private function readTerminalMode(): string
    {
        $mode = shell_exec('stty -g 2>/dev/null');
        return is_string($mode) ? trim($mode) : '';
    }
}
