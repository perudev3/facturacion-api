<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Instalador: pide la conexión y el nombre de la base de datos, la crea si no
 * existe, guarda los datos en .env, migra las tablas y deja la empresa demo lista.
 *
 * Interactivo:      php artisan sunat:install
 * Sin preguntas:    php artisan sunat:install --db=mi_facturacion --user=root --password=secret
 */
class InstallCommand extends Command
{
    protected $signature = 'sunat:install
        {--connection= : mysql, mariadb, pgsql o sqlite}
        {--host= : Servidor de base de datos}
        {--port= : Puerto}
        {--db= : Nombre de la base de datos a crear/usar}
        {--user= : Usuario de la base de datos}
        {--password= : Contraseña de la base de datos}
        {--fresh : Borra todas las tablas antes de migrar}
        {--no-seed : No crear usuario ni empresa demo}
        {--no-demo-cert : No generar el certificado de prueba}';

    protected $description = 'Configura la base de datos (nombre incluido), migra las tablas y deja la API lista para usar';

    public function handle(): int
    {
        $this->ensureEnvFile();

        $interactive = $this->input->isInteractive() && ! $this->option('db');

        $connection = $this->option('connection') ?: ($interactive
            ? select('Motor de base de datos', ['mysql' => 'MySQL', 'mariadb' => 'MariaDB', 'pgsql' => 'PostgreSQL', 'sqlite' => 'SQLite (archivo local)'], env('DB_CONNECTION', 'mysql'))
            : env('DB_CONNECTION', 'mysql'));

        $database = $this->option('db') ?: ($interactive
            ? text('Nombre de la base de datos', default: env('DB_DATABASE', 'facturacion_api'), required: true,
                validate: fn (string $v) => $this->validName($v) ? null : 'Usa solo letras, números y guion bajo (máx. 64).')
            : env('DB_DATABASE', 'facturacion_api'));

        if (! $this->validName($database)) {
            $this->error("Nombre de base de datos inválido: {$database}. Usa solo letras, números y guion bajo.");

            return self::FAILURE;
        }

        $config = ['DB_CONNECTION' => $connection, 'DB_DATABASE' => $database];

        if ($connection !== 'sqlite') {
            $defaultPort = $connection === 'pgsql' ? '5432' : '3306';
            $defaultUser = $connection === 'pgsql' ? 'postgres' : 'root';

            $config['DB_HOST'] = $this->option('host') ?: ($interactive ? text('Servidor', default: env('DB_HOST', '127.0.0.1')) : env('DB_HOST', '127.0.0.1'));
            $config['DB_PORT'] = $this->option('port') ?: ($interactive ? text('Puerto', default: (string) env('DB_PORT', $defaultPort)) : (string) env('DB_PORT', $defaultPort));
            $config['DB_USERNAME'] = $this->option('user') ?: ($interactive ? text('Usuario', default: env('DB_USERNAME', $defaultUser)) : env('DB_USERNAME', $defaultUser));
            $config['DB_PASSWORD'] = $this->option('password') ?? ($interactive ? password('Contraseña (vacía si no tiene)') : (string) env('DB_PASSWORD', ''));
        }

        // 1) Crear la base de datos si no existe
        try {
            $this->createDatabase($connection, $config);
        } catch (Throwable $e) {
            $this->error('No se pudo conectar o crear la base de datos: '.$e->getMessage());
            $this->line('Revisa que el servidor esté encendido y que el usuario tenga permiso CREATE.');

            return self::FAILURE;
        }

        // 2) Guardar en .env y aplicar la configuración en este mismo proceso
        foreach ($config as $key => $value) {
            $this->setEnv($key, (string) $value);
        }
        $this->applyRuntimeConfig($connection, $config);
        $this->info("✔ Base de datos '{$database}' lista y guardada en .env");

        // 3) APP_KEY (necesaria para cifrar certificados y claves SOL)
        if (empty(config('app.key'))) {
            $this->call('key:generate', ['--force' => true]);
        }

        // 4) Migraciones
        if ($this->option('fresh') && ($interactive ? confirm("Se borrarán TODAS las tablas de '{$database}'. ¿Continuar?", false) : true)) {
            $this->call('migrate:fresh', ['--force' => true]);
        } else {
            $this->call('migrate', ['--force' => true]);
        }

        // 5) Datos demo y certificado de prueba (entorno beta de SUNAT)
        if (! $this->option('no-seed')) {
            $this->call('db:seed', ['--force' => true]);

            if (! $this->option('no-demo-cert')) {
                $this->call('sunat:demo-certificate');
            }
        }

        $this->newLine();
        $this->info('Instalación completa. Inicia el servidor con: php artisan serve');

        return self::SUCCESS;
    }

    private function validName(string $name): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_]{1,64}$/', $name);
    }

    private function createDatabase(string $connection, array $c): void
    {
        if ($connection === 'sqlite') {
            $path = database_path($c['DB_DATABASE'].'.sqlite');
            if (! file_exists($path)) {
                touch($path);
            }
            $this->line("Archivo SQLite: {$path}");

            return;
        }

        $name = $c['DB_DATABASE'];

        if ($connection === 'pgsql') {
            $pdo = new PDO("pgsql:host={$c['DB_HOST']};port={$c['DB_PORT']};dbname=postgres", $c['DB_USERNAME'], $c['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $exists = $pdo->prepare('SELECT 1 FROM pg_database WHERE datname = ?');
            $exists->execute([$name]);
            if (! $exists->fetchColumn()) {
                $pdo->exec("CREATE DATABASE \"{$name}\" ENCODING 'UTF8'");
                $this->line("Base de datos '{$name}' creada.");
            } else {
                $this->line("Base de datos '{$name}' ya existía; se usará tal cual.");
            }

            return;
        }

        // mysql / mariadb
        $pdo = new PDO("mysql:host={$c['DB_HOST']};port={$c['DB_PORT']}", $c['DB_USERNAME'], $c['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $existed = (bool) $pdo->query("SHOW DATABASES LIKE ".$pdo->quote($name))->fetchColumn();
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->line($existed ? "Base de datos '{$name}' ya existía; se usará tal cual." : "Base de datos '{$name}' creada.");
    }

    private function applyRuntimeConfig(string $connection, array $c): void
    {
        $base = "database.connections.{$connection}";

        config(['database.default' => $connection]);

        if ($connection === 'sqlite') {
            config(["{$base}.database" => database_path($c['DB_DATABASE'].'.sqlite')]);
        } else {
            config([
                "{$base}.host" => $c['DB_HOST'],
                "{$base}.port" => $c['DB_PORT'],
                "{$base}.database" => $c['DB_DATABASE'],
                "{$base}.username" => $c['DB_USERNAME'],
                "{$base}.password" => $c['DB_PASSWORD'],
            ]);
        }

        DB::purge($connection);
        DB::setDefaultConnection($connection);
    }

    private function ensureEnvFile(): void
    {
        $env = base_path('.env');

        if (! file_exists($env)) {
            copy(base_path('.env.example'), $env);
            $this->line('Archivo .env creado a partir de .env.example');
        }
    }

    /** Reemplaza (o agrega) una variable en .env, citando el valor si hace falta. */
    private function setEnv(string $key, string $value): void
    {
        $path = base_path('.env');
        $content = file_get_contents($path);

        if ($value !== '' && preg_match('/[\s#"\'$\\\\=]/', $value)) {
            $value = '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
        }

        $line = "{$key}={$value}";
        $pattern = '/^#?\s*'.preg_quote($key, '/').'=.*$/m';

        $content = preg_match($pattern, $content)
            ? preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $content, 1)
            : rtrim($content).PHP_EOL.$line.PHP_EOL;

        file_put_contents($path, $content);
    }
}
