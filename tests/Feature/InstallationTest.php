<?php

namespace Tests\Feature;

use App\Services\Installation\DatabaseInstaller;
use App\Services\Installation\EnvironmentWriter;
use App\Services\Installation\PendingInstallation;
use Dotenv\Dotenv;
use Illuminate\Foundation\Testing\TestCase;
use RuntimeException;
use Tests\CreatesApplication;

final class InstallationTest extends TestCase
{
    use CreatesApplication;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/installation-'.bin2hex(random_bytes(12));
        mkdir($this->directory, 0700);
        file_put_contents($this->directory.'/.env', "APP_KEY=keep\nDB_PASSWORD=old\n");
    }

    protected function tearDown(): void
    {
        foreach (['.env', 'installed.lock', '.setup-*'] as $pattern) {
            foreach (glob($this->directory.'/'.$pattern) as $file) {
                unlink($file);
            }
        }
        rmdir($this->directory);
        parent::tearDown();
    }

    public function test_mysql_defaults_and_invalid_port(): void
    {
        config(['database.connections.mysql.url' => null, 'database.connections.mysql.unix_socket' => '']);
        $installer = new DatabaseInstaller();
        $options = ['connection' => 'mysql', 'host' => 'localhost', 'database' => 'db', 'username' => 'user'];
        $this->assertSame('3306', $installer->validatedOptions($options)['port']);

        $this->expectException(RuntimeException::class);
        $installer->validatedOptions($options + ['port' => 65536]);
    }

    public function test_environment_preserves_key_and_literal_password(): void
    {
        $writer = new EnvironmentWriter();
        $original = getenv('DB_PASSWORD');
        putenv('DB_PASSWORD');
        try {
            foreach (['null' => '"null"', 'a$# b' => 'a$# b'] as $input => $expected) {
                $content = $writer->render($this->directory.'/.env', ['password' => $input]);
                $this->assertSame(['APP_KEY' => 'keep', 'DB_PASSWORD' => $expected], Dotenv::parse($content));
            }
        } finally {
            putenv($original === false ? 'DB_PASSWORD' : 'DB_PASSWORD='.$original);
        }
    }

    public function test_discard_before_database_completion_preserves_original_files(): void
    {
        $pending = PendingInstallation::prepare($this->directory, 'APP_KEY=new');
        $pending->discard();
        $this->assertSame("APP_KEY=keep\nDB_PASSWORD=old\n", file_get_contents($this->directory.'/.env'));
        $this->assertFileDoesNotExist($this->directory.'/installed.lock');
        $this->assertSame([], glob($this->directory.'/.setup-*'));
    }

    public function test_publish_installs_both_files(): void
    {
        PendingInstallation::prepare($this->directory, 'APP_KEY=new')->publish();
        $this->assertSame('APP_KEY=new', file_get_contents($this->directory.'/.env'));
        $this->assertFileExists($this->directory.'/installed.lock');
        $this->assertSame([], glob($this->directory.'/.setup-*'));
    }

    public function test_conflicting_marker_preserves_recovery_file_after_database_completion(): void
    {
        $pending = PendingInstallation::prepare($this->directory, 'APP_KEY=new');
        file_put_contents($this->directory.'/installed.lock', 'existing');
        try {
            $pending->publish();
            $this->fail('Expected a marker conflict');
        } catch (RuntimeException) {
            $this->assertSame('existing', file_get_contents($this->directory.'/installed.lock'));
            $this->assertCount(1, glob($this->directory.'/.setup-lock-*'));
        }
    }
}
