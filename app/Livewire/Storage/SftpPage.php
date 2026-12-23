<?php

namespace App\Livewire\Storage;

use App\Contracts\Infrastructure\SftpProviderInterface;
use App\Models\SftpServer;
use App\Models\SftpTransfer;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('SFTP Server Management')]
class SftpPage extends Component
{
    use WithFileUploads;

    public $uploadFile;
    public string $targetDir = 'backups';
    public string $flashMessage = '';

    public function upload(SftpProviderInterface $provider): void
    {
        $this->validate(['uploadFile' => 'required|file|max:10240', 'targetDir' => 'required|string|max:120']);
        $server = SftpServer::firstOrFail();
        $name = basename($this->uploadFile->getClientOriginalName());
        $remotePath = trim($this->targetDir, '/') . '/' . $name;
        $provider->uploadFile($server, $remotePath, $this->uploadFile->get(), Auth::user()?->email ?? 'infra_sftp');
        $this->reset('uploadFile');
        $this->flashMessage = "Uploaded {$name} to SFTP storage.";
    }

    public function download(string $path, SftpProviderInterface $provider)
    {
        $server = SftpServer::firstOrFail();
        $res = $provider->downloadFile($server, $path, Auth::user()?->email ?? 'infra_sftp');
        return response()->streamDownload(fn () => print($res['content']), basename($path));
    }

    public function deleteFile(string $path, SftpProviderInterface $provider): void
    {
        $server = SftpServer::firstOrFail();
        $provider->deleteFile($server, $path, Auth::user()?->email ?? 'infra_sftp');
        $this->flashMessage = "Deleted {$path}.";
    }

    public function render(SftpProviderInterface $provider)
    {
        $server = SftpServer::with('users')->first();
        $files = $server ? $provider->listFiles($server, $this->targetDir) : [];

        return view('livewire.storage.sftp-page', [
            'server' => $server,
            'files' => $files,
            'transfers' => SftpTransfer::latest()->take(10)->get(),
        ]);
    }
}
