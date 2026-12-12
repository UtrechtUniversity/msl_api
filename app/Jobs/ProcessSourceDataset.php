<?php

namespace App\Jobs;

use App\Mappers\DataPublicationImport\MappingService;
use App\Models\DatasetCreate;
use App\Models\SourceDataset;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessSourceDataset implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $sourceDataset;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(SourceDataset $sourceDataset)
    {
        $this->sourceDataset = $sourceDataset;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(MappingService $mappingService)
    {
        $importer = $this->sourceDataset->sourceDatasetIdentifier->import->importer;
        $import = $this->sourceDataset->sourceDatasetIdentifier->import;

        try {
            $dataPublication = $mappingService->map($this->sourceDataset, $importer);
        } catch (Exception $e) {
            $this->sourceDataset->status = 'error';
            $this->sourceDataset->save();
            $this->fail($e);

            return;
        }

        //$dataPublication->applyCkanLimits();

        /*
        $datasetCreate = DatasetCreate::create([
            'dataset_type' => $dataPublication::class,
            'dataset' => $dataPublication->toCkanArray(),
            'source_dataset_id' => $this->sourceDataset->id,
            'import_id' => $import->id,
            'response_body' => '',
        ]);


        if ($datasetCreate) {
            ProcessDatasetCreate::dispatch($datasetCreate);

            $this->sourceDataset->status = 'succes';
            $this->sourceDataset->save();
        }
        */

        $dataPublication->save();
        $this->sourceDataset->status = 'succes';
        $this->sourceDataset->save();

    }
}
