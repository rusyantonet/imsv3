<?php

namespace App\Services\Import;

use App\Models\User;

interface Importer
{
    public function key(): string;

    public function label(): string;

    public function description(): string;

    /**
     * header = judul kolom di template; aliases = nama lain yang diterima saat membaca.
     *
     * @return array<string, array{header: string, required: bool, aliases: array<int, string>, help: string}>
     */
    public function columns(): array;

    /** @return array<int, array<int, string>> baris contoh template, urut sesuai kolom */
    public function example(): array;

    /**
     * Periksa semua baris tanpa menyimpan apa pun.
     *
     * @param  array<int, array{line: int, data: array<string, string>}>  $rows
     * @return array{errors: array<int, array{line: int, message: string}>, warnings: array<int, string>, summary: array<string, int>, plan: array<int, mixed>}
     */
    public function analyze(array $rows): array;

    /**
     * Simpan hasil analisis (dipanggil di dalam transaksi). Kembalikan jumlah data baru.
     *
     * @param  array<int, mixed>  $plan
     */
    public function apply(array $plan, User $user): int;
}
