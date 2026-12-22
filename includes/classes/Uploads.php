<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Receives files in small pieces. The size of one request therefore stays below any hosting limit (upload_max_filesize,
 * post_max_size), however large the photograph or backup is. Pieces are kept in <private>/tmp until the last one arrives.
 */
final class Uploads
{
    /** Bytes per piece the browser may send. */
    public static function pieceSize(): int
    {
        $limits = array_filter([ImageTool::iniBytes((string) ini_get('upload_max_filesize')), ImageTool::iniBytes((string) ini_get('post_max_size')) - 65536], static fn (int $n): bool => $n > 0);
        return max(262144, min(4194304, (int) (($limits === [] ? 4194304 : min($limits)) * 0.9)));
    }

    /**
     * Store one piece. Returns the path of the complete file after the last piece, else null.
     *
     * @param array<string,mixed> $post uid, index, total, size
     * @param array<string,mixed>|null $file entry of $_FILES
     */
    public static function piece(array $post, ?array $file, int $max): ?string
    {
        $uid   = is_string($post['uid'] ?? null) && preg_match('/^[a-z0-9]{16,40}$/', $post['uid']) ? $post['uid'] : throw new UserError('Invalid upload.');
        $index = filter_var($post['index'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        $total = filter_var($post['total'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        $size  = filter_var($post['size'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($index === false || $total === false || $size === false || $index >= $total) {
            throw new UserError('Invalid upload.');
        }
        if ($size > $max) {
            throw new UserError('This file is too large (' . Text::bytes($size) . '). The limit is ' . Text::bytes($max) . '.');
        }
        $why = match ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The server refused a piece of this file because of its upload limit.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server has no writable temporary folder.',
            default => 'The upload was interrupted. Please try again.',
        };
        if ($why !== null || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new UserError($why ?? 'Invalid upload.');
        }

        self::tidy();
        $part = Vault::dir('tmp') . '/' . $uid . '.part';
        if ($index === 0) {
            @unlink($part);
        } elseif (!is_file($part)) {
            throw new UserError('The upload was interrupted. Please try again.', 409);
        }
        $free = @disk_free_space(Vault::dir());
        if ($free !== false && $free < $size + 52428800) {
            throw new UserError('There is not enough free disk space on the server.', 507);
        }
        $out = fopen($part, 'ab');
        $in  = fopen((string) $file['tmp_name'], 'rb');
        $ok  = $out !== false && $in !== false && flock($out, LOCK_EX) && stream_copy_to_stream($in, $out) === (int) $file['size'];
        if (is_resource($in)) { fclose($in); }
        if (is_resource($out)) { fclose($out); }
        clearstatcache(true, $part);
        $have = (int) @filesize($part);
        if (!$ok || $have > $size) {
            @unlink($part);
            throw new UserError('The upload was interrupted. Please try again.', 409);
        }
        if ($index < $total - 1) {
            return null;
        }
        if ($have !== $size) {
            @unlink($part);
            throw new UserError('The upload was incomplete. Please try again.', 409);
        }
        return $part;
    }

    public static function cancel(mixed $uid): void
    {
        if (is_string($uid) && preg_match('/^[a-z0-9]{16,40}$/', $uid)) {
            @unlink(Vault::dir('tmp') . '/' . $uid . '.part');
        }
    }

    /** Remove abandoned pieces after a day. */
    private static function tidy(): void
    {
        foreach (glob(Vault::dir('tmp') . '/*') ?: [] as $f) {
            if (is_file($f) && filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
    }
}
