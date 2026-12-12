<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Local-only fake upload endpoint (S04 section 5): validates the real
 * MIME through getimagesize (like the production ImageReencoder will)
 * and reports what it saw — {size, width, height}. Nothing is ever
 * written to disk. Production upload flows live in S05/S08.
 */
final class FakeUploadController
{
    public function __invoke(Request $request): JsonResponse
    {
        if ($request->input('fail') === '1') {
            return response()->json(['error' => [
                'code' => 'SERVER_ERROR',
                'message' => __('errors.SERVER_ERROR', ['error_id' => 'FAKE-0003']),
                'fields' => (object) [],
                'error_id' => 'FAKE-0003',
            ]], 500);
        }

        $file = $request->file('photo') ?? $request->files->get('image');

        if ($file === null || ! $file->isValid()) {
            return response()->json(['error' => [
                'code' => 'UPLOAD_TYPE',
                'message' => __('errors.UPLOAD_TYPE'),
                'fields' => (object) [],
                'error_id' => null,
            ]], 422);
        }

        // The real check: content, not the claimed MIME.
        $info = @getimagesize($file->getRealPath());

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return response()->json(['error' => [
                'code' => 'UPLOAD_TYPE',
                'message' => __('errors.UPLOAD_TYPE'),
                'fields' => (object) [],
                'error_id' => null,
            ]], 422);
        }

        return response()->json([
            'size' => $file->getSize(),
            'width' => $info[0],
            'height' => $info[1],
        ]);
    }
}
