<?php

namespace App\Http\Requests\Akreditasi;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateProjectStatusRequest extends BaseApiRequest
{
    /**
     * Otorisasi:
     * - PATCH /projects/{id}/status: Eksklusif untuk role Kaprodi.
     * - PUT /projects/{id}/status: Role Kaprodi dan Administrator.
     */
    public function authorize(): bool
    {
        $role = strtoupper((string) ($this->user()?->role ?? ''));

        if ($this->isMethod('PUT')) {
            return in_array($role, ['KAPRODI', 'ADMINISTRATOR'], true);
        }

        return $role === 'KAPRODI';
    }

    /**
     * Aturan validasi status project akreditasi.
     * Status Selesai tidak memakai data SK atau tanggal verifikasi akreditasi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status_project' => 'required|string|in:Draft,On Progress,Pending,Cancel,Pengisian,Review,Selesai',
        ];
    }
}
