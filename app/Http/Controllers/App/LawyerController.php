<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Lawyer;
use App\Services\SpreadsheetService;
use App\Support\Bangla;
use App\Support\Tenant;
use Illuminate\Http\Request;

class LawyerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $lawyers = Lawyer::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")
                ->orWhere('bar_association', 'like', "%{$q}%")
                ->orWhere('mobile', 'like', '%'.Bangla::toEn($q).'%')
                ->orWhere('practice_court', 'like', "%{$q}%")))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('app.lawyers', compact('lawyers', 'q'));
    }

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'bar_association' => ['nullable', 'string', 'max:150'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'enrollment_no' => ['nullable', 'string', 'max:60'],
            'practice_court' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function store(Request $request)
    {
        Lawyer::create($request->validate(self::rules()) + ['chamber_id' => Tenant::id()]);

        return back()->with('success', __('Lawyer added.'));
    }

    public function update(Request $request, Lawyer $lawyer)
    {
        abort_unless($lawyer->chamber_id === Tenant::id(), 403);
        $lawyer->update($request->validate(self::rules()));

        return back()->with('success', __('Saved.'));
    }

    public function destroy(Lawyer $lawyer)
    {
        abort_unless($lawyer->chamber_id === Tenant::id(), 403);
        $lawyer->delete();

        return back()->with('success', __('Deleted.'));
    }

    public function import(Request $request, SpreadsheetService $sheet)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:5120']]);
        $count = static::importRows($sheet->read($request->file('file')->getRealPath()), Tenant::id());

        return back()->with('success', __(':count lawyers imported.', ['count' => num($count)]));
    }

    public static function importRows(array $rows, ?int $chamberId): int
    {
        $count = 0;
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? $row['নাম'] ?? ''));
            if ($name === '') {
                continue;
            }
            Lawyer::create([
                'chamber_id' => $chamberId,
                'name' => mb_substr($name, 0, 150),
                'bar_association' => $row['bar_association'] ?? $row['bar'] ?? null,
                'mobile' => isset($row['mobile']) ? (string) $row['mobile'] : null,
                'email' => $row['email'] ?? null,
                'enrollment_no' => isset($row['enrollment_no']) ? (string) $row['enrollment_no'] : null,
                'practice_court' => $row['practice_court'] ?? $row['court'] ?? null,
                'address' => $row['address'] ?? null,
            ]);
            $count++;
        }

        return $count;
    }
}
