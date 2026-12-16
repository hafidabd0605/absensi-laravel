<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use Tests\TestCase;

class ArsitekturTest extends TestCase
{
    public function test_route_langsung_menuju_fungsi_controller(): void
    {
        $rute = Route::getRoutes();
        $this->assertSame('App\Http\Controllers\ImportController@importSiswa', $rute->match(Request::create('/admin/siswa/import', 'POST'))->getActionName());
        $this->assertSame('App\Http\Controllers\ImportController@importGuru', $rute->match(Request::create('/admin/guru/import', 'POST'))->getActionName());
        $this->assertSame('App\Http\Controllers\LaporanController@tampilkanLaporan', $rute->match(Request::create('/laporan', 'GET'))->getActionName());
        foreach ($rute as $route) {
            if ($route->uri() === 'up' || str_starts_with($route->uri(), 'storage')) {
                continue;
            }
            $this->assertNotSame('Closure', $route->getActionName());
            $this->assertStringNotContainsString('{resource}', $route->uri());
            $this->assertStringNotContainsString('{type}', $route->uri());
        }
    }

    public function test_pemisahan_controller_service_dan_model(): void
    {
        $parser = (new ParserFactory)->createForNewestSupportedVersion();
        $finder = new NodeFinder;
        foreach (glob(app_path('Http/Controllers/*.php')) as $file) {
            $nodes = $parser->parse(file_get_contents($file));
            foreach ($finder->findInstanceOf($nodes, Node\Expr\StaticCall::class) as $call) {
                if ($call->class instanceof Node\Name) {
                    $this->assertNotContains($call->class->toString(), ['DB', 'Storage', 'Hash', 'Pengguna'], basename($file).' tidak boleh mengerjakan query atau penyimpanan.');
                }
            }
        }
        foreach (glob(app_path('Services/*.php')) as $file) {
            $nodes = $parser->parse(file_get_contents($file));
            foreach ($finder->findInstanceOf($nodes, Node\Expr\FuncCall::class) as $call) {
                if ($call->name instanceof Node\Name) {
                    $this->assertNotContains($call->name->toString(), ['view', 'response', 'redirect', 'back'], basename($file).' tidak boleh mengembalikan respons HTTP.');
                }
            }
        }
        $model = new \ReflectionClass(Pengguna::class);
        $methods = array_filter($model->getMethods(\ReflectionMethod::IS_PUBLIC), fn ($m) => $m->getDeclaringClass()->getName() === $model->getName() && in_array($m->name, ['allowed', 'isSchoolAdmin']));
        $this->assertCount(0, $methods);
    }
}
