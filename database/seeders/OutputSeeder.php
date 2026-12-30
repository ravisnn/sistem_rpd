<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Output;

class OutputSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['kode' => 'DCF.001'],
            ['kode' => 'SCF.002'],
            ['kode' => 'EBA.994'],
            ['kode' => 'EBD.952'],
            ['kode' => 'EBD.955'],
            ['kode' => 'EBA.960'],
            ['kode' => 'EBC.954'],
            ['kode' => 'EBA.962'],
            ['kode' => 'EBB.951'],
            ['kode' => 'EBB.971'],
        ];

        foreach ($items as $it) {
            Output::updateOrCreate(['kode' => $it['kode']], $it);
        }
    }
}
