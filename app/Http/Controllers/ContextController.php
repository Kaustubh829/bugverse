<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContextController extends Controller
{
    public function switchProject(Request $request): RedirectResponse
    {
        $projectId = $request->input('project_id');
        if (empty($projectId)) {
            session()->forget('active_project_id');

            return back();
        }

        $projectId = (int) $projectId;
        if (! $request->user()->canAccessProject($projectId)) {
            abort(403, 'You do not have access to this project.');
        }

        session(['active_project_id' => $projectId]);

        return back();
    }
}
