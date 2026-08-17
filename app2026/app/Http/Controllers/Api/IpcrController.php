<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Ipcr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class IpcrController extends Controller
{
    public function index()
    {
        return Ipcr::with('employee')
            ->orderByDesc('period_end')
            ->get()
            ->map(function (Ipcr $ipcr) {
                return [
                    'id' => $ipcr->id,
                    'employee_id' => $ipcr->employee_id,
                    'employee_name' => $ipcr->employee?->full_name,
                    'email' => $ipcr->employee?->email,
                    'period_start' => $ipcr->period_start,
                    'period_end' => $ipcr->period_end,
                    'generated_by' => $ipcr->generated_by,
                    'created_at' => $ipcr->created_at,
                ];
            });
    }

    public function template(Ipcr $ipcr)
    {
        $path = $this->employeeIpcrPath($ipcr);

        if (! file_exists($path)) {
            abort(404, 'Employee IPCR file not found.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function saveTemplate(Request $request, Ipcr $ipcr)
    {
        $path = $this->employeeIpcrPath($ipcr);

        if (! file_exists($path)) {
            abort(404, 'Employee IPCR file not found.');
        }

        $request->validate([
            'cells' => ['present', 'array'],
            'cells.*.row' => ['required_with:cells', 'integer', 'min:0'],
            'cells.*.col' => ['required_with:cells', 'integer', 'min:0'],
            'cells.*.value' => ['nullable', 'string'],
        ]);

        $cells = $request->input('cells');

        $this->patchXlsxCells($path, $cells);

        return response()->json(['message' => 'Template saved.']);
    }

    private function patchXlsxCells(string $path, array $cells): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Cannot open workbook file.');
        }

        $xmlPath = 'xl/worksheets/sheet1.xml';
        $xmlContent = $zip->getFromName($xmlPath);
        if (! $xmlContent) {
            $zip->close();
            abort(500, 'Sheet1 not found in workbook.');
        }

        $doc = new \DOMDocument();
        $doc->preserveWhiteSpace = true;
        $doc->formatOutput = false;
        $doc->loadXML($xmlContent);

        $sheetData = $doc->getElementsByTagName('sheetData')->item(0);
        $rows = $sheetData->getElementsByTagName('row');

        $rowMap = [];
        foreach ($rows as $rowEl) {
            $r = (int) $rowEl->getAttribute('r');
            $rowMap[$r] = $rowEl;
        }

        foreach ($cells as $cell) {
            $r = $cell['row'] + 1;
            $c = $cell['col'] + 1;
            $value = $cell['value'] ?? '';
            $colLetter = '';
            $c2 = $c;
            while ($c2 > 0) {
                $c2--;
                $colLetter = chr(65 + ($c2 % 26)) . $colLetter;
                $c2 = intdiv($c2, 26);
            }
            $cellRef = $colLetter . $r;

            if (! isset($rowMap[$r])) {
                $newRow = $doc->createElement('row');
                $newRow->setAttribute('r', $r);
                $sheetData->appendChild($newRow);
                $rowMap[$r] = $newRow;
            }

            $rowEl = $rowMap[$r];
            $existingCells = $rowEl->getElementsByTagName('c');
            $targetCell = null;
            foreach ($existingCells as $cEl) {
                if ($cEl->getAttribute('r') === $cellRef) {
                    $targetCell = $cEl;
                    break;
                }
            }

            if (! $targetCell) {
                $targetCell = $doc->createElement('c');
                $targetCell->setAttribute('r', $cellRef);
                $targetCell->setAttribute('t', 'inlineStr');
                $rowEl->appendChild($targetCell);
            }

            $isNodes = $targetCell->getElementsByTagName('is');
            if ($isNodes->length > 0) {
                $isNode = $isNodes->item(0);
            } else {
                $isNode = $doc->createElement('is');
                $targetCell->appendChild($isNode);
            }

            $tNodes = $isNode->getElementsByTagName('t');
            if ($tNodes->length > 0) {
                $tNodes->item(0)->nodeValue = $value;
            } else {
                $tNode = $doc->createElement('t', $value);
                $isNode->appendChild($tNode);
            }
        }

        $zip->addFromString($xmlPath, $doc->saveXML());
        $zip->close();
    }

    public function store(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'generated_by' => ['nullable', 'string', 'max:255'],
        ]);

        $ipcr = $employee->ipcrs()->create($data);

        $this->copyTemplate($ipcr);

        return response()->json([
            'message' => 'IPCR created for ' . $employee->full_name . '.',
            'ipcr' => $ipcr->load('employee'),
        ], 201);
    }

    public function destroy(Employee $employee, Ipcr $ipcr)
    {
        if ($ipcr->employee_id !== $employee->id) {
            abort(404);
        }

        $path = $this->employeeIpcrPath($ipcr);
        if (file_exists($path)) {
            File::delete($path);
        }

        $ipcr->delete();

        return response()->json(['message' => 'IPCR deleted.']);
    }

    private function employeeIpcrPath(Ipcr $ipcr): string
    {
        return base_path('userdata/ipcremployee/' . $ipcr->id . '.xlsx');
    }

    private function copyTemplate(Ipcr $ipcr): void
    {
        $dir = base_path('userdata/ipcremployee');
        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $source = base_path('TEMPLATE/IPCR TEMPLATE.xlsx');
        $dest = $this->employeeIpcrPath($ipcr);

        if (file_exists($source)) {
            File::copy($source, $dest);
        }
    }
}
