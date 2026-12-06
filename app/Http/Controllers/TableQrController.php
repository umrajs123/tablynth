<?php

namespace App\Http\Controllers;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class TableQrController extends Controller
{
    public function index(?int $id = null): View
    {
        $query = DB::table('dining_tables')->where('active', true)->orderBy('number');
        if ($id !== null) {
            $query->where('id', $id);
        }
        $tables = $query->get();
        abort_if($id !== null && $tables->isEmpty(), 404);
        $base = rtrim(config('app.guest_url'), '/');
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 4), new SvgImageBackEnd));
        $cards = $tables->map(function ($table) use ($base, $writer) {
            $url = $base.'/menu/'.rawurlencode($table->number);

            return ['number' => $table->number, 'url' => $url, 'svg' => $writer->writeString($url)];
        });
        $local = in_array(parse_url($base, PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true);

        return view('table-qr', ['cards' => $cards, 'local' => $local, 'base' => $base]);
    }
}
