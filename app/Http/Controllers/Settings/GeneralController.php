<?php

namespace App\Http\Controllers\Settings;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GeneralController
{
    /**
     * Display the general settings page.
     */
    public function edit(Request $request): Response
    {
        // Mock environment data - replace with actual data from your database
        $environment = [
            'name' => 'main',
            'handle' => 'main',
            'color' => 'blue',
            'gitBranch' => 'main',
            'phpVersion' => 'PHP 8.4',
            'nodeVersion' => 'Node 22',
        ];

        return Inertia::render('settings/General', [
            'environment' => $environment,
        ]);
    }

    /**
     * Update the general settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'handle' => ['required', 'string', 'max:255', 'alpha_dash'],
            'color' => ['required', 'string', 'in:blue,green,orange,purple,red,yellow,cyan,gray'],
            'gitBranch' => ['required', 'string'],
            'phpVersion' => ['required', 'string'],
            'nodeVersion' => ['required', 'string'],
        ]);

        // TODO: Save the environment settings to your database
        // For now, just redirect back with success message

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
