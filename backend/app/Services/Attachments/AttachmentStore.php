<?php

namespace App\Services\Attachments;

use App\Models\Attachment;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Satu-satunya pintu penyimpanan foto lampiran. File disimpan di disk melalui
 * abstraksi filesystem (OD-18) dan disajikan lewat endpoint terautorisasi.
 */
class AttachmentStore
{
    /** @var list<list<string>> */
    private array $transactionPaths = [];

    public function transaction(Closure $callback): mixed
    {
        $this->transactionPaths[] = [];

        try {
            $result = DB::transaction($callback);
            $paths = array_pop($this->transactionPaths);

            if ($this->transactionPaths !== []) {
                $index = array_key_last($this->transactionPaths);
                $this->transactionPaths[$index] = [...$this->transactionPaths[$index], ...$paths];
            }

            return $result;
        } catch (Throwable $exception) {
            Storage::disk()->delete(array_pop($this->transactionPaths));

            throw $exception;
        }
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    public function storePhotos(Model $owner, array $photos): void
    {
        foreach ($photos as $file) {
            $path = $file->store('attachments/'.$owner->organization_id);

            if ($path === false) {
                throw new \RuntimeException('Failed to store attachment.');
            }

            if ($this->transactionPaths !== []) {
                $index = array_key_last($this->transactionPaths);
                $this->transactionPaths[$index][] = $path;
            }

            Attachment::query()->create([
                'attachable_type' => $owner->getMorphClass(),
                'attachable_id' => $owner->getKey(),
                'type' => Attachment::TYPE_PHOTO,
                'path' => $path,
                'mime_type' => $file->getMimeType() ?? $file->getClientMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => auth()->id(),
            ]);
        }
    }
}
