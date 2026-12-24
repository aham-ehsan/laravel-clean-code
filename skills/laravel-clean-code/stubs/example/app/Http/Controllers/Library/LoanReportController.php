<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Concerns\ExportsCsv;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\LoanReportRequest;
use App\Models\Library\Loan;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoanReportController extends Controller
{
    use ExportsCsv;

    public function show(LoanReportRequest $request): View
    {
        $filters = $request->filters();
        $loans = Loan::report($filters)->get();

        return view('library.reports.loans', [
            'filters' => $filters,
            'loans'   => $loans,
            'summary' => $loans->summary(),
        ]);
    }

    public function export(LoanReportRequest $request): StreamedResponse
    {
        return $this->csv('loans', __('library.report.columns'), Loan::report($request->filters())->get()->exportRows());
    }
}
