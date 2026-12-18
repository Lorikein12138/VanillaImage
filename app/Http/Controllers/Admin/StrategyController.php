<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StrategyKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StrategyRequest;
use App\Models\Strategy;
use App\Services\LocalMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class StrategyController extends Controller
{
    public function index(Request $request): View
    {
        $keywords = $request->query('keywords');
        $strategies = Strategy::query()->when($keywords, function (Builder $builder, $keywords) {
            $builder->where('name', 'like', "%{$keywords}%")->orWhere('intro', 'like', "%{$keywords}%");
        })->withCount('images')->withSum('images', 'size')->latest()->paginate();

        $strategies->appends(compact('keywords'));

        return view('admin.strategy.index', compact('strategies'));
    }

    public function add(): View
    {
        return view('admin.strategy.add');
    }

    public function edit(Request $request): View
    {
        /** @var Strategy $strategy */
        $strategy = Strategy::query()->findOrFail($request->route('id'));
        abort_unless(isset(Strategy::DRIVERS[$strategy->key]), 403, '此储存策略已停止支持');
        return view('admin.strategy.edit', compact('strategy'));
    }

    public function create(StrategyRequest $request): Response
    {
        $validated = $request->validated();
        try {
            DB::transaction(function () use ($validated) {
                Strategy::lockStorage();
                $this->save(new Strategy(), $validated);
            }, 3);
        } catch (InvalidArgumentException $e) {
            return $this->fail($e->getMessage());
        }
        return $this->success('创建成功');
    }

    public function update(StrategyRequest $request): Response
    {
        $validated = $request->validated();
        try {
            DB::transaction(function () use ($request, $validated) {
                Strategy::lockStorage();
                $strategy = Strategy::query()->findOrFail($request->route('id'));
                if (! isset(Strategy::DRIVERS[$strategy->key])) {
                    throw new InvalidArgumentException('此储存策略已停止支持');
                }
                $this->save($strategy, $validated);
            }, 3);
        } catch (InvalidArgumentException $e) {
            return $this->fail($e->getMessage());
        }
        return $this->success('保存成功');
    }

    public function delete(Request $request): Response
    {
        DB::transaction(function () use ($request) {
            Strategy::lockStorage();
            if ($strategy = Strategy::query()->find($request->route('id'))) {
                $strategy->images()->update(['strategy_id' => null]);
                $strategy->delete();
            }
        }, 3);
        return $this->success('删除成功');
    }

    private function save(Strategy $strategy, array $validated): void
    {
        $strategy->fill($validated);
        if (config('app.container') && $strategy->key === StrategyKey::Local) {
            LocalMedia::validateStrategy($strategy);
        }
        $strategy->save();
        $strategy->groups()->sync($validated['groups'] ?? []);
    }
}
