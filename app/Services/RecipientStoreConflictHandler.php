<?php

namespace App\Services;

use App\Models\RecipientStore;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class RecipientStoreConflictHandler
{
    /**
     * Convert store name and NIB constraint violations into field validation errors.
     */
    public function throwValidationException(
        array $validated,
        ?int $ignoreStoreId,
        UniqueConstraintViolationException $exception,
    ): never {
        $duplicateName = RecipientStore::query()
            ->where('market_id', $validated['market_id'])
            ->where('name', $validated['name'])
            ->when($ignoreStoreId !== null, fn ($query) => $query->whereKeyNot($ignoreStoreId))
            ->exists();

        if ($duplicateName) {
            throw ValidationException::withMessages([
                'name' => 'Nama toko sudah terdaftar di pasar tersebut.',
            ]);
        }

        $duplicateNib = RecipientStore::query()
            ->where('nib', $validated['nib'])
            ->when($ignoreStoreId !== null, fn ($query) => $query->whereKeyNot($ignoreStoreId))
            ->exists();

        if ($duplicateNib) {
            throw ValidationException::withMessages([
                'nib' => 'NIB sudah digunakan toko lain.',
            ]);
        }

        throw $exception;
    }
}
