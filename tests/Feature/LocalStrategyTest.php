<?php

namespace Tests\Feature;

use App\Enums\StrategyKey;
use App\Models\Strategy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalStrategyTest extends TestCase
{
    use RefreshDatabase;

    public function test_writes_check_the_existing_hostname_and_normalized_prefix(): void
    {
        config(['app.container' => true, 'filesystems.disks.uploads.root' => sys_get_temp_dir()]);
        $original = Strategy::query()->firstOrFail();
        $original->configs = ['root' => null, 'url' => 'http://example.test/i'];
        $original->save();

        $admin = User::factory()->create();
        $admin->is_adminer = true;
        $admin->save();
        $this->actingAs($admin);

        foreach (['https://EXAMPLE.TEST:443/i/', 'http://example.test/%69/nested', 'http://example.test/thumbnails/legacy'] as $url) {
            $this->postJson(route('admin.strategy.create'), $this->payload($url))
                ->assertOk()->assertJsonPath('status', false);
        }
        $this->postJson(route('admin.strategy.create'), $this->payload('http://example.test/i-other'))
            ->assertOk()->assertJsonPath('status', true);
        $other = Strategy::query()->where('id', '<>', $original->id)->firstOrFail();
        $this->putJson(route('admin.strategy.update', $other->id), $this->payload('http://example.test/i/nested'))
            ->assertOk()->assertJsonPath('status', false);
        $this->assertSame('http://example.test/i-other', $other->fresh()->configs->get('url'));
        $this->assertSame('http://example.test/i', $original->fresh()->configs->get('url'));
        $this->assertDatabaseCount('strategies', 2);
    }

    private function payload(string $url): array
    {
        return ['key' => StrategyKey::Local, 'name' => 'Synthetic strategy', 'configs' => ['url' => $url]];
    }
}
