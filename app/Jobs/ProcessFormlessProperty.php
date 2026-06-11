<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\PropertyParserService;

class ProcessFormlessProperty implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $rawText;
    protected $jobId;

    public function __construct($rawText, $jobId)
    {
        $this->rawText = $rawText;
        $this->jobId = $jobId;
    }

    public function handle(PropertyParserService $parserService)
    {
        // Service class ko trigger karna
        $parserService->parseAndInsert($this->rawText, $this->jobId);
    }
}
