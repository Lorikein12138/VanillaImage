<?php

namespace Tests\Feature;

use App\Enums\StrategyKey;
use App\Models\Group;
use App\Models\Image;
use App\Models\Strategy;
use App\Models\User;
use App\Services\Storage\FilesystemFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use League\Flysystem\FilesystemException;
use Tests\TestCase;

class RetiredStrategyTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_strategy_cannot_be_selected_or_edited_but_its_image_links_survive(): void
    {
        $admin = User::factory()->create();
        $admin->is_adminer = true;
        $admin->save();
        $this->actingAs($admin);
        View::composer('*', function ($view) {
            $view->with('_is_notice', false);
            $view->with('_group', auth()->user()?->group ?? Group::query()->where('is_guest', true)->first());
        });

        $legacy = Strategy::query()->create([
            'key' => 5,
            'name' => 'Legacy storage',
            'configs' => ['url' => 'https://legacy.example.test', 'queries' => '?v=1'],
        ]);
        $admin->group->strategies()->attach($legacy);
        $this->assertFalse($admin->group->strategies()->whereKey($legacy->id)->exists());
        $this->assertSame([1, 2, 3, 4, 6, 7, 8, 9, 10], array_keys(Strategy::DRIVERS));

        $image = new Image(['path' => 'old', 'name' => 'example.png']);
        $image->setRelation('strategy', $legacy->fresh());
        $image->setRelation('group', null);
        $this->assertSame('https://legacy.example.test/old/example.png?v=1', $image->url);

        $this->get(route('admin.strategies'))->assertOk()->assertSee('Legacy storage')->assertSee('已停止支持');
        $this->get(route('admin.strategy.edit', $legacy->id))->assertForbidden();
        $this->putJson(route('settings.strategy.set'), ['id' => $legacy->id])
            ->assertOk()->assertJsonPath('status', false);
        $settings = [
            'name' => 'Admin',
            'configs' => [
                'default_album' => 0,
                'default_strategy' => $legacy->id,
                'default_permission' => 0,
                'pasted_action' => 1,
            ],
        ];
        $this->putJson(route('settings.update'), $settings)
            ->assertOk()->assertJsonPath('status', false);
        foreach ([0, $admin->group->strategies()->firstOrFail()->id] as $supportedId) {
            $settings['configs']['default_strategy'] = $supportedId;
            $this->putJson(route('settings.update'), $settings)
                ->assertOk()->assertJsonPath('status', true);
        }

        $payload = [
            'name' => 'Replacement',
            'key' => StrategyKey::Uss,
            'configs' => [
                'url' => 'https://replacement.example.test',
                'service' => 'service',
                'operator' => 'operator',
                'password' => 'password',
            ],
        ];
        $this->putJson(route('admin.strategy.update', $legacy->id), $payload)
            ->assertOk()->assertJsonPath('status', false);

        foreach ([5, 99] as $unsupportedKey) {
            $payload['key'] = $unsupportedKey;
            $this->postJson(route('admin.strategy.create'), $payload)
                ->assertOk()->assertJsonPath('status', false);
        }
        $this->assertSame(5, $legacy->fresh()->key);
        $this->assertSame('https://legacy.example.test', $legacy->fresh()->configs->get('url'));
        $this->assertDatabaseCount('strategies', 2);

        $this->expectException(FilesystemException::class);
        app(FilesystemFactory::class)->forStrategy($legacy);
    }
}
