<?php

namespace Doppar\Flarion\Tests\Support;

use PDO;
use Phaseolies\Auth\ActorManager;
use Phaseolies\Config\Config;
use Phaseolies\Database\Database;
use Phaseolies\DI\Container;
use Phaseolies\Session\Stores\ArrayStore;
use Phaseolies\Support\Session;
use Phaseolies\Support\StringService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;

    protected Session $session;

    protected function setUp(): void
    {
        parent::setUp();

        if (!class_exists('App\Models\User')) {
            class_alias(User::class, 'App\Models\User');
        }

        $container = new MockContainer();
        Container::setInstance($container);
        $container->singleton('str', StringService::class);
        $container->instance('session', $this->session = new Session(new ArrayStore(), ['lottery' => [0, 100]]));
        $container->singleton('auth', ActorManager::class);

        Config::set('database.default', 'default');
        Config::set('app.key', 'base64:7n/+NIB4i3LQ6+ZbrclxuwyEqG5Uprufs90NJGL2pls=');
        Config::set('flarion.expiration', null);
        Config::set('flarion.token_prefix', '');
        Config::set('flarion.default', 'api');
        Config::set('flarion.token_sources', null);
        Config::set('flarion.token_sources', ['header']);
        Config::set('flarion.session_actors', null);
        Config::set('flarion.session_actors', ['web']);
        Config::set('auth.default', 'web');
        Config::set('auth.actors', [
            'web' => ['model' => User::class, 'session_key' => 'user'],
            'admin' => ['model' => Admin::class, 'session_key' => 'admin'],
        ]);
        Config::set('flarion.actors', null);
        Config::set('flarion.actors', [
            'api' => ['model' => User::class],
            'admin' => ['model' => Admin::class],
        ]);

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            created_at TEXT,
            updated_at TEXT
        )');

        $this->pdo->exec('CREATE TABLE admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            created_at TEXT,
            updated_at TEXT
        )');

        $this->pdo->exec('CREATE TABLE personal_access_token (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor TEXT NOT NULL,
            tokenable_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            abilities TEXT,
            lookup_hash TEXT,
            last_used_at TEXT,
            expires_at TEXT,
            created_at TEXT,
            updated_at TEXT
        )');

        $databaseReflection = new ReflectionClass(Database::class);
        $databaseReflection->getProperty('connections')->setValue(null, ['default' => $this->pdo]);
        $databaseReflection->getProperty('transactions')->setValue(null, []);
    }

    protected function tearDown(): void
    {
        $databaseReflection = new ReflectionClass(Database::class);
        $databaseReflection->getProperty('connections')->setValue(null, []);
        $databaseReflection->getProperty('transactions')->setValue(null, []);

        Container::forgetInstance();

        parent::tearDown();
    }

    protected function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ], $attributes));
    }

    protected function createAdmin(array $attributes = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
        ], $attributes));
    }
}
