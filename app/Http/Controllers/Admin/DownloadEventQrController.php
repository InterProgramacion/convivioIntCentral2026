<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Photos\Support\EventQrCode;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class DownloadEventQrController extends Controller
{
    public function __invoke(EventQrCode $qr): Response
    {
        $name = Str::slug((string) config('convivio.event_name')).'-qr.svg';

        return response($qr->svg(1200), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }
}
