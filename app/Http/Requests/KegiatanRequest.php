<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KegiatanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (empty($this->periode_akademik_id)) {
            $active = \App\Models\PeriodeAkademik::getActive();
            if ($active) {
                $this->merge(['periode_akademik_id' => $active->id]);
            }
        }

        if (is_array($this->hari)) {
            $cleanDays = array_values(array_filter(array_map('trim', $this->hari)));
            $this->merge(['hari' => !empty($cleanDays) ? implode(', ', $cleanDays) : null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:kegiatans,id'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'uraian_tugas' => ['required', 'string'],
            'periode_akademik_id' => ['nullable', 'exists:periode_akademiks,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'hari' => ['nullable', 'string', 'max:100'],
            'estimasi_jam_mulai' => ['nullable'],
            'estimasi_jam_selesai' => ['nullable'],
            'estimasi_tanggal_mulai' => ['nullable', 'date'],
            'estimasi_tanggal_selesai' => ['nullable', 'date'],
            'estimasi_durasi_hari' => ['nullable', 'integer', 'min:0'],
            'estimasi_durasi_jam' => ['nullable', 'integer', 'min:0'],
            'file' => ['nullable', 'file'],
            'url_external' => ['nullable', 'string'],
            'waktu_mulai' => ['nullable'],
            'waktu_selesai' => ['nullable'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'alasan_pause' => ['nullable', 'string'],
            'tagged_users' => ['nullable', 'array'],
            'tagged_users.*' => ['exists:users,id'],
            'has_sub_kegiatans' => ['nullable'],
            'sub_kegiatans' => ['nullable', 'array'],
            'sub_kegiatans.*.uraian_tugas' => ['nullable', 'string', 'max:500'],
            'sub_kegiatans.*.hari' => ['nullable', 'string', 'max:100'],
            'sub_kegiatans.*.estimasi_tanggal_mulai' => ['nullable', 'date'],
            'sub_kegiatans.*.estimasi_tanggal_selesai' => ['nullable', 'date'],
            'sub_kegiatans.*.estimasi_jam_mulai' => ['nullable'],
            'sub_kegiatans.*.estimasi_jam_selesai' => ['nullable'],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'uraian_tugas.required' => 'Uraian tugas wajib diisi.',
            'periode_akademik_id.required' => 'Periode Akademik wajib dipilih.',
            'periode_akademik_id.exists' => 'Periode Akademik tidak valid.',
            'file.file' => 'File harus berupa dokumen atau berkas valid.',
            'file.max' => 'Ukuran file maksimal 5MB.',
        ];
    }
}
