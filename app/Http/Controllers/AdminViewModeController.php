<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAdminViewModeRequest;
use App\Support\AdminViewMode;
use Illuminate\Http\RedirectResponse;

class AdminViewModeController extends Controller
{
    /**
     * Switch the authenticated admin's active perspective (admin, author_simple, publisher).
     */
    public function __invoke(UpdateAdminViewModeRequest $request): RedirectResponse
    {
        $mode = $request->validated('mode');
        AdminViewMode::set($mode);

        $label = AdminViewMode::labels()[$mode] ?? $mode;

        return back()->with('status', "Vista cambiada a: {$label}.");
    }
}
