<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;
use Illuminate\Support\Str;
use RuntimeException;

class FtpAttachmentService
{
    private const PICTURE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    // Renames done inside the current transaction, so they can be undone
    private $moves = [];

    private $backups = [];

    // Temporary name first: the record id is only known after the database insert
    public function upload(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $folder = in_array($extension, self::PICTURE_EXTENSIONS, true) ? 'pictures' : 'documents';
        $path = $folder.'/tmp-'.Str::uuid().'.'.$extension;

        $connection = $this->connect();

        try {
            // Fails silently when the folder already exists
            @ftp_mkdir($connection, $this->getFullPath($folder));

            if (! @ftp_put($connection, $this->getFullPath($path), $file->getRealPath(), FTP_BINARY)) {
                @ftp_delete($connection, $this->getFullPath($path)); // remove a partial file
                throw new RuntimeException('Gagal upload file ke server FTP.');
            }
        } finally {
            @ftp_close($connection);
        }

        return $path;
    }

    // Database transaction that undoes FTP renames and removes the uploads when saving fails
    public function transaction(callable $save, array $uploaded = [])
    {
        $this->moves = [];
        $this->backups = [];

        try {
            $result = DB::transaction($save);
        } catch (Throwable $e) {
            $this->undoMoves();
            $this->delete($uploaded);

            throw $e;
        }

        $this->delete($this->backups);

        return $result;
    }

    // Gives a fresh upload its final name: module-column-id.ext
    public function nameUpload(Model $model, string $column, string $module): void
    {
        $path = (string) $model->{$column};

        if (strpos(basename($path), 'tmp-') !== 0) {
            return;
        }

        $target = $this->buildPath($path, $module, $column, $model->getKey());

        if (! $this->move($path, $target)) {
            throw ValidationException::withMessages([$column => 'Gagal memberi nama file di server FTP. Data tidak disimpan.']);
        }

        $model->forceFill([$column => $target])->save();
    }

    // Renames a stored file to another column name. Keeps the old path if that fails
    public function renameStored(string $path, string $module, string $column, $id): string
    {
        $target = $this->buildPath($path, $module, $column, $id);

        return $path !== $target && $this->move($path, $target) ? $target : $path;
    }

    private function buildPath(string $path, string $module, string $column, $id): string
    {
        $name = config('ftp_attachment.prefix')."$module-$column-$id.".pathinfo($path, PATHINFO_EXTENSION);

        return dirname($path).'/'.$name;
    }

    private function move(string $from, string $to): bool
    {
        try {
            $connection = $this->connect();
        } catch (RuntimeException $e) {
            return false;
        }

        // Keep a copy of a file that already has the target name until the commit
        $backup = $to.'.bak';
        @ftp_delete($connection, $this->getFullPath($backup));

        if (@ftp_rename($connection, $this->getFullPath($to), $this->getFullPath($backup))) {
            $this->moves[] = [$to, $backup];
            $this->backups[] = $backup;
        }

        $success = @ftp_rename($connection, $this->getFullPath($from), $this->getFullPath($to));
        @ftp_close($connection);

        if ($success) {
            $this->moves[] = [$from, $to];
        }

        return $success;
    }

    private function undoMoves(): void
    {
        if (! $this->moves) {
            return;
        }

        try {
            $connection = $this->connect();
        } catch (RuntimeException $e) {
            logger()->warning('FTP renames not undone', ['moves' => $this->moves]);

            return;
        }

        foreach (array_reverse($this->moves) as [$from, $to]) {
            if (! @ftp_rename($connection, $this->getFullPath($to), $this->getFullPath($from))) {
                logger()->warning('FTP rename not undone', ['from' => $from, 'to' => $to]);
            }
        }

        @ftp_close($connection);
        $this->moves = [];
    }

    // Best effort: a failed delete is logged and never breaks the request
    public function delete(array $paths): void
    {
        $paths = array_filter($paths);

        if (! $paths) {
            return;
        }

        try {
            $connection = $this->connect();
        } catch (RuntimeException $e) {
            logger()->warning('FTP files not deleted', ['paths' => $paths, 'reason' => $e->getMessage()]);

            return;
        }

        foreach ($paths as $path) {
            if (! @ftp_delete($connection, $this->getFullPath($path))) {
                logger()->warning('FTP file not deleted', ['path' => $path]);
            }
        }

        @ftp_close($connection);
    }

    // Downloads to a temporary file and returns its location
    public function downloadToTemp(string $path): string
    {
        $connection = $this->connect();
        $temp = tempnam(sys_get_temp_dir(), 'ftp');
        $success = @ftp_get($connection, $temp, $this->getFullPath($path), FTP_BINARY);
        @ftp_close($connection);

        if (! $success) {
            @unlink($temp);
            throw new RuntimeException('File tidak ditemukan di server FTP.');
        }

        return $temp;
    }

    private function getFullPath(string $path): string
    {
        return rtrim(config('ftp_attachment.root'), '/').'/'.$path;
    }

    private function connect()
    {
        if (! function_exists('ftp_connect')) {
            throw new RuntimeException('Ekstensi PHP FTP belum aktif.');
        }

        $config = config('ftp_attachment');
        $connection = @ftp_connect((string) $config['host'], $config['port'], $config['timeout']);

        if (! $connection) {
            throw new RuntimeException('Tidak bisa konek ke server FTP.');
        }

        if (! @ftp_login($connection, (string) $config['username'], (string) $config['password'])) {
            @ftp_close($connection);
            throw new RuntimeException('Login FTP gagal.');
        }

        @ftp_pasv($connection, true);

        return $connection;
    }
}
