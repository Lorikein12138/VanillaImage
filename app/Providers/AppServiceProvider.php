<?php

namespace App\Providers;

use App\Enums\ConfigKey;
use App\Models\Group;
use App\Utils;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // 如果已经安装程序，初始化一些配置
        if (file_exists(base_path('installed.lock'))) {
            try {
                $configs = Utils::config();
            } catch (QueryException) {
                // Keep installation diagnostics and crawl endpoints available during a database outage.
                return;
            }
            // 覆盖默认配置
            Config::set('app.name', $configs->get(ConfigKey::AppName, config('app.name')));
            $mail = array_replace_recursive(config('mail'), $configs->get(ConfigKey::Mail, collect())->toArray());
            $smtp = $mail['mailers']['smtp'];
            if (! empty($smtp['encryption'])) {
                $smtp['scheme'] = $smtp['encryption'] === 'ssl' ? 'smtps' : 'smtp';
                if ($smtp['encryption'] === 'tls') {
                    $smtp['require_tls'] = true;
                }
            }
            $mail['mailers']['smtp'] = $smtp;
            Config::set('mail', $mail);

            View::composer([
                'welcome', 'layouts.header', 'layouts.strategies', 'components.upload', 'common.notice', 'layouts.notice',
            ], function (\Illuminate\View\View $view) {
                $group = Group::forUser(Auth::user());
                $view->with([
                    '_group' => $group,
                    '_is_notice' => strip_tags(Utils::config(ConfigKey::SiteNotice)),
                ]);
            });
        }
    }
}
