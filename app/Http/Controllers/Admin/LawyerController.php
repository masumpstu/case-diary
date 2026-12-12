<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\App\LawyerController as ChamberLawyers;
use App\Http\Controllers\Controller;
use App\Models\Lawyer;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;

class LawyerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $lawyers = Lawyer::whereNull('chamber_id')
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('bar_association', 'like', "%{$q}%")->orWhere('mobile', 'like', "%{$q}%")))
            ->orderBy('name')->paginate(40)->withQueryString();

        return view('admin.lawyers', compact('lawyers', 'q'));
    }

    public function store(Request $request)
    {
        Lawyer::create($request->validate(ChamberLawyers::rules()) + ['chamber_id' => null]);

        return back()->with('success', __('Lawyer added.'));
    }

    public function import(Request $request, SpreadsheetService $sheet)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        $count = ChamberLawyers::importRows($sheet->read($request->file('file')->getRealPath()), null);

        return back()->with('success', __(':count lawyers imported.', ['count' => num($count)]));
    }

    public function destroy(Lawyer $lawyer)
    {
        $lawyer->delete();

        return back()->with('success', __('Deleted.'));
    }
}
