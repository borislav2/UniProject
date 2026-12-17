<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Outreach\SecurityScan;

/** Списък на бизнесите, чиито сайтове имат изтичащ SSL или липсващ SPF/DMARC: повод за обаждане. Само четене на публични данни. */
class OutreachSecurityController extends Controller
{
    private const BATCH = 10;

    public function index()
    {
        return view('admin.outreach.security', [
            'rows' => SecurityScan::rows(),
            'checked' => SecurityScan::checkedCount(),
            'pending' => SecurityScan::pending()->count(),
            'batch' => self::BATCH,
        ]);
    }

    public function scan(SecurityScan $scan)
    {
        $n = $scan->batch(self::BATCH);

        return redirect()->route('admin.outreach.security')->with('success', $n > 0 ? "Проверени сайтове: {$n}." : 'Няма сайтове за проверка.');
    }
}
