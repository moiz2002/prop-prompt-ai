<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Property;
use App\Jobs\ProcessFormlessProperty;
use App\Services\PropertySearchService;
use Illuminate\Support\Str;

class PropertyController extends Controller
{
    // 1. CREATE: Direct text accept and push it in the background queue for processing
    public function store(Request $request)
    {
        $request->validate(['raw_input' => 'required|string']);

        $jobId = (string) Str::uuid();

        // create empty property record with status 'processing'
        Property::create([
            'job_id' => $jobId,
            'raw_input' => $request->raw_input,
            'status' => 'processing'
        ]);

        // dispatch the job to process this property in the background
        ProcessFormlessProperty::dispatch($request->raw_input, $jobId);

        return response()->json([
            'message' => 'Property is being processed by AI.',
            'job_id' => $jobId
        ], 202); // 202 Accepted
    }

    // 2. STATUS CHECK: frontend will poll this endpoint to check if AI processing is done and get the extracted property data
    public function statusCheck($jobId)
    {
        $property = Property::where('job_id', $jobId)->firstOrFail();

        return response()->json([
            'status' => $property->status,
            'property' => $property->status === 'completed' ? $property : null
        ]);
    }

    // 3. SEARCH: Synchronous HTTP request to search via AI mapping
    public function search(Request $request, PropertySearchService $searchService)
    {
        $request->validate(['q' => 'required|string']);

        $results = $searchService->search($request->q);

        return response()->json([
            'results' => $results
        ]);
    }

    // 4. INDEX: Show property list and search box
    public function index()
    {
        $properties = Property::latest()->get();

        return view('properties.index', compact('properties'));
    }

    // 5. CREATE: Show the property creation page
    public function create()
    {
        return view('properties.create');
    }
}
