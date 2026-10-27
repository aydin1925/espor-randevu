<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Veritabanini dokup sikistirarak saklar.
 *
 * Neden mysqldump degil: Hostinger gibi paylasimli sunucularda cogu zaman
 * kabuk erisimi ve mysqldump yok. PHP ile dokmek daha yavastir ama HER
 * YERDE calisir. Bizim veri boyutumuzda (yillik birkac on bin satir) fark
 * edilmez.
 *
 * Yedek dosyasi KISISEL VERI icerir: ogrenci adlari, telefonlar, randevu
 * gecmisi. Bu yuzden web'e acik olmayan bir diske yazilir. Hedef disk
 * ayardan okunur; Google Drive ya da S3'e gecmek tek satirlik degisiklik.
 */
class DatabaseBackup
{
    private const CHUNK = 500;

    public function run(): string
    {
        $driver = DB::connection()->getDriverName();
        $satirlar = ['-- '.config('app.name').' yedegi · '.now()->toDateTimeString()];

        foreach ($this->tables() as $table) {
            $satirlar[] = '';
            $satirlar[] = '-- Tablo: '.$table;
            $satirlar[] = $this->schemaFor($table, $driver);

            foreach ($this->rows($table) as $insert) {
                $satirlar[] = $insert;
            }
        }

        $icerik = implode("\n", $satirlar)."\n";

        $dosya = $this->fileName();

        Storage::disk($this->disk())->put($dosya, gzencode($icerik, 9));

        $this->prune();

        return $dosya;
    }

    /** @return array<int, string> */
    public function listBackups(): array
    {
        $dosyalar = Storage::disk($this->disk())->files($this->directory());

        rsort($dosyalar);

        return $dosyalar;
    }

    /**
     * Eski yedekleri siler.
     *
     * Rotasyon olmazsa disk yillar icinde dolar ve yedekleme SESSIZCE
     * durur - yani en cok ihtiyac duyulan anda yedek olmaz.
     */
    public function prune(): int
    {
        $tutulacak = max(1, (int) config('espor.backup.keep', 14));
        $dosyalar = $this->listBackups();

        $silinecek = array_slice($dosyalar, $tutulacak);

        foreach ($silinecek as $dosya) {
            Storage::disk($this->disk())->delete($dosya);
        }

        return count($silinecek);
    }

    public function disk(): string
    {
        return (string) config('espor.backup.disk', 'local');
    }

    private function directory(): string
    {
        return 'backups';
    }

    private function fileName(): string
    {
        return $this->directory().'/yedek-'.now()->format('Y-m-d_His').'.sql.gz';
    }

    /**
     * Yedeklenecek tablolar.
     *
     * DIKKAT: Schema::getTables() MySQL'de sunucudaki BUTUN veritabanlarinin
     * tablolarini dondurur. Filtrelenmezse yedek, ayni sunucudaki diger
     * projelerin verisini de icine alir - hem cok buyur hem de projeler
     * arasi veri karismasi olur. Kendi veritabanimizla sinirliyoruz.
     *
     * @return array<int, string>
     */
    public function tables(): array
    {
        $current = DB::connection()->getDatabaseName();
        $driver = DB::connection()->getDriverName();

        $tables = [];

        foreach (Schema::getTables() as $table) {
            $schema = $table['schema'] ?? null;

            // sqlite'ta sema adi 'main', veritabani adi dosya yolu olur;
            // orada filtrelemeye gerek yok, zaten tek veritabani var.
            if ($driver !== 'sqlite' && $schema !== null && $schema !== $current) {
                continue;
            }

            $tables[] = $table['name'];
        }

        sort($tables);

        // Oturum ve kuyruk tablolari gecici veridir, yedeklenmesi anlamsiz
        return array_values(array_diff($tables, ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches']));
    }

    private function schemaFor(string $table, string $driver): string
    {
        if ($driver === 'sqlite') {
            $row = DB::selectOne(
                "select sql from sqlite_master where type = 'table' and name = ?",
                [$table],
            );

            return $row ? $row->sql.';' : '';
        }

        $row = DB::selectOne('SHOW CREATE TABLE `'.$table.'`');

        return $row ? ((array) $row)['Create Table'].';' : '';
    }

    /** @return iterable<string> */
    private function rows(string $table): iterable
    {
        $toplam = DB::table($table)->count();

        if ($toplam === 0) {
            return;
        }

        foreach (DB::table($table)->orderBy((string) $this->keyColumn($table))->lazy(self::CHUNK) as $row) {
            $degerler = array_map(
                fn ($value): string => $this->quote($value),
                (array) $row,
            );

            yield 'INSERT INTO `'.$table.'` VALUES ('.implode(', ', $degerler).');';
        }
    }

    private function keyColumn(string $table): string
    {
        $columns = Schema::getColumnListing($table);

        return in_array('id', $columns, true) ? 'id' : ($columns[0] ?? 'id');
    }

    private function quote(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return "'".str_replace(["\\", "'", "\n", "\r"], ["\\\\", "''", '\n', '\r'], (string) $value)."'";
    }
}
