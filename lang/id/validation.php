<?php

return [
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi untuk tindakan ini.',
    'required_with' => ':attribute wajib diisi untuk melanjutkan.',
    'email' => 'Masukkan alamat email yang valid.',
    'current_password' => 'Kata sandi saat ini salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'unique' => ':attribute sudah digunakan.',
    'exists' => ':attribute tidak ditemukan.',
    'string' => ':attribute harus berupa teks.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'boolean' => 'Pilihan :attribute tidak sesuai.',
    'date_format' => 'Format :attribute tidak sesuai.',
    'in' => 'Pilihan :attribute tidak tersedia.',
    'between' => ['numeric' => ':attribute harus antara :min dan :max.'],
    'min' => ['string' => ':attribute minimal :min karakter.', 'numeric' => ':attribute minimal :min.'],
    'max' => ['string' => ':attribute maksimal :max karakter.', 'numeric' => ':attribute maksimal :max.'],
    'attributes' => [
        'email' => 'Email', 'name' => 'Nama', 'current_password' => 'Kata sandi saat ini',
        'password' => 'Kata sandi', 'rating' => 'Penilaian', 'reason' => 'Alasan', 'solution' => 'Solusi',
        'action' => 'Tindakan', 'comment' => 'Komentar', 'role' => 'Peran', 'priority' => 'Prioritas', 'from' => 'Tanggal mulai',
        'to' => 'Tanggal akhir', 'category_id' => 'Kategori', 'assignee_id' => 'Petugas', 'program_studi' => 'Program studi',
        'q' => 'Pencarian', 'status' => 'Status', 'page' => 'Halaman', 'active' => 'Status akun',
    ],
];
