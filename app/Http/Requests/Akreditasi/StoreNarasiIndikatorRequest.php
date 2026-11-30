<?php

namespace App\Http\Requests\Akreditasi;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

/**
 * Hanya narasi PIC, tautan bukti PIC, dan catatan revisi yang boleh ditulis.
 */
class StoreNarasiIndikatorRequest extends BaseApiRequest
{
    private const IMMUTABLE_FIELDS = [
        'kalimat_otomatis',
        'status_kalimat',
        'generated_at',
        'source_fingerprint',
        'data_snapshot',
        'is_locked',
    ];

    public function rules(): array
    {
        return [
            'kalimat_otomatis' => ['prohibited'],
            'status_kalimat' => ['prohibited'],
            'generated_at' => ['prohibited'],
            'source_fingerprint' => ['prohibited'],
            'data_snapshot' => ['prohibited'],
            'is_locked' => ['prohibited'],
            'narasi_pic' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'link_evidence' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'evidences' => ['sometimes', 'array', 'max:20'],
            'evidences.*' => ['string', 'max:2048'],
            'catatan_revisi' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Tolak field lain dengan 422; immutable sudah ditangani sebagai 409 di failedValidation().
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowed = array_merge(self::IMMUTABLE_FIELDS, [
                'narasi_pic',
                'link_evidence',
                'evidences',
                'catatan_revisi',
            ]);
            $frameworkKeys = ['_method', '_token'];
            $unknown = array_diff(array_keys($this->all()), $allowed, $frameworkKeys);

            foreach ($unknown as $field) {
                $validator->errors()->add((string) $field, 'Field ini tidak dikenal pada endpoint narasi PIC.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'kalimat_otomatis.prohibited' => 'Kalimat otomatis bersifat immutable dan tidak boleh diubah lewat endpoint narasi.',
            'status_kalimat.prohibited' => 'Status kalimat dikelola sistem dan tidak boleh diubah lewat endpoint narasi.',
            'generated_at.prohibited' => 'Waktu generate dikelola sistem dan tidak boleh diubah.',
            'source_fingerprint.prohibited' => 'Sidik sumber dikelola sistem dan tidak boleh diubah.',
            'data_snapshot.prohibited' => 'Snapshot data dikelola sistem dan tidak boleh diubah.',
            'is_locked.prohibited' => 'Status kunci kalimat dikelola sistem dan tidak boleh diubah.',
        ];
    }

    /**
     * Percobaan mengubah data beku harus 409 Conflict, bukan 422 maupun diabaikan.
     */
    protected function failedValidation(Validator $validator): never
    {
        foreach (self::IMMUTABLE_FIELDS as $field) {
            if ($this->has($field)) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Kalimat otomatis dan metadata snapshot bersifat immutable.',
                    'data' => null,
                    'errors' => [
                        $field => ['Field ini tidak boleh dikirim pada endpoint narasi PIC.'],
                    ],
                ], 409));
            }
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validasi gagal, silakan periksa data input Anda',
            'data' => null,
            'errors' => $validator->errors(),
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY));
    }
}
