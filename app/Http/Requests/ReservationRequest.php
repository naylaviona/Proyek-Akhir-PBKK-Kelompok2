<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservationRequest extends FormRequest
{
    public const JAM_BUKA = '07:00';
    public const JAM_TUTUP = '20:00';
    public const MAKS_DURASI_MENIT = 240;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('is_active', true)],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
            'keperluan' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'room_id.required' => 'Ruang wajib dipilih.',
            'room_id.exists' => 'Ruang tidak tersedia.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'jumlah_peserta.required' => 'Jumlah peserta wajib diisi.',
            'jumlah_peserta.integer' => 'Jumlah peserta harus berupa angka.',
            'jumlah_peserta.min' => 'Jumlah peserta minimal 1 orang.',
            'keperluan.required' => 'Keperluan wajib diisi.',
            'keperluan.min' => 'Keperluan minimal 5 karakter.',
            'keperluan.max' => 'Keperluan maksimal 255 karakter.',
        ];
    }

    /** Aturan bisnis tambahan; dijalankan hanya jika validasi dasar sudah lolos. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $room = Room::find($this->input('room_id'));
            $mulai = $this->input('jam_mulai');
            $selesai = $this->input('jam_selesai');

            if ($this->integer('jumlah_peserta') > $room->kapasitas) {
                $v->errors()->add('jumlah_peserta', "Jumlah peserta melebihi kapasitas ruang ({$room->kapasitas} orang).");
            }

            if ($mulai < self::JAM_BUKA || $selesai > self::JAM_TUTUP) {
                $v->errors()->add('jam_mulai', 'Reservasi hanya dapat dilakukan pukul '.self::JAM_BUKA.' - '.self::JAM_TUTUP.'.');
            }

            $durasi = (strtotime($selesai) - strtotime($mulai)) / 60;
            if ($durasi > self::MAKS_DURASI_MENIT) {
                $v->errors()->add('jam_selesai', 'Durasi reservasi maksimal 4 jam.');
            }

            if ($this->input('tanggal') === now()->toDateString() && $mulai <= now()->format('H:i')) {
                $v->errors()->add('jam_mulai', 'Jam mulai sudah lewat.');
            }
        });
    }
}
