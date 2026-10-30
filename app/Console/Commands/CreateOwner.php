<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Rules\PasswordBytes;
use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateOwner extends Command
{
    protected $signature = 'maggot:create-owner';

    protected $description = 'Buat Owner pertama secara interaktif, tanpa password di source atau argumen command.';

    public function handle(AuditService $audit): int
    {
        if (User::query()->where('role', 'owner')->exists()) {
            $this->error('Owner sudah ada. Gunakan fitur pemulihan password bila diperlukan.');

            return self::FAILURE;
        }
        if (! $this->input->isInteractive()) {
            $this->error('Command harus dijalankan interaktif agar password tidak berada dalam argumen.');

            return self::FAILURE;
        }
        $data = ['name' => trim((string) $this->ask('Nama Owner')), 'email' => mb_strtolower(trim((string) $this->ask('Email Owner'))),
            'password' => (string) $this->secret('Kata sandi Owner (minimal 12 karakter)', false),
            'password_confirmation' => (string) $this->secret('Ulangi kata sandi Owner', false)];
        $validator = Validator::make($data, ['name' => 'required|string|max:80', 'email' => 'required|email|max:255|unique:users,email', 'password' => ['required', 'string', 'min:12', 'confirmed', new PasswordBytes]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }
        $lock = 'maggot_owner_'.config('database.connections.mysql.database');
        $acquired = DB::selectOne('SELECT GET_LOCK(?,10) AS acquired', [$lock]);
        if ((int) $acquired->acquired !== 1) {
            $this->error('Bootstrap sedang dipakai. Coba lagi.');

            return self::FAILURE;
        }
        try {
            DB::transaction(function () use ($data, $audit): void {
                if (User::query()->where('role', 'owner')->exists()) {
                    throw new \RuntimeException('Owner sudah dibuat proses lain.');
                }
                $owner = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
                $owner->forceFill(['role' => 'owner', 'status' => 'active'])->save();
                $audit->record($owner, 'owner.bootstrapped', $owner);
            });
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        $this->info('Owner aktif berhasil dibuat. Silakan login.');

        return self::SUCCESS;
    }
}
