<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Memeriksa target dan konfigurasi tanpa menjalankan migration atau menulis database. */
class DeploymentCheck extends Command
{
    protected $signature = 'maggot:deployment-check {--production : Wajibkan pengaturan produksi}';

    protected $description = 'Periksa kesiapan deployment secara baca-saja tanpa mencetak secret.';

    public function handle(): int
    {
        $production = $this->option('production') || app()->environment('production');
        $checks = ['Driver database MySQL' => config('database.default') === 'mysql', 'APP_KEY tersedia' => filled(config('app.key')), 'Storage dapat ditulis' => is_writable(storage_path()) && is_writable(app()->bootstrapPath('cache'))];
        $manifest = public_path('build/manifest.json');
        $checks['Build aset tersedia'] = is_file($manifest);
        if (is_file($manifest)) {
            $assets = json_decode(file_get_contents($manifest), true);
            $checks['Aset pada manifest tersedia'] = is_array($assets) && isset($assets['resources/js/app.js'],$assets['resources/css/app.css']);
            foreach (is_array($assets) ? $assets : [] as $asset) {
                if (isset($asset['file']) && ! is_file(public_path('build/'.$asset['file']))) {
                    $checks['Aset pada manifest tersedia'] = false;
                }
            }
        }
        if ($production) {
            $url = (string) config('app.url');
            $host = parse_url($url, PHP_URL_HOST);
            $checks['APP_ENV production'] = app()->environment('production');
            $checks['APP_DEBUG nonaktif'] = config('app.debug') === false;
            $checks['APP_URL HTTPS publik'] = parse_url($url, PHP_URL_SCHEME) === 'https' && $host && ! in_array($host, ['localhost', '127.0.0.1', '::1'], true) && ! str_ends_with($host, '.invalid') && ! str_ends_with($host, '.test');
            $checks['Cookie session aman'] = config('session.secure') === true && config('session.http_only') === true && in_array(config('session.same_site'), ['lax', 'strict'], true);
            $checks['Session tersimpan di database'] = config('session.driver') === 'database';
            $checks['Email produksi dikonfigurasi'] = config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host')) && ! in_array(config('mail.mailers.smtp.host'), ['localhost', '127.0.0.1'], true) && filled(config('mail.from.address')) && ! str_ends_with((string) config('mail.from.address'), '.test');
            $checks['Database bukan database tes'] = ! str_ends_with((string) config('database.connections.mysql.database'), '_test');
            $checks['Vite development server nonaktif'] = ! is_file(public_path('hot'));
        }
        try {
            DB::connection()->getPdo();
            $checks['Koneksi database'] = true;
            $this->line('Target database: '.DB::connection()->getDatabaseName().' @ '.config('database.connections.mysql.host').':'.config('database.connections.mysql.port'));
            $checks['Tabel migration tersedia'] = Schema::hasTable('migrations');
            if ($checks['Tabel migration tersedia']) {
                $ran = DB::table('migrations')->pluck('migration')->all();
                $files = app('migrator')->getMigrationFiles(database_path('migrations'));
                $checks['Semua migration tercatat'] = count(array_diff(array_keys($files), $ran)) === 0;
            }
        } catch (Throwable) {
            $checks['Koneksi / skema database'] = false;
            $this->warn('Database belum dapat diperiksa. Periksa konfigurasi koneksi secara privat.');
        }
        $this->table(['Pemeriksaan', 'Hasil'], collect($checks)->map(fn (bool $ok, string $name): array => [$name, $ok ? 'OK' : 'BELUM'])->all());
        $this->line('Tidak ada migration atau perubahan data dijalankan. Periksa trigger audit dan backup melalui akses DBA sebelum rilis.');
        if (in_array(false, $checks, true)) {
            $this->warn('Kesiapan belum lengkap; perbaiki bagian BELUM sebelum deployment.');

            return self::FAILURE;
        }
        $this->info($production ? 'Konfigurasi lolos pemeriksaan awal. Verifikasi HTTPS, SMTP dan akses pengguna tetap diperlukan dari internet.' : 'Pemeriksaan lokal lulus; ini bukan bukti deployment internet.');

        return self::SUCCESS;
    }
}
