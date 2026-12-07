<?php

namespace App\Http\Requests\Distributor;

use App\Models\RecipientStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecipientStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $submissionToken = $this->input('submission_token');
        $existingSubmission = is_string($submissionToken)
            && preg_match('/^[0-9a-f-]{36}$/i', $submissionToken) === 1
                ? RecipientStore::query()
                    ->where('submission_token', $submissionToken)
                    ->where('distributor_id', $this->user()?->distributor_id)
                    ->first()
                : null;
        $nameRule = Rule::unique('recipient_stores', 'name')
            ->where('market_id', $this->integer('market_id'));
        $nibRule = Rule::unique('recipient_stores', 'nib');

        if ($existingSubmission !== null) {
            $nameRule->ignore($existingSubmission->id);
            $nibRule->ignore($existingSubmission->id);
        }

        return [
            'market_id' => ['required', 'integer', 'exists:markets,id'],
            'name' => [
                'required',
                'string',
                'max:50',
                'regex:/^(?=.*[A-Za-z])[A-Za-z0-9\s.\'-]+$/',
                $nameRule,
            ],
            'alamat' => ['nullable', 'string', 'max:255', 'regex:/^(?=.*[A-Za-z])[A-Za-z0-9\s.,\/\'-]+$/'],
            'nib' => ['required', 'digits:13', $nibRule],
            'submission_token' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Nama toko harus mengandung huruf dan hanya boleh berisi huruf, angka, spasi, titik, apostrof, dan tanda hubung.',
            'name.max' => 'Nama toko maksimal 50 karakter.',
            'name.unique' => 'Nama toko sudah terdaftar di pasar tersebut.',
            'alamat.regex' => 'Detail alamat harus mengandung huruf dan hanya boleh berisi huruf, angka, spasi, dan tanda baca (.,/\'-).',
            'nib.digits' => 'NIB harus terdiri dari tepat 13 angka.',
            'nib.unique' => 'NIB sudah digunakan toko lain.',
        ];
    }
}
