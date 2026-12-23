<?php

namespace App\Console\Commands;

use App\Support\PhpSize;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

class CheckProductionReadiness extends Command
{
    /**
     * @var string
     */
    protected $signature = 'omniread:readiness';

    /**
     * @var string
     */
    protected $description = 'Verifica la configuración mínima para desplegar OmniRead Studio en producción.';

    /**
     * @var list<array{check: string, status: string, detail: string}>
     */
    private array $results = [];

    private int $failures = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $this->evaluate('APP_ENV', config('app.env') === 'production', 'production', 'Debe ser production (actual: '.config('app.env').').');
        $this->evaluate('APP_DEBUG', config('app.debug') === false, 'desactivado', 'Debe estar desactivado en producción.');
        $this->evaluate('APP_KEY', filled(config('app.key')), 'definida', 'Falta APP_KEY.');
        $this->evaluate(
            'APP_URL',
            str_starts_with((string) config('app.url'), 'https://'),
            'HTTPS',
            'Usa HTTPS en producción (actual: '.config('app.url').').',
            warningOnly: true,
        );
        $this->evaluate(
            'APP_NAME',
            config('app.name') !== 'Laravel',
            'personalizado',
            'APP_NAME sigue siendo "Laravel".',
            warningOnly: true,
        );
        $this->evaluate(
            'APP_LOCALE',
            config('app.locale') === 'es',
            'es',
            'APP_LOCALE no es "es" (actual: '.config('app.locale').').',
            warningOnly: true,
        );

        $mailer = (string) config('mail.default');
        $this->evaluate(
            'MAIL_MAILER',
            ! in_array($mailer, ['log', 'array'], true),
            'configurado',
            'MAIL_MAILER es "'.$mailer.'"; configura un transporte real (smtp, ses, postmark, resend).',
        );

        $fromAddress = (string) config('mail.from.address');
        $this->evaluate(
            'MAIL_FROM_ADDRESS',
            ! in_array($fromAddress, ['', 'hello@example.com'], true),
            $fromAddress,
            'MAIL_FROM_ADDRESS sigue siendo el valor de ejemplo.',
        );

        $scanner = (string) config('malware.scanner');
        $this->evaluate(
            'MALWARE_SCANNER',
            $scanner === 'clamav',
            'clamav',
            'MALWARE_SCANNER no es "clamav" (actual: '.$scanner.').',
        );

        if ($scanner === 'clamav') {
            $this->checkClamAv((string) config('malware.clamav.binary'));
        }

        $uploadLimit = PhpSize::toBytes((string) ini_get('upload_max_filesize'));
        $this->evaluate(
            'upload_max_filesize',
            $uploadLimit >= 250 * 1024 * 1024,
            '>= 250M',
            'Es '.ini_get('upload_max_filesize').'; se requieren >= 250M.',
        );

        $postLimit = PhpSize::toBytes((string) ini_get('post_max_size'));
        $this->evaluate(
            'post_max_size',
            $postLimit >= 256 * 1024 * 1024,
            '>= 256M',
            'Es '.ini_get('post_max_size').'; se requieren >= 256M.',
        );

        $memoryLimit = PhpSize::toBytes((string) ini_get('memory_limit'));
        $this->evaluate(
            'memory_limit',
            $memoryLimit === -1 || $memoryLimit >= 256 * 1024 * 1024,
            '>= 256M o -1',
            'Es '.ini_get('memory_limit').'; se recomiendan >= 256M.',
        );

        $maxExecutionTime = (int) ini_get('max_execution_time');
        $this->evaluate(
            'max_execution_time',
            $maxExecutionTime === 0 || $maxExecutionTime >= 300,
            '0 o >= 300',
            'Es '.$maxExecutionTime.'; se recomiendan 0 (sin límite) o >= 300.',
        );

        $privatePath = storage_path('app/private');
        $this->evaluate(
            'storage/app/private',
            is_dir($privatePath) && is_writable($privatePath),
            'escribible',
            'No existe o no es escribible.',
        );

        $this->evaluate(
            'Vite manifest',
            file_exists(public_path('build/manifest.json')),
            'presente',
            'Ejecuta "npm run build" antes de desplegar.',
        );

        try {
            DB::connection()->getPdo();
            $this->record('Base de datos', 'OK', 'Conexión correcta.');
        } catch (Throwable $exception) {
            $this->record('Base de datos', 'FAIL', 'Sin conexión: '.$exception->getMessage());
        }

        $this->newLine();
        $this->table(['Check', 'Estado', 'Detalle'], $this->results);
        $this->newLine();
        $this->line("Fallos: {$this->failures}. Advertencias: {$this->warnings}.");

        return $this->failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function checkClamAv(string $binary): void
    {
        $process = new Process([$binary, '--version']);
        $process->setTimeout(5);

        try {
            $process->run();
        } catch (Throwable $exception) {
            $this->record('ClamAV', 'FAIL', 'No se pudo ejecutar '.$binary.': '.$exception->getMessage());

            return;
        }

        $this->evaluate(
            'ClamAV',
            $process->isSuccessful(),
            trim($process->getOutput()) ?: 'disponible',
            'No se pudo ejecutar "'.$binary.' --version".',
        );
    }

    private function evaluate(
        string $check,
        bool $condition,
        string $ok,
        string $fail,
        bool $warningOnly = false,
    ): void {
        if ($condition) {
            $this->record($check, 'OK', $ok);

            return;
        }

        $this->record($check, $warningOnly ? 'WARN' : 'FAIL', $fail);
    }

    private function record(string $check, string $status, string $detail): void
    {
        $this->results[] = [
            'check' => $check,
            'status' => $status,
            'detail' => $detail,
        ];

        if ($status === 'FAIL') {
            $this->failures++;
        }

        if ($status === 'WARN') {
            $this->warnings++;
        }
    }
}
