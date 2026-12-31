<?php

namespace Bale\Kominfo;

use Bale\Kominfo\Commands\InstallCommand;
use Bale\Kominfo\Commands\KabariPetugasCommand;
use Bale\Kominfo\Commands\KirimPengingatCommand;
use Bale\Kominfo\Commands\PublishMigrationCommand;
use Bale\Kominfo\Commands\SinkronLiburCommand;
use Bale\Kominfo\Commands\SusunApelCommand;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Component as LivewireComponent;
use Livewire\Livewire;
use Symfony\Component\Finder\Finder;

class KominfoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/kominfo.php', 'kominfo');

        $this->commands([
            InstallCommand::class,
            KabariPetugasCommand::class,
            KirimPengingatCommand::class,
            PublishMigrationCommand::class,
            SinkronLiburCommand::class,
            SusunApelCommand::class,
        ]);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'kominfo');

        $this->app->booted(function (): void {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        });

        $this->registerLivewireComponents();

        if ($this->app->runningInConsole()) {
            Schedule::command('kominfo:kirim-pengingat')->everyMinute()->weekdays()->withoutOverlapping(5);
            Schedule::command('kominfo:kabari-petugas')->everyFiveMinutes()->days([0, 4])->withoutOverlapping(5);
            Schedule::command('kominfo:sinkron-libur')->dailyAt('02:10');
            Schedule::command('kominfo:susun-apel')->dailyAt('02:20');
        }
    }

    protected function registerLivewireComponents(): void
    {
        $finder = (new Finder)->files()->in(__DIR__.'/Livewire')->name('*.php');

        foreach ($finder as $file) {
            $path = Str::beforeLast(str_replace('/', '\\', $file->getRelativePathname()), '.php');
            $class = 'Bale\\Kominfo\\Livewire\\'.$path;

            if (is_subclass_of($class, LivewireComponent::class)) {
                $alias = implode('.', array_map(Str::kebab(...), explode('\\', $path)));
                Livewire::component('kominfo.'.$alias, $class);
            }
        }
    }
}
