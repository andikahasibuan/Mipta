<?php

namespace App\Http\Requests\Distributor;

use App\Models\Distribution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DistributionReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $distribution = $this->route('distribution');

        if ($distribution instanceof Distribution) {
            abort_unless(Gate::allows('update', $distribution), 404);
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'recipient_store_id' => ['required', 'integer', 'exists:recipient_stores,id'],
            'cartons' => ['required', 'integer', 'min:1', 'max:100'],
            'package_size' => ['required', Rule::in(['1L', '2L'])],
        ];

        if (! $this->route('distribution') instanceof Distribution) {
            $rules['distribution_date'] = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];
            $rules['submission_token'] = ['required', 'uuid'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cartons.max' => 'Jumlah penyaluran maksimal 100 karton.',
            'cartons.min' => 'Jumlah penyaluran minimal 1 karton.',
            'cartons.integer' => 'Jumlah penyaluran harus berupa angka bulat.',
            'package_size.required' => 'Ukuran kemasan wajib dipilih.',
            'package_size.in' => 'Ukuran kemasan harus 1L atau 2L.',
            'distribution_date.required' => 'Tanggal penyaluran wajib diisi.',
            'distribution_date.date_format' => 'Format tanggal penyaluran tidak valid.',
            'distribution_date.before_or_equal' => 'Tanggal penyaluran tidak boleh melebihi hari ini.',
        ];
    }
}
