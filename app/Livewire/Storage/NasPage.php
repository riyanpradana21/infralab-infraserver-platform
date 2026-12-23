<?php

namespace App\Livewire\Storage;

use App\Contracts\Infrastructure\NasProviderInterface;
use App\Models\NasDevice;
use App\Models\NasFileActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('NAS Storage & File Browser')]
class NasPage extends Component
{
    use WithFileUploads;

    public string $currentPath = 'vm-backups';
    public $uploadFile;
    public string $newFolderName = '';
    public string $flashMessage = '';
    public string $errorMessage = '';

    public function createFolder(NasProviderInterface $provider): void
    {
        $this->validate(['newFolderName' => 'required|string|max:64']);
        $nas = NasDevice::firstOrFail();
        $path = trim($this->currentPath . '/' . $this->newFolderName, '/');
        $provider->createFolder($nas, $path);
        $this->newFolderName = '';
        $this->flashMessage = "Created folder {$path}.";
    }

    public function upload(NasProviderInterface $provider): void
    {
        $this->validate(['uploadFile' => 'required|file|max:10240']);
        $nas = NasDevice::firstOrFail();
        $name = basename($this->uploadFile->getClientOriginalName());
        $path = trim($this->currentPath . '/' . $name, '/');
        try {
            $provider->uploadFile($nas, $path, $this->uploadFile->get(), Auth::user()?->email ?? 'nas_admin');
            $this->reset('uploadFile');
            $this->errorMessage = '';
            $this->flashMessage = "Uploaded {$name} to NAS.";
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function download(string $path, NasProviderInterface $provider)
    {
        $nas = NasDevice::firstOrFail();
        $res = $provider->downloadFile($nas, $path, Auth::user()?->email ?? 'nas_admin');
        return response()->streamDownload(fn () => print($res['content']), basename($path));
    }

    public function deleteFile(string $path, NasProviderInterface $provider): void
    {
        $nas = NasDevice::firstOrFail();
        $provider->deleteFile($nas, $path, Auth::user()?->email ?? 'nas_admin');
        $this->flashMessage = "Deleted {$path}.";
    }

    public function simulateFailure(NasProviderInterface $provider): void
    {
        $provider->simulateFailure(NasDevice::firstOrFail());
        $this->flashMessage = 'Simulated RAID disk failure triggered.';
    }

    public function simulateRecovery(NasProviderInterface $provider): void
    {
        $provider->simulateRecovery(NasDevice::firstOrFail());
        $this->flashMessage = 'Simulated RAID recovery completed.';
    }

    public function render(NasProviderInterface $provider)
    {
        $nas = NasDevice::with('storagePools')->first();
        $items = $nas ? $provider->listFiles($nas, $this->currentPath) : [];

        return view('livewire.storage.nas-page', [
            'nas' => $nas,
            'items' => $items,
            'activities' => NasFileActivity::latest()->take(8)->get(),
        ]);
    }
}
