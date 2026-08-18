<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ApiLinksController extends Controller
{
    public function showdata(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => $request->all(),
        ]);
    }
}
