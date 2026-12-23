<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PhotoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MediaController extends Controller
{
    public function sort(Request $request, PhotoService $photos): Response
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer'],
            'order.*.order_column' => ['required', 'integer', 'min:1'],
        ]);

        $photos->sort($data['order']);

        return response()->noContent();
    }
}
