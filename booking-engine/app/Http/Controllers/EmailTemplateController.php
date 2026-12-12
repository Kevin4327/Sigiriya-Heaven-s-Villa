<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailTemplateController extends Controller
{
    public function index(): View
    {
        $property = Property::firstOrFail();
        $templates = EmailTemplate::where('property_id', $property->id)->orderBy('name')->get();

        return view('email-templates.index', compact('property', 'templates'));
    }

    public function store(Request $request): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        EmailTemplate::create([
            'property_id' => $property->id,
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Email template created.');
    }

    public function update(Request $request, EmailTemplate $template): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $template->update($data);

        return back()->with('success', "Template '{$template->name}' updated.");
    }

    public function destroy(EmailTemplate $template): RedirectResponse
    {
        $template->delete();
        return back()->with('success', 'Email template deleted.');
    }
}
