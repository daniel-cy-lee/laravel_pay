<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Reports\MonthlyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** 下載月報表 PDF：GET /admin/reports/monthly?month=2026-12 */
    public function monthly(Request $request)
    {
        $month = $request->validate([
            'month' => 'nullable|date_format:Y-m',
        ])['month'] ?? now()->format('Y-m');

        $data = (new MonthlyReport($month))->data();

        return Pdf::loadView('admin.reports.monthly-pdf', $data)
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true) // 只嵌入用到的中文字，檔案從 2.5MB 降到數十 KB
            ->download("monthly-report-{$month}.pdf");
    }
}
