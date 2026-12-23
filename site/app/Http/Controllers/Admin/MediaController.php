<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Strategies\Files\MediaUploadStrategy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MediaController extends Controller
{
    protected $mediaStrategyUpload;

    public function __construct(MediaUploadStrategy $mediaStrategyUpload)
    {
        $this->mediaStrategyUpload = $mediaStrategyUpload;
    }

    public function sort(Request $request)
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer'],
            'order.*.order_column' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(fn () => $this->mediaStrategyUpload->sortMedia($data['order']));

        return response()->noContent();
    }
}
