<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentTypeController extends Controller
{
    public function index()
    {
        $rows = DB::table('asset_assignment_types')->orderBy('id')->get()->map(function ($row) {
            $row->fields = json_decode($row->fields ?: '[]', true) ?: [];
            return $row;
        });
        return response()->json(['data' => $rows]);
    }

    public function update(Request $request, int $assignmentType)
    {
        $type = DB::table('asset_assignment_types')->where('id', $assignmentType)->first();
        abort_unless($type, 404);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'fields' => 'present|array',
            'fields.*.key' => 'required|string|max:80',
            'fields.*.label' => 'required|string|max:100',
            'fields.*.type' => 'required|in:text,textarea,date,number,select',
            'fields.*.required' => 'boolean',
            'fields.*.options' => 'nullable|array',
            'fields.*.options.*' => 'string|max:100',
        ]);

        $keys = collect($data['fields'])->pluck('key');
        if ($keys->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['fields' => 'Field keys must be unique.']);
        }

        DB::table('asset_assignment_types')->where('id', $assignmentType)->update([
            'name' => $data['name'],
            'fields' => json_encode($data['fields']),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Assignment fields updated successfully.']);
    }
}
