<?php

namespace App\Livewire\Concerns;

/**
 * Pesan sukses/gagal sebagai properti komponen (bukan session flash),
 * supaya muncul benar di pembaruan Livewire.
 */
trait WithFlash
{
    public ?string $ok = null;

    public ?string $err = null;

    protected function success(string $message): void
    {
        $this->ok = $message;
        $this->err = null;
    }

    protected function fail(string $message): void
    {
        $this->err = $message;
        $this->ok = null;
    }

    protected function clearFlash(): void
    {
        $this->ok = null;
        $this->err = null;
    }
}
