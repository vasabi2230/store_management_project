<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RoleForUser;

class RoleController extends Controller
{
    public function index()
    {
        $roles = RoleForUser::all();
        return view('roles.index', compact('roles'));
    }
    public function create()
    {
        return view('roles.create');
    }
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
        ]);

        RoleForUser::create([
            'name' => $request->input('name'),
            'description' => $request->input('description') ?? null,
        ]);
        return redirect()->route('roles.create')->with('success', 'Role created successfully.');
    }
}
