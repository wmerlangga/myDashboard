<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class FtpAttachmentService
{
    private const PICTURE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    // Returns the path relative to the FTP root, e.g. documents/invoice-xxx.pdf
    public function upload(UploadedFile $file, string $label): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $folder = in_array($extension, self::PICTURE_EXTENSIONS, true) ? 'pictures' : 'documents';
        $path = $folder.'/'.Str::slug($label).'-'.Str::uuid().'.'.$extension;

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
