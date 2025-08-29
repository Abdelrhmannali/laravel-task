<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    // صفحة الواجهة
    public function view() {
        return view('categories.index');
    }

public function list(Request $request)
{
    $page    = max(1, (int)$request->get('page', 1));
    $perPage = max(1, min(100, (int)$request->get('perPage', 10)));
    $search  = trim((string)$request->get('search', ''));
    $parent  = $request->filled('parent_id') ? $request->get('parent_id') : null;

    // base query مع علاقة الأب
    $base = Category::with('parent')
        ->when($search !== '', fn($q) => $q->where('name', 'like', "%{$search}%"))
        ->when($parent !== null, fn($q) => $q->where('parent_id', $parent));

    // إجمالي السجلات
    $total = (clone $base)->count();

    // offset
    $offset = ($page - 1) * $perPage;

    // اجلب البيانات
    $rows = $base->orderBy('id','asc')
                 ->skip($offset)
                 ->take($perPage)
                 ->get();

    // حولها للـ format اللي محتاجه
    $rows = $rows->map(fn($cat)=>[
        'id'          => $cat->id,
        'name'        => $cat->name,
        'parent_id'   => $cat->parent_id,
        'parent_name' => $cat->parent?->name,
        'created_at'  => $cat->created_at,
    ]);

    // معلومات الصفحات
    $lastPage = (int) ceil($total / $perPage);

    return response()->json([
        'data' => $rows,
        'meta' => [
            'page'      => $page,
            'perPage'   => $perPage,
            'total'     => $total,
            'lastPage'  => $lastPage,
            'from'      => $total ? $offset + 1 : 0,
            'to'        => min($offset + $perPage, $total),
        ],
    ]);
}

    // API: create
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        $cat = Category::create($data);
        return response()->json(['success'=>true,'data'=>$cat], 201);
    }

    // API: update
    public function update($id, Request $request)
    {
        $cat = Category::findOrFail($id);

        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id|not_in:'.$id,
        ]);

        $cat->update($data);
        return response()->json(['success'=>true,'data'=>$cat]);
    }

    // API: delete one
    public function destroy($id)
    {
        Category::findOrFail($id)->delete();
        return response()->json(['success'=>true]);
    }

    // API: bulk delete
    public function destroyMultiple(Request $request)
    {
        $ids = $request->validate(['ids'=>'required|array','ids.*'=>'integer|exists:categories,id'])['ids'];
        Category::whereIn('id',$ids)->delete();
        return response()->json(['success'=>true,'deleted'=>count($ids)]);
    }

    // API: tree (هرمي) — يُرجع مصفوفة متداخلة
    public function tree()
    {
        $all = Category::orderBy('name')->get(['id','name','parent_id']);
        $byParent = [];
        foreach ($all as $c) { $byParent[$c->parent_id ?? 0][] = $c; }

        $build = function($parentId) use (&$build, $byParent) {
            $nodes = $byParent[$parentId] ?? [];
            return array_map(function($c) use ($build) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'children' => $build($c->id),
                ];
            }, $nodes);
        };

        return response()->json(['data' => $build(0)]);
    }
    // CategoryController.php
public function create()
{
    $parents = \App\Models\Category::all();

    return view('categories._form', compact('parents'));
}
public function edit($id)
{
    $category = \App\Models\Category::findOrFail($id);
    $parents = \App\Models\Category::where('id', '!=', $id)->get(); // عشان ميختارش نفسه parent

    return view('categories._form_edit', compact('category', 'parents'));
}



}
