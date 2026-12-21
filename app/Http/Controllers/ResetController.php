<?php

namespace App\Http\Controllers;

use App\Services\StudentProfileService;
use Illuminate\Http\JsonResponse;

class ResetController extends Controller
{
    public function __construct(
        private readonly StudentProfileService $profiles,
    ) {}

    public function __invoke(): JsonResponse
    {
        $this->profiles->reset();

        return response()->json([
            'message' => 'All profile, curriculum, and study plan data has been reset.',
            'redirect' => route('profile'),
        ]);
    }
}
