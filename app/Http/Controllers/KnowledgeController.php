<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Knowledge;
use Illuminate\Support\Facades\Storage;

class KnowledgeController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'description' => 'required',
            'attachment' => 'file|mimes:jpg,jpeg,png,pdf,doc,docx,mp4|max:20480'
        ]);

        $filePath = null;

        if ($request->hasFile('attachment')) {
            $filePath = $request->file('attachment')
                ->store('knowledge', 'public');
        }

        $knowledge = Knowledge::create([
            'title' => $request->title,
            'description' => $request->description,
            'attachment' => $filePath
        ]);

        return response()->json($knowledge);
    }

    public function show($id)
    {
        return Knowledge::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $knowledge = Knowledge::findOrFail($id);

        if ($request->hasFile('attachment')) {

            // hapus file lama jika ada
            if ($knowledge->attachment) {
                Storage::disk('public')->delete($knowledge->attachment);
            }

            $knowledge->attachment = $request->file('attachment')
                ->store('knowledge', 'public');
        }

        $knowledge->update([
            'title' => $request->title,
            'description' => $request->description,
        ]);

        return response()->json($knowledge);
    }

    public function destroy($id)
    {
        $knowledge = Knowledge::findOrFail($id);

        if ($knowledge->attachment) {
            Storage::disk('public')->delete($knowledge->attachment);
        }

        $knowledge->delete();

        return response()->json([
            'success' => true
        ]);
    }
}